<?php
/**
 * What an audit found, as tables of text.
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
 * Lighthouse describes findings in a dozen shapes; the screen draws one, a table.
 */
final class Details {

	/** Rows kept of one table. */
	const MAX_ROWS = 50;

	/**
	 * @param object|null $details An audit's details.
	 * @return array<int, array{title: string, describe: string, columns: string[], rows: array}>
	 */
	public static function tables( $details ): array {
		switch ( $details->type ?? '' ) {
			case 'table':
			case 'opportunity':
				return self::listing( $details );

			case 'criticalrequestchain':
				return self::one( self::chain( $details->chains ?? null ), array( __( 'URL', 'adminify' ), __( 'Size', 'adminify' ) ) );

			case 'network-tree':
				return self::one( self::chain( $details->chains ?? null ), array( __( 'URL', 'adminify' ), __( 'Size', 'adminify' ), __( 'Done after', 'adminify' ) ) );

			case 'checklist':
				$rows = array();
				foreach ( (array) ( $details->items ?? array() ) as $item ) {
					$rows[] = self::cells( array( (string) ( $item->label ?? '' ), empty( $item->value ) ? __( 'Failed', 'adminify' ) : __( 'Passed', 'adminify' ) ) );
				}
				return self::one( $rows );

			case 'node':
			case 'text':
				return self::one( array( self::cells( array( self::cell( $details, '' ) ) ) ) );

			case 'list':
				$out = array();
				foreach ( (array) ( $details->items ?? array() ) as $item ) {
					$section = 'list-section' === ( $item->type ?? '' );
					$inner   = self::tables( $section ? ( $item->value ?? null ) : $item );

					if ( $section && $inner ) {
						$inner[0]['title']    = (string) ( $item->title ?? '' );
						$inner[0]['describe'] = Report::links( (string) ( $item->description ?? '' ) );
					}
					array_push( $out, ...$inner );
				}
				return $out;
		}

		return array();
	}

	/**
	 * @param array    $rows    Its rows.
	 * @param string[] $columns Its headings, if it has any.
	 * @return array One table, or none when there is nothing to put in it.
	 */
	private static function one( array $rows, array $columns = array() ): array {
		return $rows ? array(
			array(
				'title'    => '',
				'describe' => '',
				'columns'  => $columns,
				'rows'     => array_slice( $rows, 0, self::MAX_ROWS ),
			),
		) : array();
	}

	/**
	 * @param array $cells Its cells.
	 * @param bool  $sub   Whether it belongs to the row above.
	 * @return array{cells: array, sub: bool}
	 */
	private static function cells( array $cells, bool $sub = false ): array {
		return array(
			'cells' => $cells,
			'sub'   => $sub,
		);
	}

	/**
	 * A table with headings of its own.
	 *
	 * @param object $details The table.
	 * @return array
	 */
	private static function listing( $details ): array {
		$columns  = array();
		$rows     = array();
		$headings = array_filter(
			(array) ( $details->headings ?? array() ),
			static function ( $heading ) {
				return 'thumbnail' !== self::type( $heading );
			}
		);

		foreach ( $headings as $heading ) {
			$columns[] = (string) ( $heading->label ?? $heading->text ?? '' );
		}

		foreach ( (array) ( $details->items ?? array() ) as $item ) {
			$rows[] = self::row( $item, $headings, false );

			foreach ( (array) ( $item->subItems->items ?? array() ) as $sub ) {
				$rows[] = self::row( $sub, $headings, true );
			}
		}

		return self::one( $rows, $columns );
	}

	/**
	 * One row of an audit's table.
	 *
	 * @param object   $item     The row.
	 * @param object[] $headings The columns.
	 * @param bool     $sub      Whether it belongs to the row above, with keys of its own.
	 * @return array{cells: array, sub: bool}
	 */
	private static function row( $item, array $headings, bool $sub ): array {
		$cells = array();

		foreach ( $headings as $heading ) {
			$own     = $sub ? ( $heading->subItemsHeading ?? null ) : $heading;
			$key     = (string) ( $own->key ?? '' );
			$type    = self::type( $own );
			$cells[] = '' === $key ? '' : self::cell( $item->$key ?? null, '' === $type ? self::type( $heading ) : $type );
		}

		return self::cells( $cells, $sub );
	}

	/**
	 * A column's type: `valueType`, or `itemType` before Lighthouse 10.
	 *
	 * @param object|null $heading A column.
	 * @return string
	 */
	private static function type( $heading ): string {
		// Of the display units only this one changes how a number reads: a lifetime, sent in ms.
		if ( 'duration' === ( $heading->displayUnit ?? '' ) ) {
			return 'duration';
		}

		return (string) ( $heading->valueType ?? $heading->itemType ?? '' );
	}

	/**
	 * One value as text.
	 *
	 * @param mixed  $value The value.
	 * @param string $type  Its column's type.
	 * @return string|array{label: string, code: string, note: string}
	 */
	private static function cell( $value, string $type ) {
		if ( is_object( $value ) ) {
			if ( 'source-location' === ( $value->type ?? '' ) ) {
				// A negative line is Lighthouse's "somewhere in this file".
				$line = (int) ( $value->line ?? 0 );
				return ( $value->url ?? '' ) . ( $line < 0 ? '' : ':' . ( $line + 1 ) );
			}

			if ( 'node' === ( $value->type ?? '' ) ) {
				return array(
					'label' => (string) ( $value->nodeLabel ?? $value->selector ?? '' ),
					'code'  => (string) ( $value->snippet ?? '' ),
					'note'  => (string) ( $value->explanation ?? '' ),
				);
			}

			$value = $value->value ?? $value->text ?? $value->url ?? $value->displayString ?? $value->formattedDefault ?? '';
		}

		if ( is_array( $value ) ) {
			return implode( ', ', array_filter( $value, 'is_scalar' ) );
		}

		if ( is_bool( $value ) ) {
			return $value ? __( 'Yes', 'adminify' ) : __( 'No', 'adminify' );
		}

		if ( is_int( $value ) || is_float( $value ) ) {
			switch ( $type ) {
				case 'bytes':
					return (string) size_format( $value, 1 );
				case 'duration':
					return $value > 0 ? human_time_diff( 0, (int) round( $value / 1000 ) ) : __( 'None', 'adminify' );
				case 'ms':
				case 'timespanMs':
					/* translators: %s: a number of milliseconds. */
					return sprintf( __( '%s ms', 'adminify' ), number_format_i18n( $value ) );
			}

			return (string) round( $value, 3 );
		}

		return is_scalar( $value ) ? (string) $value : '';
	}

	/**
	 * Requests that wait for each other, in order.
	 *
	 * @param object|null $chains The requests at this depth.
	 * @param int         $depth  How many wait before them.
	 * @return array<int, array{cells: array, sub: bool}>
	 */
	private static function chain( $chains, int $depth = 0 ): array {
		$rows = array();

		foreach ( (array) $chains as $link ) {
			// The address is in `request` before Lighthouse 13, where no time is given.
			$request = $link->request ?? $link;
			$cells   = array( (string) ( $request->url ?? '' ), self::cell( $request->transferSize ?? null, 'bytes' ) );
			if ( isset( $link->navStartToEndTime ) ) {
				$cells[] = self::cell( $link->navStartToEndTime, 'ms' );
			}

			$rows[] = self::cells( $cells, $depth > 0 );
			array_push( $rows, ...self::chain( $link->children ?? null, $depth + 1 ) );
		}

		return $rows;
	}
}
