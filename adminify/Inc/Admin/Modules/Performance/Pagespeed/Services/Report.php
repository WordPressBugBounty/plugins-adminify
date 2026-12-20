<?php
/**
 * Google's answer, reduced to what the screen shows.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Sorts a Lighthouse report the way Google's own page does: category, then group, then audit.
 * The raw answer is over a MB and too heavy to store whole.
 */
final class Report {

	/**
	 * Everything is plain text but for `describe` and `manualDescribe`, which are safe HTML.
	 *
	 * @param object $body Google's answer.
	 * @return array<string, mixed>
	 */
	public static function shape( $body ): array {
		$result = $body->lighthouseResult;
		$audits = $result->audits ?? new \stdClass();

		$out = array(
			'scores'     => array(),
			'categories' => array(),
			'field'      => array(
				// With too little traffic Google repeats the whole site's numbers for the page.
				'page'   => empty( $body->loadingExperience->origin_fallback ) ? self::field( $body->loadingExperience ?? null ) : null,
				'origin' => self::field( $body->originLoadingExperience ?? null ),
			),
			'filmstrip'  => array(),
			'screenshot' => self::picture( $audits->{'final-screenshot'}->details->data ?? '' ),
			'treemap'    => (array) ( $audits->{'script-treemap-data'}->details->nodes ?? array() ),
			'time'       => (string) ( $result->fetchTime ?? '' ),
			'lighthouse' => (string) ( $result->lighthouseVersion ?? '' ),
			'chrome'     => preg_match( '/Chrome\/([\d.]+)/', (string) ( $result->userAgent ?? '' ), $found ) ? $found[1] : '',
		);

		foreach ( Insight::CATEGORIES as $id ) {
			if ( isset( $result->categories->$id ) ) {
				$category             = self::category( $id, $result->categories->$id, $audits, $result->categoryGroups ?? null );
				$out['scores'][ $id ] = $category['score'];
				$out['categories'][]  = $category;
			}
		}

		foreach ( (array) ( $audits->{'screenshot-thumbnails'}->details->items ?? array() ) as $frame ) {
			$out['filmstrip'][] = self::picture( $frame->data ?? '' );
		}
		$out['filmstrip'] = array_values( array_filter( $out['filmstrip'] ) );

		return $out;
	}

	/**
	 * One category: its score, what needs a look by group, and the rest by why it does not.
	 *
	 * @param string      $id       Its id.
	 * @param object      $category The category.
	 * @param object      $audits   Every audit of the report.
	 * @param object|null $titles   The groups' titles and descriptions.
	 * @return array<string, mixed>
	 */
	private static function category( string $id, $category, $audits, $titles ): array {
		$out = array(
			'id'             => $id,
			'title'          => (string) ( $category->title ?? $id ),
			'describe'       => self::links( (string) ( $category->description ?? '' ) ),
			'manualDescribe' => self::links( (string) ( $category->manualDescription ?? '' ) ),
			// Google scores 0–1; everybody reads it out of 100.
			'score'          => isset( $category->score ) ? (int) round( (float) $category->score * 100 ) : null,
			'fraction'       => null,
			'metrics'        => array(),
			'groups'         => array(),
			'manual'         => array(),
			'passed'         => array(),
			'notApplicable'  => array(),
		);

		$groups   = array();
		$fraction = array(
			'passed' => 0,
			'total'  => 0,
		);

		foreach ( (array) ( $category->auditRefs ?? array() ) as $ref ) {
			$name  = (string) ( $ref->id ?? '' );
			$group = (string) ( $ref->group ?? '' );

			// Hidden ones are raw request logs; so are performance's ungrouped ones in older reports.
			if ( ! isset( $audits->$name ) || 'hidden' === $group || ( '' === $group && 'performance' === $id ) ) {
				continue;
			}

			$audit = $audits->$name;
			$mode  = (string) ( $audit->scoreDisplayMode ?? '' );
			$one   = self::audit( $name, $audit, $mode );

			if ( 'metrics' === $group ) {
				$out['metrics'][] = $one + array(
					'acronym' => (string) ( $ref->acronym ?? '' ),
					'value'   => (float) ( $audit->numericValue ?? 0 ),
				);
				continue;
			}

			$one += array(
				'relevant' => array_keys( (array) ( $audit->metricSavings ?? array() ) ),
				'tables'   => Details::tables( $audit->details ?? null ),
			);

			if ( 'manual' === $mode ) {
				$out['manual'][] = $one;
				continue;
			}
			if ( 'notApplicable' === $mode ) {
				$out[ 'performance' === $id ? 'passed' : 'notApplicable' ][] = $one;
				continue;
			}

			$passed = null !== $one['score'] && $one['score'] >= 0.9;

			if ( 'informative' !== $mode ) {
				++$fraction['total'];
				$fraction['passed'] += (int) $passed;
			}

			if ( $passed ) {
				$out['passed'][] = $one;
			} else {
				$groups[ $group ][] = $one;
			}
		}

		// Google shows a young category as "2/3", not as a score.
		if ( 'fraction' === strtolower( (string) ( $category->categoryScoreDisplayMode ?? '' ) ) ) {
			$out['fraction'] = $fraction;
		}

		// Audits in no group come first.
		if ( isset( $groups[''] ) ) {
			$groups = array( '' => $groups[''] ) + $groups;
		}

		foreach ( $groups as $group => $found ) {
			usort(
				$found,
				static function ( $a, $b ) {
					// The worst first; those without a score last.
					return ( $a['score'] ?? 2 ) <=> ( $b['score'] ?? 2 );
				}
			);

			$out['groups'][] = array(
				'id'       => (string) $group,
				'title'    => (string) ( $titles->$group->title ?? '' ),
				'describe' => self::links( (string) ( $titles->$group->description ?? '' ) ),
				'audits'   => $found,
			);
		}

		return $out;
	}

	/**
	 * What every audit has.
	 *
	 * @param string $id    Its id.
	 * @param object $audit The audit.
	 * @param string $mode  Its scoreDisplayMode.
	 * @return array{id: string, title: string, describe: string, display: string, score: float|null}
	 */
	private static function audit( string $id, $audit, string $mode ): array {
		// An informative audit carries a score of 1 that means nothing.
		$scored = isset( $audit->score ) && ! in_array( $mode, array( 'informative', 'notApplicable', 'manual' ), true );

		return array(
			'id'       => $id,
			'title'    => (string) ( $audit->title ?? $id ),
			'describe' => self::links( (string) ( $audit->description ?? '' ) ),
			'display'  => (string) ( $audit->displayValue ?? $audit->errorMessage ?? '' ),
			'score'    => $scored ? (float) $audit->score : null,
		);
	}

	/**
	 * What real visitors measured, when Google has enough of them. Most pages
	 * do not have it, which is not an error.
	 *
	 * @param object|null $experience Google's loadingExperience.
	 * @return array{category: string, metrics: array}|null
	 */
	private static function field( $experience ): ?array {
		if ( empty( $experience->metrics ) ) {
			return null;
		}

		$metrics = array();
		foreach ( $experience->metrics as $id => $metric ) {
			$metrics[] = array(
				'id'       => (string) $id,
				'category' => (string) ( $metric->category ?? '' ),
				'value'    => (int) ( $metric->percentile ?? 0 ),
				// Shares of visits that were good, needed work and were poor.
				'shares'   => array_map(
					static function ( $part ) {
						return round( ( (float) ( $part->proportion ?? 0 ) ) * 100, 1 );
					},
					(array) ( $metric->distributions ?? array() )
				),
			);
		}

		return array(
			'category' => (string) ( $experience->overall_category ?? '' ),
			'metrics'  => $metrics,
		);
	}

	/**
	 * A picture Google put in the report, or '' for anything that is not one.
	 *
	 * @param mixed $data A data address.
	 * @return string
	 */
	private static function picture( $data ): string {
		return is_string( $data ) && 0 === strpos( $data, 'data:image/' ) ? $data : '';
	}

	/**
	 * Google writes its descriptions in Markdown; this makes the links and code real, the rest text.
	 *
	 * @param string $text A description.
	 * @return string Safe HTML.
	 */
	public static function links( string $text ): string {
		// The add-on stored its links already made: back to Markdown first.
		$text = (string) preg_replace( '/<a href="([^"]*)"[^>]*>(.*?)<\/a>/', '[$2]($1)', $text );
		$html = (string) preg_replace( '/`([^`]+)`/', '<code>$1</code>', esc_html( $text ) );

		return (string) preg_replace_callback(
			'/\[([^\]]*)\]\((https?:\/\/[^)\s]*)\)/',
			static function ( $found ) {
				return '<a href="' . esc_url( $found[2] ) . '" target="_blank" rel="noopener noreferrer">' . $found[1] . '</a>';
			},
			$html
		);
	}
}
