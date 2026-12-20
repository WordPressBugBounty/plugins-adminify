<?php
/**
 * Layout widgets: containers that lay other widgets out.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\FieldTypes;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;

/**
 * Columns, Card, and the Pro Tabs and Accordion (drawn by Pro/Modules/Admin/AdminUiBuilder/Widgets/Layout.php).
 * A container's render gets its children (id, meta, html) third; their `html` is not escaped again.
 */
final class Layout {

	/** Columns (grid cells) a Columns widget can have; each has its own span and box style (`column{n}_…`). */
	const MAX_COLUMNS = 6;

	/**
	 * The box style fields under `$prefix`, as Registry fields in the Styles group.
	 *
	 * @param string $prefix '' for Columns itself, `column{n}_` for one column.
	 * @return array<string, array<string, mixed>>
	 */
	private static function box_schema( string $prefix ): array {
		$field = static fn ( string $type, string $label ) => array(
			'type'    => $type,
			'label'   => $label,
			'default' => FieldTypes::blank( $type ),
			'group'   => 'style',
		);

		return array(
			$prefix . 'background' => $field( 'color', __( 'Background', 'adminify' ) ),
			$prefix . 'padding'    => $field( 'spacing', __( 'Padding', 'adminify' ) ),
			$prefix . 'margin'     => $field( 'spacing', __( 'Margin', 'adminify' ) ),
			$prefix . 'border'     => $field( 'border', __( 'Border', 'adminify' ) ),
		);
	}

	/**
	 * Every column's span and box style fields: `column1_…` to `column{MAX_COLUMNS}_…`.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function column_schemas(): array {
		$fields = array();
		for ( $column = 1; $column <= self::MAX_COLUMNS; $column++ ) {
			$fields[ 'column' . $column . '_span' ] = array(
				'type'    => 'range',
				'label'   => __( 'Width', 'adminify' ),
				'default' => 0,
				'min'     => 0,
				'max'     => 12,
				'help'    => __( 'of 12 columns · 0 shares what is left', 'adminify' ),
			);

			$fields[ 'column' . $column . '_rows' ] = array(
				'type'    => 'range',
				'label'   => __( 'Rows', 'adminify' ),
				'default' => 1,
				'min'     => 1,
				'max'     => 2,
			);

			$fields += self::box_schema( 'column' . $column . '_' );
		}

		return $fields;
	}

	/**
	 * Four sides as one CSS value ("4px 0 4px 0"), or '' when none is set.
	 *
	 * @param mixed  $sides As FieldTypes::sides().
	 * @param string $unit  A unit FieldTypes allows.
	 * @return string
	 */
	private static function sides_css( $sides, string $unit ): string {
		$sides = FieldTypes::sides( $sides );
		if ( '' === implode( '', $sides ) ) {
			return '';
		}

		return implode( ' ', array_map( static fn ( $side ) => ( '' === $side ? '0' : $side ) . $unit, $sides ) );
	}

	/**
	 * Tabs' Styles: the strip's look, as CSS variables tabs() sets and dashboard-tabs.css reads.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function tab_style_fields(): array {
		$style  = static fn ( array $field ) => $field + array( 'group' => 'style' );
		$colour = static fn ( string $label ) => $style(
			array(
				'type'    => 'color',
				'label'   => $label,
				'default' => '',
			)
		);

		return array(
			'nav_background'    => $colour( __( 'Bar background', 'adminify' ) ),
			'tab_color'         => $colour( __( 'Text', 'adminify' ) ),
			'tab_background'    => $colour( __( 'Background', 'adminify' ) ),
			'active_color'      => $colour( __( 'Active text', 'adminify' ) ),
			'active_background' => $colour( __( 'Active background', 'adminify' ) ),
			'align'             => $style(
				array(
					'type'    => 'select',
					'label'   => __( 'Alignment', 'adminify' ),
					'default' => 'start',
					'options' => array(
						'start'   => __( 'Left', 'adminify' ),
						'center'  => __( 'Center', 'adminify' ),
						'end'     => __( 'Right', 'adminify' ),
						'stretch' => __( 'Stretch', 'adminify' ),
					),
				)
			),
		) + self::font_fields() + array(
			'tab_padding' => $style(
				array(
					'type'    => 'spacing',
					'label'   => __( 'Tab padding', 'adminify' ),
					'default' => FieldTypes::blank( 'spacing' ),
				)
			),
			'tab_border'  => $style(
				array(
					'type'    => 'border',
					'label'   => __( 'Tab border', 'adminify' ),
					'default' => FieldTypes::blank( 'border' ),
				)
			),
			'nav_gap'     => $style(
				array(
					'type'    => 'range',
					'label'   => __( 'Space below tabs', 'adminify' ),
					'default' => 12,
					'min'     => 0,
					'max'     => 48,
					'unit'    => 'px',
				)
			),
		);
	}

	/**
	 * Font size and weight, in the Styles group: Tabs' and Accordion's.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function font_fields(): array {
		return array(
			'font_size'   => array(
				'type'    => 'range',
				'label'   => __( 'Font size', 'adminify' ),
				'default' => 0,
				'min'     => 0,
				'max'     => 24,
				'unit'    => 'px',
				'group'   => 'style',
			),
			'font_weight' => array(
				'type'    => 'select',
				'label'   => __( 'Font weight', 'adminify' ),
				'default' => '',
				'options' => array(
					''    => __( 'Default', 'adminify' ),
					'400' => __( 'Regular', 'adminify' ),
					'500' => __( 'Medium', 'adminify' ),
					'600' => __( 'Semibold', 'adminify' ),
					'700' => __( 'Bold', 'adminify' ),
				),
				'group'   => 'style',
			),
		);
	}

	/**
	 * Accordion's Styles: its headers and panels, as CSS variables accordion() sets and dashboard-accordion.css reads.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function accordion_style_fields(): array {
		$style  = static fn ( array $field ) => $field + array( 'group' => 'style' );
		$colour = static fn ( string $label ) => $style(
			array(
				'type'    => 'color',
				'label'   => $label,
				'default' => '',
			)
		);

		return array(
			'header_color'       => $colour( __( 'Title text', 'adminify' ) ),
			'header_background'  => $colour( __( 'Title background', 'adminify' ) ),
			'active_color'       => $colour( __( 'Open title text', 'adminify' ) ),
			'active_background'  => $colour( __( 'Open title background', 'adminify' ) ),
			'content_background' => $colour( __( 'Content background', 'adminify' ) ),
		) + self::font_fields() + array(
			'header_padding' => $style(
				array(
					'type'    => 'spacing',
					'label'   => __( 'Title padding', 'adminify' ),
					'default' => FieldTypes::blank( 'spacing' ),
				)
			),
			'item_border'    => $style(
				array(
					'type'    => 'border',
					'label'   => __( 'Item border', 'adminify' ),
					'default' => FieldTypes::blank( 'border' ),
				)
			),
			'item_gap'       => $style(
				array(
					'type'    => 'range',
					'label'   => __( 'Space between items', 'adminify' ),
					'default' => 8,
					'min'     => 0,
					'max'     => 48,
					'unit'    => 'px',
				)
			),
		);
	}

	/**
	 * `$ns`-prefixed variables for the colours, font, padding and border a strip of labels shares.
	 *
	 * @param array<string, mixed>  $settings    Settings.
	 * Also the shell's profile card (Concerns\Shell::shell_boot()).
	 *
	 * @param string                $ns          Variable prefix, as '--pxlbsadminify-tab'.
	 * @param array<string, string> $colours     Setting key => variable suffix.
	 * @param string                $padding_key The spacing setting.
	 * @param string                $border_key  The border setting.
	 * @return array<string, string>
	 */
	public static function look_vars( array $settings, string $ns, array $colours, string $padding_key, string $border_key ): array {
		$vars = array();
		foreach ( $colours as $key => $var ) {
			$hex = FieldTypes::sanitize( array( 'type' => 'color' ), $settings[ $key ] ?? '' );
			if ( '' !== $hex ) {
				$vars[ $ns . '-' . $var ] = $hex;
			}
		}

		if ( (int) ( $settings['font_size'] ?? 0 ) > 0 ) {
			$vars[ $ns . '-font-size' ] = (int) $settings['font_size'] . 'px';
		}
		if ( in_array( (string) ( $settings['font_weight'] ?? '' ), array( '400', '500', '600', '700' ), true ) ) {
			$vars[ $ns . '-font-weight' ] = (string) $settings['font_weight'];
		}

		$padding = FieldTypes::sanitize( array( 'type' => 'spacing' ), $settings[ $padding_key ] ?? null );
		$padding = self::sides_css( $padding, $padding['unit'] );
		if ( '' !== $padding ) {
			$vars[ $ns . '-padding' ] = $padding;
		}
		$border = FieldTypes::sanitize( array( 'type' => 'border' ), $settings[ $border_key ] ?? null );
		if ( '' !== $border['style'] ) {
			$width                         = self::sides_css( $border['width'], 'px' );
			$vars[ $ns . '-border-style' ] = $border['style'];
			$vars[ $ns . '-border-width' ] = '' !== $width ? $width : '1px';
			$vars[ $ns . '-border-color' ] = '' !== $border['color'] ? $border['color'] : '#dcdcde';
		}
		$radius = self::sides_css( $border['radius'], $border['radius_unit'] );
		if ( '' !== $radius ) {
			$vars[ $ns . '-radius' ] = $radius;
		}

		return $vars;
	}

	/**
	 * CSS variables as a style attribute's text.
	 *
	 * @param array<string, string> $vars Variable => value.
	 * @return string
	 */
	public static function css_vars( array $vars ): string {
		$css = '';
		foreach ( $vars as $var => $value ) {
			$css .= $var . ':' . $value . ';';
		}

		return $css;
	}

	/**
	 * Inline CSS for the box style stored under `$prefix`; only what is set.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param string               $prefix   As box_schema().
	 * @return string
	 */
	private static function box_css( array $settings, string $prefix ): string {
		$value      = static fn ( string $key, string $type ) => FieldTypes::sanitize( array( 'type' => $type ), $settings[ $prefix . $key ] ?? null );
		$background = $value( 'background', 'color' );
		$padding    = $value( 'padding', 'spacing' );
		$margin     = $value( 'margin', 'spacing' );
		$border     = $value( 'border', 'border' );
		$css        = '';

		if ( '' !== $background ) {
			$css .= 'background:' . $background . ';';
		}
		$padding = self::sides_css( $padding, $padding['unit'] );
		if ( '' !== $padding ) {
			$css .= 'padding:' . $padding . ';';
		}
		$margin = self::sides_css( $margin, $margin['unit'] );
		if ( '' !== $margin ) {
			$css .= 'margin:' . $margin . ';';
		}
		if ( '' !== $border['style'] ) {
			$width = self::sides_css( $border['width'], 'px' );
			$css  .= 'border-style:' . $border['style'] . ';border-width:' . ( '' !== $width ? $width : '1px' )
				. ';border-color:' . ( '' !== $border['color'] ? $border['color'] : '#dcdcde' ) . ';';
		}
		$radius = self::sides_css( $border['radius'], $border['radius_unit'] );
		if ( '' !== $radius ) {
			$css .= 'border-radius:' . $radius . ';';
		}

		return $css;
	}

	/**
	 * Each column's [ span of 12, rows ] in the grid. Unset spans share what is left of a
	 * 12-wide row; spans past 12 wrap to the next row.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param int                  $count    How many columns.
	 * @return array<int, array{0: int, 1: int}>
	 */
	private static function column_spans( array $settings, int $count ): array {
		$spans = array();
		for ( $column = 1; $column <= $count; $column++ ) {
			$spans[] = min( 12, max( 0, (int) ( $settings[ 'column' . $column . '_span' ] ?? 0 ) ) );
		}
		$unset = count( array_keys( $spans, 0, true ) );
		$left  = 12 - array_sum( $spans );
		$base  = $unset && $left >= $unset ? intdiv( $left, $unset ) : max( 1, intdiv( 12, $count ) );
		$extra = $unset && $left >= $unset ? $left % $unset : 0;

		$out = array();
		foreach ( $spans as $index => $span ) {
			if ( 0 === $span ) {
				$span = $base + ( $extra-- > 0 ? 1 : 0 );
			}
			$out[] = array( $span, min( 2, max( 1, (int) ( $settings[ 'column' . ( $index + 1 ) . '_rows' ] ?? 1 ) ) ) );
		}

		return $out;
	}

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		$registry->register(
			'adminify/columns',
			array(
				'title'       => __( 'Columns', 'adminify' ),
				'description' => __( 'Widgets side by side.', 'adminify' ),
				'category'    => 'layout',
				'icon'        => 'columns-2',
				'container'   => true,
				'fields'      => array(
					'columns' => array(
						'type'    => 'select',
						'label'   => __( 'Columns', 'adminify' ),
						'default' => '2',
						'options' => array(
							'1' => '1',
							'2' => '2',
							'3' => '3',
							'4' => '4',
							'5' => '5',
							'6' => '6',
						),
					),
					'stretch' => array(
						'type'    => 'toggle',
						'label'   => __( 'Full height widgets', 'adminify' ),
						'default' => false,
						'help'    => __( 'widgets grow to fill their column, so a row lines up', 'adminify' ),
					),
					// How its columns sit on a tablet-wide grid (dashboard-grid.css).
					'tablet'  => array(
						'type'    => 'select',
						'label'   => __( 'On tablet', 'adminify' ),
						'default' => '',
						'help'    => __( 'Auto puts two to a row, or stacks them beside a wide column', 'adminify' ),
						'options' => array(
							''      => __( 'Auto', 'adminify' ),
							'keep'  => __( 'Keep columns', 'adminify' ),
							'two'   => __( 'Two per row', 'adminify' ),
							'stack' => __( 'Stack', 'adminify' ),
						),
					),
					'gap'     => array(
						'type'    => 'range',
						'label'   => __( 'Horizontal gap', 'adminify' ),
						'default' => 12,
						'min'     => 0,
						'max'     => 64,
						'unit'    => 'px',
						'group'   => 'style',
					),
					'row_gap' => array(
						'type'    => 'range',
						'label'   => __( 'Vertical gap', 'adminify' ),
						'default' => 12,
						'min'     => 0,
						'max'     => 64,
						'unit'    => 'px',
						'group'   => 'style',
					),
				) + self::box_schema( '' ) + self::column_schemas(),
				'child_meta'  => array(
					'column' => array(
						'type'    => 'select',
						'label'   => __( 'Column', 'adminify' ),
						'default' => '1',
						'options' => array(
							'1' => '1',
							'2' => '2',
							'3' => '3',
							'4' => '4',
							'5' => '5',
							'6' => '6',
						),
					),
				),
				'render'      => array( self::class, 'columns' ),
			)
		);

		$registry->register(
			'adminify/card-group',
			array(
				'title'       => __( 'Card', 'adminify' ),
				'description' => __( 'Widgets together in one card.', 'adminify' ),
				'category'    => 'layout',
				'icon'        => 'panel-top',
				'container'   => true,
				'fields'      => array(
					'title' => array(
						'type'    => 'text',
						'label'   => __( 'Title', 'adminify' ),
						'default' => __( 'Card', 'adminify' ),
					),
				),
				'render'      => array( self::class, 'card_group' ),
			)
		);

		$registry->register(
			'adminify/tabs',
			array(
				'title'        => __( 'Tabs', 'adminify' ),
				'description'  => __( 'Widgets behind a row of tabs.', 'adminify' ),
				'category'     => 'layout',
				'icon'         => 'folder-kanban',
				'container'    => true,
				'pro'          => true,
				'default_span' => 12,
				'fields'       => array(
					'style'    => array(
						'type'    => 'select',
						'label'   => __( 'Tab style', 'adminify' ),
						'default' => 'pills',
						'options' => array(
							'pills'     => __( 'Pills', 'adminify' ),
							'underline' => __( 'Underline', 'adminify' ),
							'segmented' => __( 'Segmented', 'adminify' ),
						),
					),
					'remember' => array(
						'type'    => 'toggle',
						'label'   => __( 'Remember last tab', 'adminify' ),
						'default' => true,
						'help'    => __( 'per user, in browser storage', 'adminify' ),
					),
				) + self::tab_style_fields(),
				'child_meta'   => array(
					'tab' => array(
						'type'    => 'text',
						'label'   => __( 'Tab label', 'adminify' ),
						'default' => __( 'Tab', 'adminify' ),
					),
				),
				'render'       => BuiltIn::pro( 'adminify/tabs' ),
			)
		);

		$registry->register(
			'adminify/accordion',
			array(
				'title'        => __( 'Accordion', 'adminify' ),
				'description'  => __( 'Widgets under titles that open and close.', 'adminify' ),
				'category'     => 'layout',
				'icon'         => 'rows-3',
				'container'    => true,
				'pro'          => true,
				'default_span' => 12,
				'fields'       => array(
					'style'         => array(
						'type'    => 'select',
						'label'   => __( 'Accordion style', 'adminify' ),
						'default' => 'separated',
						'options' => array(
							'separated' => __( 'Separated', 'adminify' ),
							'joined'    => __( 'Joined', 'adminify' ),
						),
					),
					'icon'          => array(
						'type'    => 'select',
						'label'   => __( 'Icon', 'adminify' ),
						'default' => 'chevron',
						'options' => array(
							'chevron' => __( 'Chevron', 'adminify' ),
							'plus'    => __( 'Plus / minus', 'adminify' ),
							'none'    => __( 'None', 'adminify' ),
						),
					),
					'icon_position' => array(
						'type'    => 'select',
						'label'   => __( 'Icon position', 'adminify' ),
						'default' => 'end',
						'options' => array(
							'end'   => __( 'Right', 'adminify' ),
							'start' => __( 'Left', 'adminify' ),
						),
					),
					'open_first'    => array(
						'type'    => 'toggle',
						'label'   => __( 'First item open', 'adminify' ),
						'default' => true,
					),
					'single'        => array(
						'type'    => 'toggle',
						'label'   => __( 'One open at a time', 'adminify' ),
						'default' => true,
						'help'    => __( 'opening an item closes the others', 'adminify' ),
					),
				) + self::accordion_style_fields(),
				'child_meta'   => array(
					'item' => array(
						'type'    => 'text',
						'label'   => __( 'Item title', 'adminify' ),
						'default' => __( 'Item', 'adminify' ),
					),
				),
				'render'       => BuiltIn::pro( 'adminify/accordion' ),
			)
		);
	}

	/**
	 * Columns: the children in a 12-wide grid, each column as wide and tall as column_spans() makes it.
	 *
	 * @param array<string, mixed>             $settings Settings.
	 * @param array<string, mixed>             $ctx      Render context.
	 * @param array<int, array<string, mixed>> $children Rendered children.
	 * @return string
	 */
	public static function columns( array $settings, array $ctx, array $children = array() ): string {
		$count   = max( 1, (int) $settings['columns'] );
		$columns = array_fill( 0, $count, array() );
		foreach ( array_values( $children ) as $index => $child ) {
			// A child saved before columns had a column of its own keeps its old place: one per cell.
			$column = isset( $child['meta']['column'] ) ? (int) $child['meta']['column'] - 1 : $index % $count;
			$columns[ min( max( 0, $column ), $count - 1 ) ][] = $child;
		}

		$spans = self::column_spans( $settings, $count );
		$html  = '';
		foreach ( $columns as $index => $stack ) {
			$html .= sprintf(
				'<div class="pxlbsadminify-columns__column" data-span="%1$d" style="grid-column:span %1$d;grid-row:span %2$d;display:flex;flex-direction:column;gap:%3$dpx;min-width:0;box-sizing:border-box;%4$s">%5$s</div>',
				$spans[ $index ][0],
				$spans[ $index ][1],
				(int) $settings['row_gap'],
				esc_attr( self::box_css( $settings, 'column' . ( $index + 1 ) . '_' ) ),
				self::cells( $stack, 'pxlbsadminify-columns__item' )
			);
		}

		return BuiltIn::wrap(
			'columns',
			$html,
			sprintf(
				// data-pxlbsadminify-grid: dashboard-grid.css stacks the columns by the room they have.
				'%4$s%5$s data-pxlbsadminify-grid="columns" style="display:grid;grid-template-columns:repeat(12,minmax(0,1fr));column-gap:%1$dpx;row-gap:%2$dpx;box-sizing:border-box;%3$s"',
				(int) $settings['gap'],
				(int) $settings['row_gap'],
				esc_attr( self::box_css( $settings, '' ) ),
				$settings['stretch'] ? ' data-stretch="1"' : '',
				// A theme published before the setting has none: Auto.
				'' === (string) ( $settings['tablet'] ?? '' ) ? '' : ' data-tablet="' . esc_attr( (string) $settings['tablet'] ) . '"'
			)
		);
	}

	/**
	 * Card group: a title and the children, as one card.
	 *
	 * @param array<string, mixed>             $settings Settings.
	 * @param array<string, mixed>             $ctx      Render context.
	 * @param array<int, array<string, mixed>> $children Rendered children.
	 * @return string
	 */
	public static function card_group( array $settings, array $ctx, array $children = array() ): string {
		return BuiltIn::wrap(
			'card-group',
			BuiltIn::title( (string) $settings['title'] ) . self::cells( $children, 'pxlbsadminify-card-group__item' )
		);
	}

	/**
	 * Each child's HTML in an element of its own.
	 *
	 * @param array<int, array<string, mixed>> $children Rendered children.
	 * @param string                           $css      Class of each element.
	 * @return string
	 */
	private static function cells( array $children, string $css ): string {
		$html = '';
		foreach ( $children as $child ) {
			// Under its id, so Runtime\Dashboard can aim the child's own Styles at it.
			$html .= sprintf(
				'<div class="%1$s" data-widget="%2$s">%3$s</div>',
				esc_attr( $css ),
				esc_attr( (string) ( $child['id'] ?? '' ) ),
				(string) ( $child['html'] ?? '' )
			);
		}

		return $html;
	}
}
