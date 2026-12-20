<?php
/**
 * The admin bar, per theme.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\FrameSchema;

/**
 * Hides and reorders toolbar nodes on `wp_before_admin_bar_render`, when all plugins' nodes exist.
 * The account menu is never hidden, so a user can always log out. Height and gap are read by
 * default-ui.css (WordPress's bar) and the shell's stylesheets.
 */
final class AdminBar {

	/** Nodes no rule can hide. */
	const PROTECTED_NODES = array( 'top-secondary', 'my-account', 'user-actions', 'logout' );

	/**
	 * @var array<string, mixed> The compiled `admin_bar`: hide, order, style.
	 */
	private $bar;

	/**
	 * @param array<string, mixed> $compiled The compiled theme.
	 */
	public function __construct( array $compiled ) {
		/**
		 * Filter a theme's admin bar rules for the signed-in user.
		 *
		 * @since 5.0.0
		 *
		 * @param array    $bar      `hide` (node ids), `order` (node ids, first to last) and `style`.
		 * @param int      $theme_id The theme being applied.
		 * @param \WP_User $user     The signed-in user.
		 */
		$this->bar = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_bar_items', (array) $compiled['admin_bar'], (int) $compiled['id'], wp_get_current_user() );
		// A row compiled before height/gap could be unset still carries the old 46/8.
		$this->bar['style'] = FrameSchema::sanitize( array( 'admin_bar' => array( 'style' => (array) ( $this->bar['style'] ?? array() ) ) ) )['admin_bar']['style'];

		if ( $this->bar['hide'] || $this->bar['order'] ) {
			add_action( 'wp_before_admin_bar_render', array( $this, 'apply' ), 20 );
		}

		add_action( 'admin_head', array( $this, 'print_style' ) );
		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
	}

	/**
	 * Remove the hidden nodes, and put the ordered ones first.
	 *
	 * @return void
	 */
	public function apply(): void {
		global $wp_admin_bar;

		if ( ! $wp_admin_bar instanceof \WP_Admin_Bar ) {
			return;
		}

		foreach ( array_diff( (array) $this->bar['hide'], self::PROTECTED_NODES ) as $id ) {
			$wp_admin_bar->remove_node( $id );
		}

		// Top level: on the bar itself, left (no parent) or right (top-secondary).
		// Groups are left where they are; they hold nodes, they are not items.
		$top = array();
		foreach ( (array) $wp_admin_bar->get_nodes() as $id => $node ) {
			if ( ! $node->group && in_array( $node->parent, array( false, '', 'root-default', 'top-secondary' ), true ) ) {
				$top[ $id ] = $node;
			}
		}

		$first = array_intersect_key( array_flip( (array) $this->bar['order'] ), $top );
		if ( ! $first ) {
			return;
		}

		// A node added again goes to the end, so re-adding all in order is the reorder.
		// Children name their parent by id and are left alone.
		foreach ( array_keys( $first + $top ) as $id ) {
			$wp_admin_bar->remove_node( $id );
			$wp_admin_bar->add_node( (array) $top[ $id ] );
		}
	}

	/**
	 * The theme's height and gap and Admin Bar Editor's colours, as variables; unset ones are left to the layout.
	 *
	 * @return void
	 */
	public function print_style(): void {
		$vars = '';
		foreach ( array( 'height', 'gap' ) as $key ) {
			if ( null !== $this->bar['style'][ $key ] ) {
				$vars .= sprintf( '--pxlbsadminify-bar-%s:%dpx;', $key, (int) $this->bar['style'][ $key ] );
			}
		}

		foreach ( self::addon_colors() as $key => $color ) {
			$vars .= sprintf( '--pxlbsadminify-bar-%s:%s;', $key, $color );
		}

		if ( '' !== $vars ) {
			printf( '<style id="pxlbsadminify-bar-style">:root{%s}</style>' . "\n", esc_html( $vars ) );
		}
	}

	/**
	 * Admin Bar Editor's (Pro) colours, for the shell's topbar; its own CSS reaches only #wpadminbar.
	 *
	 * @return array<string, string> Variable suffix => colour, set ones only.
	 */
	private static function addon_colors(): array {
		if ( ! function_exists( 'jlt_admin_bar_editor_is_premium' ) || ! jlt_admin_bar_editor_is_premium() ) {
			return array();
		}

		$set  = self::addon_settings();
		$text = (array) ( $set['admin_bar_text_color'] ?? array() );
		$drop = (array) ( $set['admin_bar_dropdown_color'] ?? array() );
		$new  = (array) ( $set['admin_bar_new_button_color'] ?? array() );
		$grad = (array) ( $set['admin_bar_bg_gradient'] ?? array() );

		$bg = $set['admin_bar_bg_color'] ?? '';
		if ( 'gradient' === ( $set['admin_bar_bg_type'] ?? 'color' ) ) {
			$bg = empty( $grad['first_color'] ) || empty( $grad['second_color'] ) ? ''
				: sprintf( 'linear-gradient(%s,%s,%s)', empty( $grad['direction'] ) ? 'to right' : $grad['direction'], $grad['first_color'], $grad['second_color'] );
		}

		$colors = array(
			'bg'            => $bg,
			'text'          => $text['color'] ?? '',
			'hover'         => $text['hover'] ?? '',
			'hover-bg'      => $text['bg_hover'] ?? '',
			'drop-bg'       => $drop['wrapper_bg'] ?? '',
			'drop-hover-bg' => $drop['bg_color'] ?? '',
			'drop-link'     => $drop['link_color'] ?? '',
			'drop-hover'    => $drop['hover_color'] ?? '',
			'new-bg'        => $new['bg_color'] ?? '',
			'new-text'      => $new['link_color'] ?? '',
			'new-hover'     => $new['hover_color'] ?? '',
		);

		// Stored by another plugin: only colour characters, so a value cannot close the rule.
		return array_filter(
			$colors,
			static function ( $color ) {
				return is_string( $color ) && preg_match( '/^[\w#(),.%\s-]+$/', $color );
			}
		);
	}

	/**
	 * Admin Bar Editor's saved `admin_bar_settings`, while it is active.
	 *
	 * @return array<string, mixed>
	 */
	private static function addon_settings(): array {
		if ( ! class_exists( '\JewelTheme\AdminBarEditor\AdminBarEditor' ) ) {
			return array();
		}

		return (array) ( ( (array) get_option( '_jltadminbar_settings' ) )['admin_bar_settings'] ?? array() );
	}

	/**
	 * Mark the page with what the theme sets and where Admin Bar Editor puts the bar, for default-ui.css and the shell.
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		$style = (array) $this->bar['style'];

		return $classes
			. ( null === $style['height'] ? '' : ' pxlbsadminify-bar-height' )
			. ( null === $style['gap'] ? '' : ' pxlbsadminify-bar-gap' )
			. ( 'bottom' === ( self::addon_settings()['admin_bar_position'] ?? '' ) ? ' pxlbsadminify-bar-bottom' : '' )
			. ' ';
	}
}
