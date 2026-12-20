<?php
/**
 * The Dashboard, per theme.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilderModule;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Renderer;
use PXLBSAdminify\Inc\Classes\Pro_Upgrade;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * A theme with dashboard widgets replaces the site's Dashboard boxes and Welcome panel with its grid.
 * No hook exists inside #dashboard-widgets-wrap, so the grid is the one box left, made full width.
 */
final class Dashboard {

	/** Id of the box the grid is printed in. */
	const BOX = 'pxlbsadminify_dashboard';

	/**
	 * @var array<string, mixed> The compiled theme.
	 */
	private $theme;

	/**
	 * @param array<string, mixed> $compiled The compiled theme.
	 */
	public function __construct( array $compiled ) {
		$this->theme = $compiled;

		if ( ! empty( $compiled['dashboard'] ) ) {
			// Fires on the site's Dashboard only, once every plugin has added its boxes.
			add_action( 'wp_dashboard_setup', array( $this, 'replace' ), PHP_INT_MAX );
		}

		if ( isset( $compiled['dashboard_title'] ) && ! $compiled['dashboard_title'] ) {
			add_action( 'wp_dashboard_setup', array( $this, 'hide_title' ) );
		}
	}

	/**
	 * The Dashboard screen without its "Dashboard" heading: the theme turned it off.
	 *
	 * @return void
	 */
	public function hide_title(): void {
		add_action(
			'admin_head',
			static function () {
				echo '<style id="pxlbsadminify-dashboard-title">#wpbody-content>.wrap>h1{display:none}</style>' . "\n";
			}
		);
	}

	/**
	 * Swap WordPress's boxes for the grid.
	 *
	 * @return void
	 */
	public function replace(): void {
		global $wp_meta_boxes;

		$screen = get_current_screen();
		if ( ! $screen || 'dashboard' !== $screen->id ) {
			return;
		}

		// The widget library stands up a Dashboard screen to list its boxes;
		// removing them then would leave it nothing to enumerate.
		if ( \PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\WpDashboard::enumerating() ) {
			return;
		}

		// The grid draws WordPress's boxes with their own callbacks: kept, before
		// the boxes go.
		\PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\WpDashboard::prime();

		$deal = $wp_meta_boxes['dashboard']['normal']['core'][ Pro_Upgrade::WIDGET_ID ] ?? null;

		// phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- every box, whoever registered it.
		$wp_meta_boxes['dashboard'] = array();
		remove_all_actions( 'welcome_panel' );

		// A live deal is not part of the theme: it stays, above the grid.
		if ( $deal ) {
			add_meta_box( $deal['id'], $deal['title'], $deal['callback'], 'dashboard', 'normal', 'high' );
		}

		add_meta_box( self::BOX, __( 'Dashboard', 'adminify' ), array( $this, 'render' ), 'dashboard', 'normal', 'high' );
		add_filter( 'hidden_meta_boxes', array( $this, 'never_hidden' ) );
		add_action( 'admin_head', array( $this, 'print_style' ) );
	}

	/**
	 * Screen Options cannot hide the grid.
	 *
	 * @param string[] $hidden Ids of the boxes the user hid.
	 * @return string[]
	 */
	public function never_hidden( $hidden ) {
		return array_values( array_diff( (array) $hidden, array( self::BOX ) ) );
	}

	/**
	 * The grid.
	 *
	 * @return void
	 */
	public function render(): void {
		$id   = (int) $this->theme['id'];
		$html = Renderer::tree(
			(array) $this->theme['dashboard'],
			array(
				'theme_id'      => $id,
				'theme_version' => (int) $this->theme['version'],
				'frame'         => 'dashboard',
				'user'          => wp_get_current_user(),
				'preview'       => false,
			)
		);

		/**
		 * Fires before a frame's widgets are printed.
		 *
		 * @since 5.0.0
		 *
		 * @param string $frame    The frame: 'dashboard'.
		 * @param int    $theme_id Theme id.
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/before_render_frame', 'dashboard', $id );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- each widget's HTML went through wp_kses() in Renderer.
		printf( '<div class="pxlbsadminify-dashboard" data-theme="%1$d" data-pxlbsadminify-grid>%2$s</div>', $id, $html );

		/**
		 * Fires after a frame's widgets are printed.
		 *
		 * @since 5.0.0
		 *
		 * @param string $frame    The frame: 'dashboard'.
		 * @param int    $theme_id Theme id.
		 * @param string $html     The widgets' HTML, as printed.
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/after_render_frame', 'dashboard', $id, $html );

		if ( false !== strpos( $html, 'pxlbsadminify-widget--tabs' ) ) {
			// The strip's look, shared with the builder's canvas so both draw it the same.
			wp_register_style(
				'pxlbsadminify-ui-builder-dashboard-tabs',
				PXLBSADMINIFY_ASSETS . 'admin/modules/admin-ui-builder/dashboard/dashboard-tabs' . Utils::assets_ext( '.css' ),
				array(),
				PXLBSADMINIFY_VER
			);
			wp_styles()->do_items( 'pxlbsadminify-ui-builder-dashboard-tabs' );
		}

		if ( false !== strpos( $html, 'pxlbsadminify-widget--accordion' ) ) {
			// Shared with the builder's canvas; <details> opens and closes without a script.
			wp_register_style(
				'pxlbsadminify-ui-builder-dashboard-accordion',
				PXLBSADMINIFY_ASSETS . 'admin/modules/admin-ui-builder/dashboard/dashboard-accordion' . Utils::assets_ext( '.css' ),
				array(),
				PXLBSADMINIFY_VER
			);
			wp_styles()->do_items( 'pxlbsadminify-ui-builder-dashboard-accordion' );
		}
	}

	/**
	 * The grid's stylesheet. Colours follow the Admin UI Builder's variables when
	 * it prints them, and fall back to wp-admin's.
	 *
	 * @return void
	 */
	public function print_style(): void {
		$box = '#' . self::BOX;
		// Below Screen Options and Help, which float: beside them the wrap (overflow:hidden) narrows, as the
		// grid, a size container (dashboard-grid.css), no longer holds it wide.
		$css = '#dashboard-widgets-wrap{clear:both}'
			. '#dashboard-widgets .postbox-container{float:none;width:100%!important;min-height:0}'
			. '#dashboard-widgets #postbox-container-2,#dashboard-widgets #postbox-container-3,#dashboard-widgets #postbox-container-4{display:none}'
			. '#dashboard-widgets .meta-box-sortables{min-height:0;margin:0}'
			. $box . '{margin:0;border:0;background:none;box-shadow:none}'
			. $box . '>.postbox-header,label[for="' . self::BOX . '-hide"]{display:none}'
			. $box . '>.inside{margin:0;padding:0}'
			. '.pxlbsadminify-dashboard{display:grid;grid-template-columns:repeat(12,minmax(0,1fr));gap:16px;align-items:start;grid-auto-flow:row dense}'
			// A cell taller than a row fills the rows it spans, its card too.
			. '.pxlbsadminify-dashboard__cell--tall{align-self:stretch;display:flex;flex-direction:column}'
			. '.pxlbsadminify-dashboard__cell--tall>.pxlbsadminify-widget{flex:1 1 auto}'
			. '.pxlbsadminify-dashboard__cell--tall :is(.pxlbsadminify-widget--wp-box,.pxlbsadminify-widget__wp-inside){display:flex;flex-direction:column}'
			. '.pxlbsadminify-dashboard__cell--tall :is(.pxlbsadminify-widget__wp-inside,.pxlbsadminify-widget__wp-inside>.postbox,.pxlbsadminify-widget__wp-inside>.welcome-panel){flex:1 1 auto}'
			// Columns' "Full height widgets": each column's widgets share its height, cards and all.
			. '.pxlbsadminify-widget--columns[data-stretch] .pxlbsadminify-columns__item{flex:1 1 auto;display:flex;flex-direction:column}'
			. '.pxlbsadminify-widget--columns[data-stretch] :is(.pxlbsadminify-columns__item>.pxlbsadminify-widget,.pxlbsadminify-widget__wp-inside,.pxlbsadminify-widget__wp-inside>.postbox){flex:1 1 auto}'
			. '.pxlbsadminify-widget--columns[data-stretch] :is(.pxlbsadminify-widget--wp-box,.pxlbsadminify-widget__wp-inside){display:flex;flex-direction:column}'
			. '.pxlbsadminify-dashboard__cell{box-sizing:border-box;min-width:0;padding:16px;border:1px solid #dedee7;border-radius:12px;background:#fff}'
			. '.pxlbsadminify-dashboard__cell a{color:var(--pxlbsadminify-primary,#2271b1)}'
			. '.pxlbsadminify-dashboard__cell iframe,.pxlbsadminify-dashboard__cell img{max-width:100%}'
			. '.pxlbsadminify-widget__title{margin:0 0 8px;font-size:14px}'
			. '.pxlbsadminify-widget--error{color:#b32d2e}'
			// Tabs only lays out, as Columns does: no card of its own; a tab's single widget is carded.
			. '.pxlbsadminify-dashboard__cell:has(>:is(.pxlbsadminify-widget--tabs,.pxlbsadminify-widget--accordion)){padding:0;border:0;border-radius:0;background:none}'
			. '.pxlbsadminify-tabs__panel>.pxlbsadminify-widget:not(.pxlbsadminify-widget--columns):not(.pxlbsadminify-widget--wp-box){padding:16px;border:1px solid #dedee7;border-radius:12px;background:#fff}'
			. '@media (max-width:782px){.pxlbsadminify-dashboard__cell,.pxlbsadminify-columns__column{grid-column:1/-1!important;grid-row:auto!important}}'
			. self::boxes_css()
			. self::widgets_css( (array) $this->theme['dashboard'] );

		// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- constant rules, and widget styles FrameSchema::style() kept to colours, numbers and listed keywords.
		echo '<style id="pxlbsadminify-dashboard-style">' . $css . "</style>\n";

		// The grid's and Columns' tiers by their own width; shared with the builder's canvas.
		wp_register_style(
			'pxlbsadminify-ui-builder-dashboard-grid',
			PXLBSADMINIFY_ASSETS . 'admin/modules/admin-ui-builder/dashboard/dashboard-grid' . Utils::assets_ext( '.css' ),
			array(),
			PXLBSADMINIFY_VER
		);
		wp_styles()->do_items( 'pxlbsadminify-ui-builder-dashboard-grid' );
	}

	/**
	 * Each widget's own header and body, from its Styles tab: top-level cells, and the children a
	 * container wraps under their id (Columns' items). Tabs' children have no wrapper to aim at.
	 *
	 * @param array<int, array<string, mixed>> $nodes The compiled dashboard.
	 * @return string
	 */
	private static function widgets_css( array $nodes ): string {
		$css = '';

		foreach ( $nodes as $node ) {
			$cell   = '#dashboard-widgets .pxlbsadminify-dashboard [data-widget="' . esc_attr( (string) $node['id'] ) . '"]';
			$header = self::part_css( (array) ( $node['style']['header'] ?? array() ) );
			$body   = self::part_css( (array) ( $node['style']['body'] ?? array() ) );

			if ( $header ) {
				// The title itself too: wp-admin's and the theme's own heading rules colour and size it.
				$css .= $cell . '>.pxlbsadminify-widget>.pxlbsadminify-widget__title,' . $cell . ' .postbox-header,' . $cell . ' .postbox-header>h2{' . self::declarations( $header ) . '}';
				// A header background keeps the box's rounded top corners.
				$css .= $cell . ' .postbox-header{border-top-left-radius:inherit;border-top-right-radius:inherit}' . $cell . ' .postbox-header>h2{background:none!important}';
			}
			if ( isset( $body['background'] ) ) {
				$css .= $cell . ',' . $cell . ' .postbox{background:' . $body['background'] . '!important}';
				unset( $body['background'] );
			}
			// Widgets and WordPress's boxes size and colour their own text in px, so the Body style
			// goes on every element under the header; links keep their colour.
			// A WordPress box's body is its postbox's .inside, below the postbox's own header.
			$content = $cell . '>.pxlbsadminify-widget>:not(.pxlbsadminify-widget__title):not(:has(>.postbox))';
			$inside  = $cell . ' .postbox>.inside';
			if ( isset( $body['color'] ) ) {
				$css .= $content . ',' . $content . ' :not(a),' . $inside . ',' . $inside . ' :not(a){color:' . $body['color'] . '!important}';
				unset( $body['color'] );
			}
			if ( $body ) {
				$css .= $content . ',' . $content . ' *,' . $inside . ',' . $inside . ' *{' . self::declarations( $body ) . '}';
			}

			$css .= self::widgets_css( (array) ( $node['children'] ?? array() ) );
		}

		return $css;
	}

	/**
	 * One part's style as property => value, only what is set.
	 *
	 * @param array<string, string> $part Sanitised by FrameSchema::style().
	 * @return array<string, string>
	 */
	private static function part_css( array $part ): array {
		return AdminUiBuilderModule::typography( $part ) + array_filter(
			array(
				'font-size'   => AdminUiBuilderModule::css_size( $part, 'font_size' ),
				'line-height' => AdminUiBuilderModule::css_size( $part, 'line_height' ),
				'color'       => (string) ( $part['color'] ?? '' ),
				'background'  => (string) ( $part['background'] ?? '' ),
			),
			'strlen'
		);
	}

	/**
	 * Property => value pairs as a declaration block's inside.
	 *
	 * @param array<string, string> $props Properties.
	 * @return string
	 */
	private static function declarations( array $props ): string {
		$out = '';
		foreach ( $props as $property => $value ) {
			// The user's own override: over wp-admin's, plugins' and the theme's rules for the box.
			$out .= $property . ':' . $value . '!important;';
		}

		return $out;
	}

	/**
	 * WordPress's own Dashboard boxes, as cards.
	 * Core's rules need wrapper markup these boxes lack, so they are styled as the canvas draws them.
	 *
	 * @return string
	 */
	private static function boxes_css(): string {
		$box     = '.pxlbsadminify-dashboard .pxlbsadminify-widget--wp-box';
		$welcome = $box . '[data-wp-box="welcome_panel"]';

		return // The card's name across its top with a rule under it, as on WordPress's own boxes
			// (under the Dashboard's id, since core styles every heading in there by it).
			// Top corners: the cell's 12px less its border, so a header background stays inside.
			// On a cell, in Columns or in a tab: wherever the widget is carded.
			'#dashboard-widgets :is(.pxlbsadminify-dashboard__cell,.pxlbsadminify-columns__item,.pxlbsadminify-tabs__panel)>.pxlbsadminify-widget>.pxlbsadminify-widget__title{margin:-16px -16px 14px;padding:12px 16px;border-bottom:1px solid #dedee7;border-radius:11px 11px 0 0;font-size:14px;font-weight:600;line-height:1.4;color:#1d2327}'
			// WordPress's boxes bring their own card (postbox, Welcome panel): none around them,
			// and none of the margin core spaces them with, since the grid has its gap.
			. '.pxlbsadminify-dashboard__cell:has(>.pxlbsadminify-widget--wp-box){padding:0;border:0;border-radius:0;background:none}'
			. $box . ' :is(.postbox,.welcome-panel){margin:0;min-width:0}'
			// Columns only lays out: no card of its own; what it holds is carded like a cell, or by its postbox.
			. '.pxlbsadminify-dashboard__cell:has(>.pxlbsadminify-widget--columns){padding:0;border:0;border-radius:0;background:none}'
			. '.pxlbsadminify-widget--columns .pxlbsadminify-columns__item:not(:has(>.pxlbsadminify-widget--wp-box)){padding:16px;border:1px solid #dedee7;border-radius:12px;background:#fff}'
			// What core gives a box's .hndle title, which these titles go without (see WpDashboard::render()).
			. '#dashboard-widgets ' . $box . ' .postbox-header>h2{flex-grow:1;display:flex;justify-content:space-between;align-items:center;margin:0;padding:12px 16px;font-size:14px;line-height:1.4}'
			// Core's own values again: the grid sits in #dashboard-widgets, whose heading and link rules outrank them.
			. '#dashboard-widgets ' . $welcome . ' .welcome-panel h2{margin:0;padding:0;font-size:48px;font-weight:600;line-height:1.25;color:inherit}'
			. '#dashboard-widgets ' . $welcome . ' .welcome-panel h3{margin:0;font-size:20px;font-weight:400;line-height:1.4;color:inherit}'
			. '#dashboard-widgets ' . $welcome . ' .welcome-panel-header p{margin:.5em 0 0;font-size:20px;line-height:1.4}'
			. '#dashboard-widgets ' . $welcome . ' .welcome-panel-header a{color:inherit}';
	}
}
