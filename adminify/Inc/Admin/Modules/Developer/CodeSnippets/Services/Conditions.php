<?php
/**
 * Whether a snippet's conditions hold for this request.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Developer\CodeSnippets\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * A snippet's conditions: it runs when any group holds, and a group holds when all its rules do.
 * Page rules read the main query, so they never match before `wp` or in wp-admin.
 */
final class Conditions {

	/** Every source, with the operators it takes and whether its value is a list. */
	const RULES = array(
		'user.authenticated' => array( array( '=' ), false ),
		'user.role'          => array( array( 'in', 'not_in' ), true ),
		'page.page_type'     => array( array( 'in', 'not_in' ), true ),
		'page.post_type'     => array( array( 'in', 'not_in' ), true ),
		'page.taxonomy_page' => array( array( 'in', 'not_in' ), true ),
		'page.term_ids'      => array( array( 'in', 'not_in' ), true ),
		'page.page_ids'      => array( array( 'in', 'not_in' ), true ),
		'page.url'           => array( array( 'contains', 'not_contains', '=', '!=' ), false ),
		'device.type'        => array( array( '=' ), false ),
		'date.date_range'    => array( array( 'within', 'not_within' ), true ),
		'date.time_range'    => array( array( 'within', 'not_within' ), true ),
		'date.day_of_week'   => array( array( 'in', 'not_in' ), true ),
	);

	/** No conditions. */
	const NONE = array(
		'status' => 'no',
		'items'  => array(),
	);

	/**
	 * A condition as it is stored: only rules this class knows, each with an
	 * operator its source takes and a value of the right kind.
	 *
	 * @param mixed $condition Anything.
	 * @return array{status: string, items: array<int, array<int, array<string, mixed>>>}
	 */
	public static function clean( $condition ): array {
		$condition = is_array( $condition ) ? $condition : array();
		$groups    = array();

		foreach ( (array) ( $condition['items'] ?? array() ) as $group ) {
			$rules = array();
			foreach ( (array) $group as $rule ) {
				$source = is_array( $rule ) && isset( $rule['source'] ) ? array_map( 'sanitize_key', array_slice( array_values( (array) $rule['source'] ), 0, 2 ) ) : array();
				$key    = implode( '.', $source );
				if ( ! isset( self::RULES[ $key ] ) ) {
					continue;
				}
				list( $operators, $many ) = self::RULES[ $key ];

				$value = $rule['value'] ?? '';
				$value = $many
					? array_values( array_filter( array_map( 'sanitize_text_field', array_filter( (array) $value, 'is_scalar' ) ), 'strlen' ) )
					: sanitize_text_field( is_scalar( $value ) ? (string) $value : '' );

				$rules[] = array(
					'source'   => $source,
					'operator' => in_array( $rule['operator'] ?? '', $operators, true ) ? $rule['operator'] : $operators[0],
					'value'    => $value,
				);
			}
			if ( $rules ) {
				$groups[] = $rules;
			}
		}

		return array(
			'status' => 'yes' === ( $condition['status'] ?? '' ) && $groups ? 'yes' : 'no',
			'items'  => $groups,
		);
	}

	/**
	 * Whether a condition is switched on.
	 *
	 * @param mixed $condition A stored condition.
	 * @return bool
	 */
	public static function on( $condition ): bool {
		return is_array( $condition ) && 'yes' === ( $condition['status'] ?? '' ) && ! empty( $condition['items'] );
	}

	/**
	 * Whether a condition asks about the page: it can only be answered once
	 * WordPress knows which page that is.
	 *
	 * @param mixed $condition A stored condition.
	 * @return bool
	 */
	public static function needs_query( $condition ): bool {
		if ( ! self::on( $condition ) ) {
			return false;
		}
		foreach ( $condition['items'] as $group ) {
			foreach ( (array) $group as $rule ) {
				if ( 'page' === ( $rule['source'][0] ?? '' ) ) {
					return true;
				}
			}
		}

		return false;
	}

	/**
	 * Whether the snippet runs on this request.
	 *
	 * @param mixed $condition A stored condition.
	 * @return bool
	 */
	public static function passes( $condition ): bool {
		if ( ! self::on( $condition ) ) {
			return true;
		}

		foreach ( $condition['items'] as $group ) {
			$holds = true;
			foreach ( (array) $group as $rule ) {
				if ( ! self::rule( (array) $rule ) ) {
					$holds = false;
					break;
				}
			}
			if ( $holds ) {
				return true;
			}
		}

		return false;
	}

	/**
	 * One rule.
	 *
	 * @param array<string, mixed> $rule source, operator, value.
	 * @return bool
	 */
	private static function rule( array $rule ): bool {
		$key      = implode( '.', (array) ( $rule['source'] ?? array() ) );
		$operator = (string) ( $rule['operator'] ?? '' );
		$value    = $rule['value'] ?? '';
		$list     = array_map( 'strval', (array) $value );
		$negated  = in_array( $operator, array( 'not_in', 'not_within', 'not_contains', '!=' ), true );

		switch ( $key ) {
			case 'user.authenticated':
				return ( 'yes' === $value ) === is_user_logged_in();

			case 'user.role':
				$found = (bool) array_intersect( (array) wp_get_current_user()->roles, $list );
				break;

			case 'device.type':
				return ( 'mobile' === $value ) === wp_is_mobile();

			case 'page.page_type':
				$found = (bool) array_intersect( self::page_types(), $list );
				break;

			case 'page.post_type':
				$found = $list && ! is_admin() && ( is_singular( $list ) || is_post_type_archive( $list ) );
				break;

			case 'page.taxonomy_page':
				$term  = is_admin() ? null : get_queried_object();
				$found = $term instanceof \WP_Term && in_array( $term->taxonomy, $list, true );
				break;

			case 'page.term_ids':
				$found = self::on_term( array_filter( array_map( 'absint', $list ) ) );
				break;

			case 'page.page_ids':
				$found = ! is_admin() && is_singular() && in_array( (string) get_queried_object_id(), $list, true );
				break;

			case 'page.url':
				$url    = strtolower( (string) wp_parse_url( home_url( wp_unslash( $_SERVER['REQUEST_URI'] ?? '' ) ), PHP_URL_PATH ) . ( empty( $_SERVER['QUERY_STRING'] ) ? '' : '?' . wp_unslash( $_SERVER['QUERY_STRING'] ) ) ); // phpcs:ignore WordPress.Security.ValidatedSanitizedInput -- compared, never printed or stored.
				$needle = strtolower( (string) $value );
				$found  = '' !== $needle && ( in_array( $operator, array( '=', '!=' ), true ) ? untrailingslashit( $url ) === untrailingslashit( $needle ) : false !== strpos( $url, $needle ) );
				break;

			case 'date.date_range':
				$now   = current_time( 'timestamp' ); // phpcs:ignore WordPress.DateTime.CurrentTimeTimestamp.Requested -- the site's own clock is what a date typed here means.
				$from  = isset( $list[0] ) ? strtotime( $list[0] ) : false;
				$to    = isset( $list[1] ) ? strtotime( $list[1] ) : false;
				$found = false !== $from && false !== $to && $now >= $from && $now <= $to;
				break;

			case 'date.time_range':
				$now  = (int) current_time( 'Hi' );
				$from = (int) str_replace( ':', '', substr( $list[0] ?? '', 0, 5 ) );
				$to   = (int) str_replace( ':', '', substr( $list[1] ?? '', 0, 5 ) );
				// Past midnight (22:00 to 06:00) is the two ends of the day.
				$found = 2 === count( $list ) && ( $from <= $to ? ( $now >= $from && $now <= $to ) : ( $now >= $from || $now <= $to ) );
				break;

			case 'date.day_of_week':
				$found = in_array( strtolower( current_time( 'D' ) ), $list, true );
				break;

			default:
				return false;
		}

		return $negated ? ! $found : $found;
	}

	/**
	 * What kind of page this is, in the words `page.page_type` uses.
	 *
	 * @return string[]
	 */
	private static function page_types(): array {
		if ( is_admin() ) {
			return array();
		}

		$types = array(
			'front'    => is_front_page() || is_home(),
			'singular' => is_singular(),
			'archive'  => is_archive(),
			'search'   => is_search(),
			'404'      => is_404(),
			'author'   => is_author(),
		);

		return array_map( 'strval', array_keys( array_filter( $types ) ) );
	}

	/**
	 * Whether this is one of these terms' pages, or a single post filed under one.
	 *
	 * @param int[] $ids Term ids.
	 * @return bool
	 */
	private static function on_term( array $ids ): bool {
		if ( ! $ids || is_admin() ) {
			return false;
		}

		$object = get_queried_object();
		if ( $object instanceof \WP_Term ) {
			return in_array( (int) $object->term_id, $ids, true );
		}

		if ( is_singular() ) {
			foreach ( $ids as $id ) {
				$term = get_term( $id );
				if ( $term instanceof \WP_Term && has_term( $id, $term->taxonomy ) ) {
					return true;
				}
			}
		}

		return false;
	}
}
