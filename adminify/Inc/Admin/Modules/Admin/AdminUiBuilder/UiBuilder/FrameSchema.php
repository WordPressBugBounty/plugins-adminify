<?php
/**
 * The shape of a theme's frames.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\FieldTypes;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Defaults and sanitising for `frames`: the dashboard widget tree, and the admin bar and menu rules.
 * Unlisted items keep WordPress's place and stay visible; the tree is dashboard > container > child.
 */
final class FrameSchema {

	/** Longest items list kept. */
	const MAX_ITEMS = 200;

	/** A top-level widget's span on a tablet-wide grid; 0 (Auto) leaves it to dashboard-grid.css. */
	const TABLET_SPANS = array( 0, 4, 6, 12 );

	/** A widget part's typography keys: the Admin Menu's, sanitised by ThemeSchema::menu_styles(). */
	const TYPOGRAPHY = array( 'font_size', 'font_size_unit', 'font_weight', 'text_transform', 'font_style', 'text_decoration', 'line_height', 'line_height_unit', 'letter_spacing', 'letter_spacing_unit', 'word_spacing', 'word_spacing_unit' );

	/**
	 * Frames of a blank theme.
	 *
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		return array(
			'dashboard'  => array(
				'children' => array(),
			),
			'admin_bar'  => array(
				'items' => array(),
				'style' => array(
					// null: the layout's own.
					'height' => null,
					'gap'    => null,
				),
			),
			'admin_menu' => array(
				'items' => array(),
			),
		);
	}

	/**
	 * Reduce anything to valid frames.
	 *
	 * @param mixed $input Decoded JSON from a request, or stored data.
	 * @return array<string, mixed>
	 */
	public static function sanitize( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = self::defaults();

		$ids                          = array();
		$out['dashboard']['children'] = self::nodes( $input['dashboard']['children'] ?? array(), $ids, null );

		$bar                       = isset( $input['admin_bar'] ) && is_array( $input['admin_bar'] ) ? $input['admin_bar'] : array();
		$out['admin_bar']['items'] = self::items( $bar['items'] ?? array(), 'id' );

		$style = isset( $bar['style'] ) && is_array( $bar['style'] ) ? $bar['style'] : array();
		// 46/8 were the old stored defaults, never applied: read them as unset.
		if ( isset( $style['height'], $style['gap'] ) && 46 === (int) $style['height'] && 8 === (int) $style['gap'] ) {
			$style = array_diff_key( $style, array_flip( array( 'height', 'gap' ) ) );
		}
		if ( isset( $style['height'] ) && is_numeric( $style['height'] ) ) {
			$out['admin_bar']['style']['height'] = max( 24, min( 160, (int) $style['height'] ) );
		}
		if ( isset( $style['gap'] ) && is_numeric( $style['gap'] ) ) {
			$out['admin_bar']['style']['gap'] = max( 0, min( 64, (int) $style['gap'] ) );
		}

		$menu                       = isset( $input['admin_menu'] ) && is_array( $input['admin_menu'] ) ? $input['admin_menu'] : array();
		$out['admin_menu']['items'] = self::items( $menu['items'] ?? array(), 'slug' );

		return $out;
	}

	/**
	 * Widget nodes at one level of the tree.
	 *
	 * @param mixed                     $nodes  Nodes.
	 * @param array<string, true>       $ids    Ids already used anywhere in the tree.
	 * @param array<string, mixed>|null $parent      The container's definition, or null at the top level.
	 * @param string                    $parent_type The container's type, '' at the top level.
	 * @return array<int, array<string, mixed>>
	 */
	private static function nodes( $nodes, array &$ids, ?array $parent, string $parent_type = '' ): array {
		$registry = Registry::instance();
		$out      = array();

		foreach ( is_array( $nodes ) ? $nodes : array() as $node ) {
			$type   = is_array( $node ) && isset( $node['type'] ) && is_string( $node['type'] ) ? $node['type'] : '';
			$widget = $registry->get( $type );

			// Unknown widgets are dropped, and so is a container where no container may hold it.
			if ( ! $widget || ( $parent && $widget['container'] && ! self::holds_layout( $parent_type, $type ) ) ) {
				continue;
			}

			$id = isset( $node['id'] ) && is_string( $node['id'] ) ? $node['id'] : '';
			while ( ! preg_match( '/^[a-z0-9-]{1,32}$/', $id ) || isset( $ids[ $id ] ) ) {
				$id = 'w' . strtolower( wp_generate_password( 8, false ) );
			}
			$ids[ $id ] = true;

			$span = isset( $node['span'] ) && is_numeric( $node['span'] ) ? (int) $node['span'] : 0;
			$rows = isset( $node['rows'] ) && is_numeric( $node['rows'] ) ? (int) $node['rows'] : 1;
			// Its span on a tablet-wide grid (dashboard-grid.css); 0 leaves it to the grid. Top level only.
			$tablet = isset( $node['tablet'] ) && is_numeric( $node['tablet'] ) ? (int) $node['tablet'] : 0;

			$out[] = array(
				'id'         => $id,
				'type'       => $type,
				'span'       => in_array( $span, Registry::SPANS, true ) ? $span : $widget['default_span'],
				// Rows are the dashboard grid's; a container's child has none, and the layouts grow to fit.
				'rows'       => $parent || $widget['container'] ? 1 : max( 1, min( Registry::ROWS_MAX, $rows ) ),
				'tablet'     => ! $parent && in_array( $tablet, self::TABLET_SPANS, true ) ? $tablet : 0,
				'settings'   => $registry->settings( $type, $node['settings'] ?? array() ),
				'visibility' => array(
					'roles' => ThemeSchema::roles( $node['visibility']['roles'] ?? array() ),
				),
				'hidden'     => isset( $node['hidden'] ) && (bool) $node['hidden'],
				'style'      => self::style( $node['style'] ?? array() ),
				'meta'       => $parent ? FieldTypes::values( $parent['child_meta'], $node['meta'] ?? array() ) : array(),
				'children'   => $widget['container'] ? self::nodes( $node['children'] ?? array(), $ids, $widget, $type ) : array(),
			);
		}

		return $out;
	}

	/**
	 * Whether a container may hold a layout: only Columns, inside Tabs, Accordion or Card group.
	 * The builder's edit.ts canHold() keeps the same rule.
	 *
	 * @param string $container The container's type.
	 * @param string $child     The layout's type.
	 * @return bool
	 */
	private static function holds_layout( string $container, string $child ): bool {
		return in_array( $container, array( 'adminify/tabs', 'adminify/accordion', 'adminify/card-group' ), true ) && 'adminify/columns' === $child;
	}

	/**
	 * A widget's own look: its header and body, each a text colour, a background and typography;
	 * the header may be hidden.
	 * Only what is set is kept; a unit without its size is dropped.
	 *
	 * @param mixed $input Stored or submitted style.
	 * @return array<string, array<string, string>>
	 */
	public static function style( $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = array();

		foreach ( array( 'header', 'body' ) as $part ) {
			$raw  = isset( $input[ $part ] ) && is_array( $input[ $part ] ) ? $input[ $part ] : array();
			$look = array_intersect_key( ThemeSchema::menu_styles( $raw ), array_flip( self::TYPOGRAPHY ) );
			foreach ( array( 'font_size', 'line_height', 'letter_spacing', 'word_spacing' ) as $size ) {
				if ( '' === $look[ $size ] ) {
					unset( $look[ $size . '_unit' ] );
				}
			}
			$look['color']      = Utils::sanitize_color( $raw['color'] ?? '' );
			$look['background'] = Utils::sanitize_color( $raw['background'] ?? '' );
			// Settings → Hide Heading, header only.
			$look['hidden'] = 'header' === $part && ! empty( $raw['hidden'] ) ? '1' : '';

			$look = array_filter( $look, 'strlen' );
			if ( $look ) {
				$out[ $part ] = $look;
			}
		}

		return $out;
	}

	/**
	 * An ordered list of show / hide rules, without repeats.
	 *
	 * @param mixed  $items Rules.
	 * @param string $key   'id' (an admin bar node) or 'slug' (an admin menu entry).
	 * @return array<int, array<string, mixed>>
	 */
	private static function items( $items, string $key ): array {
		$out = array();

		foreach ( is_array( $items ) ? $items : array() as $item ) {
			if ( count( $out ) >= self::MAX_ITEMS ) {
				break;
			}

			$name = is_array( $item ) && isset( $item[ $key ] ) && is_string( $item[ $key ] ) ? $item[ $key ] : '';
			if ( 'id' === $key ) {
				$valid = (bool) preg_match( '/^[A-Za-z0-9_-]{1,80}$/', $name );
			} else {
				// Menu slugs are file names and query strings: edit.php?post_type=page.
				$name  = sanitize_text_field( $name );
				$valid = '' !== $name && strlen( $name ) <= 200;
			}

			if ( ! $valid || isset( $out[ $name ] ) ) {
				continue;
			}

			$out[ $name ] = array(
				$key     => $name,
				'hidden' => isset( $item['hidden'] ) && (bool) $item['hidden'],
			);
		}

		return array_values( $out );
	}
}
