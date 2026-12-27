<?php
/**
 * Adminify UI: fixes for other plugins' admin screens.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeRepository;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\WpDashboard;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Fixes for other plugins under the shell: bars pinned beside wp-admin's menu, and preset leaks.
 * Add a third_party_<name>() method plus a $third_party_plugins entry; rules, or rules in one @media.
 * Plugins drawn in a shadow root (Query Monitor) are fixed in dev/admin/modules/admin-ui-builder/shell/lib/thirdParty.ts.
 */
trait ThirdPartyCompat {

	/**
	 * Section (a third_party_<name>() method below) => the plugin it is for;
	 * '' = always. A third_party_<name>_shell() method, if any, is for the shell's own menu and topbar.
	 *
	 * @var array<string, string>
	 */
	private static $third_party_plugins = array(
		'general'           => '',
		'elementor'         => 'elementor/elementor.php',
		'fluent_support'    => 'fluent-support/fluent-support.php',
		'fluent_affiliate'  => 'fluent-affiliate/fluent-affiliate.php',
		'fluent_cart'       => 'fluent-cart/fluent-cart.php',
		'fluent_crm'        => 'fluent-crm/fluent-crm.php',
		'fluent_auth'       => 'fluent-security/fluent-security.php',
		'wp_optimize'       => 'wp-optimize/wp-optimize.php',
		'aioseo'            => 'all-in-one-seo-pack/all_in_one_seo_pack.php',
		'gravity_forms'     => 'gravityforms/gravityforms.php',
		'woocommerce'       => 'woocommerce/woocommerce.php',
		'surecart'          => 'surecart/surecart.php',
		'suremembers'       => 'suremember/suremember.php',
		'wpcode'            => 'insert-headers-and-footers/ihaf.php',
		'meta_box'          => 'meta-box/meta-box.php',
		'motopress_booking' => 'motopress-hotel-booking-lite/motopress-hotel-booking.php',
		'db_cleaner'        => 'advanced-database-cleaner-pro/advanced-db-cleaner.php',
		'demo_import'       => 'one-click-demo-import/one-click-demo-import.php',
		'updraftplus'       => 'updraftplus/updraftplus.php',
		'wpbakery'          => 'js_composer/js_composer.php',
		'classic_editor'    => 'classic-editor/classic-editor.php',
		'tinymce_advanced'  => 'tinymce-advanced/tinymce-advanced.php',
		'tinymce_templates' => 'tinymce-templates/tinymce-templates.php',
	);

	/**
	 * From Concerns\Shell — declared so editors can resolve it here.
	 *
	 * @return bool
	 */
	abstract public function renders(): bool;

	/**
	 * Keep Adminify's files on screens that drop other plugins' assets.
	 * Fluent's "no conflict" mode would otherwise dequeue the page stylesheet, and the shell's room.
	 *
	 * @return void
	 */
	public function third_party_hooks() {
		$allow = static function ( $slugs ) {
			$slugs   = (array) $slugs;
			$slugs[] = '\/adminify\/';

			return $slugs;
		};

		// Each list is a set of patterns matched against an asset's URL.
		foreach (
			array(
				'fluent_boards/asset_listed_slugs',
				'fluent_booking/asset_listed_slugs',
				'fluent_crm_asset_listed_slugs',
				'fluent_community/asset_listed_slugs',
				'fluent_com_editor/asset_listed_slugs',
				'fluent_snippets_asset_listed_slugs',
			) as $filter
		) {
			add_filter( $filter, $allow );
		}

		// Fluent Forms lists plain slugs, not patterns.
		add_filter(
			'fluentform/exclude_js_slugs_from_dequeue',
			static function ( $slugs ) {
				$slugs   = (array) $slugs;
				$slugs[] = 'adminify';

				return $slugs;
			}
		);

		// The older switches, from before the lists.
		add_filter( 'fluentcrm_skip_no_conflict', '__return_true' );
		add_filter( 'fluentform_skip_no_conflict', '__return_true' );
	}

	/**
	 * WP Dashboard Notes: a note added or trashed is added to or taken off every theme's dashboard grid.
	 * Hooked on every request: the plugin creates and trashes notes over AJAX.
	 *
	 * @return void
	 */
	public function dashboard_notes_hooks() {
		if ( ! Utils::is_plugin_active( 'wp-dashboard-notes/wp-dashboard-notes.php' ) ) {
			return;
		}

		add_action(
			'wp_insert_post',
			static function ( $post_id, $post, $update ) {
				if ( ! $update && 'note' === $post->post_type ) {
					self::sync_dashboard_note( (int) $post_id, true );
				}
			},
			10,
			3
		);
		add_action(
			'trashed_post',
			static function ( $post_id ) {
				if ( 'note' === get_post_type( $post_id ) ) {
					self::sync_dashboard_note( (int) $post_id, false );
				}
			}
		);
	}

	/**
	 * Add a note's box to, or remove it from, each theme whose dashboard is a grid.
	 *
	 * @param int  $note_id Note post id; its box is note_<id>, its widget type wp/note-<id>.
	 * @param bool $add     True to add at the grid's end, false to remove wherever it sits.
	 * @return void
	 */
	private static function sync_dashboard_note( int $note_id, bool $add ): void {
		$type = WpDashboard::VENDOR . '/note-' . $note_id;

		$without = static function ( array $nodes ) use ( &$without, $type ): array {
			$kept = array();
			foreach ( $nodes as $node ) {
				if ( ( $node['type'] ?? '' ) === $type ) {
					continue;
				}
				$node['children'] = $without( (array) ( $node['children'] ?? array() ) );
				$kept[]           = $node;
			}

			return $kept;
		};

		foreach ( ThemeRepository::all() as $theme ) {
			// No grid: WordPress's own boxes show, the note with them.
			if ( empty( $theme['draft']['frames']['dashboard']['children'] ) ) {
				continue;
			}

			ThemeRepository::rewrite(
				(int) $theme['id'],
				static function ( array $data ) use ( $add, $type, $note_id, $without ): array {
					$frames   = $data['frames'];
					$children = $without( $frames['dashboard']['children'] );
					if ( $add ) {
						$children[] = array(
							'id'   => 'wnote-' . $note_id,
							'type' => $type,
						);
					}
					$frames['dashboard']['children'] = $children;

					return array( 'frames' => $frames );
				}
			);
		}
	}

	/**
	 * Print the fixes that apply, after other plugins' own styles (priority 100).
	 *
	 * @return void
	 */
	public function enqueue_third_party_fixes() {
		if ( ! $this->renders() ) {
			return;
		}

		$css = self::third_party_css();
		if ( '' === $css ) {
			return;
		}

		wp_register_style( AdminUiBuilder::HANDLE . '-third-party', false, array(), PXLBSADMINIFY_VER );
		wp_enqueue_style( AdminUiBuilder::HANDLE . '-third-party' );
		wp_add_inline_style( AdminUiBuilder::HANDLE . '-third-party', $css );
	}

	/**
	 * The CSS that applies here: the general block and the active plugins',
	 * scoped to the shell's class and trimmed of whitespace.
	 *
	 * @param string $part '' for the page, '_shell' for inside the shell's shadow root.
	 * @return string
	 */
	private static function third_party_css( string $part = '' ): string {
		$css = '';

		foreach ( self::$third_party_plugins as $section => $plugin ) {
			$method = 'third_party_' . $section . $part;
			if ( method_exists( self::class, $method ) && ( '' === $plugin || Utils::is_plugin_active( $plugin ) ) ) {
				$css .= self::$method();
			}
		}

		return trim( self::scope_to_shell( $css, $part ? '.pxlbsadminify-theme' : 'body.' . AdminUiBuilder::BODY_CLASS ) );
	}

	/**
	 * Prefix each rule's selectors with the scope. `&x` joins it directly
	 * (a class on <body>); anything else becomes a descendant.
	 *
	 * @param string $css   Rules: `selectors { declarations }`, also inside @media; no comments, no commas inside `:is()`.
	 * @param string $scope body.pxlbsadminify-theme, or the shell's root in its shadow root.
	 * @return string
	 */
	private static function scope_to_shell( string $css, string $scope ): string {
		return (string) preg_replace_callback(
			'/([^{}]+)\{([^{}]*)\}/',
			static function ( array $rule ) use ( $scope ): string {
				$selectors    = array_map(
					static function ( string $selector ) use ( $scope ): string {
						$selector = trim( (string) preg_replace( '/\s+/', ' ', $selector ) );
						return '&' === substr( $selector, 0, 1 ) ? $scope . substr( $selector, 1 ) : $scope . ' ' . $selector;
					},
					array_filter( array_map( 'trim', explode( ',', $rule[1] ) ), 'strlen' )
				);
				$declarations = trim( (string) preg_replace( '/\s+/', ' ', $rule[2] ) );

				return implode( ',', $selectors ) . '{' . $declarations . '}';
			},
			$css
		);
	}

	/**
	 * Always. The Command Palette's search box is a plain text input, so the
	 * preset's field focus ring (styles/theme/_controls.scss) lands on it.
	 * Freemius's opt-in screen keeps its white text on its grey licence bar.
	 *
	 * @return string
	 */
	private static function third_party_general(): string {
		return '
			.commands-command-menu__container input[cmdk-input],
			.commands-command-menu__container input[cmdk-input]:focus,
			.commands-command-menu__container input[cmdk-input]:focus-visible {
				border: 0 !important;
				outline: 0 !important;
				box-shadow: none !important;
			}
			#fs_connect .fs-freemium-licensing p,
			#fs_connect .fs-freemium-licensing a {
				color: #fff !important;
			}
		';
	}

	/**
	 * Elementor's "Editor One" screens: its script measures wp-admin's hidden menu and toolbar as 0.
	 * So the offsets are set on the parts themselves, which outranks its inline values.
	 *
	 * @return string
	 */
	private static function third_party_elementor(): string {
		return '
			#e-admin-top-bar-root {
				top: var(--pxlbsadminify-theme-top) !important;
				right: var(--pxlbsadminify-theme-right) !important;
				left: var(--pxlbsadminify-theme-left) !important;
				width: auto !important;
				margin-left: 0 !important;
			}
			&.e-has-sidebar-navigation #editor-one-sidebar-navigation,
			&.e-has-sidebar-navigation #editor-one-top-bar,
			&.e-has-sidebar-navigation #wpbody {
				--editor-one-sidebar-left-offset: var(--pxlbsadminify-theme-left);
				--editor-one-wordpress-admin-bar-height: var(--pxlbsadminify-theme-top);
				--e-admin-bar-height: var(--pxlbsadminify-theme-top);
			}
			&.e-has-sidebar-navigation #editor-one-top-bar > header {
				top: var(--pxlbsadminify-theme-top) !important;
			}
			#wpbody-content #elementor-home-app main header {
				top: 0 !important;
			}
		';
	}

	/**
	 * Elementor's Upgrade page in the menu: the button its own CSS makes of it, which cannot reach the shell.
	 *
	 * @return string
	 */
	private static function third_party_elementor_shell(): string {
		return '
			li a[href*="page=elementor-one-upgrade"],
			li a[href*="page=go_elementor_pro"] {
				justify-content: center;
				margin-top: 3px;
				border-radius: 3px;
				background: #93003f;
				color: #fff;
				font-weight: 600;
				transition: background 0.3s;
			}
			li a[href*="page=elementor-one-upgrade"]:hover,
			li a[href*="page=elementor-one-upgrade"]:focus,
			li a[href*="page=go_elementor_pro"]:hover,
			li a[href*="page=go_elementor_pro"]:focus {
				background: #c60055;
				color: #fff;
			}
		';
	}

	/**
	 * Fluent Support: its navbar, tickets, reports, settings and setup bar, placed by wp-admin's 160px menu and 32px toolbar.
	 * 56px is its own navbar. Its links keep its own colours.
	 *
	 * @return string
	 */
	private static function third_party_fluent_support(): string {
		return '
			#wpbody-content #alpha_app .fs_main_navbar {
				top: var(--pxlbsadminify-theme-top);
				right: var(--pxlbsadminify-theme-right);
				left: var(--pxlbsadminify-theme-left);
				width: auto;
			}
			#wpbody-content {
				--pxlbsadminify-fs-height: calc(100vh - var(--pxlbsadminify-theme-top) - var(--pxlbsadminify-theme-bottom) - 56px);
			}
			@media screen and (min-width: 783px) {
				&.toplevel_page_fluent-support #wpcontent {
					padding-left: 20px !important;
				}
				#wpbody-content .fs_settings_view {
					right: var(--pxlbsadminify-theme-right);
					left: var(--pxlbsadminify-theme-left);
					width: auto;
					height: var(--pxlbsadminify-fs-height);
				}
				#wpbody-content .fs_settings_view .fs_inner_body {
					min-height: var(--pxlbsadminify-fs-height);
					max-height: var(--pxlbsadminify-fs-height);
				}
			}
			#wpbody-content .fs_reports_wrapper {
				top: var(--pxlbsadminify-theme-top);
				right: var(--pxlbsadminify-theme-right);
				bottom: var(--pxlbsadminify-theme-bottom);
				left: var(--pxlbsadminify-theme-left);
				padding-left: 0;
			}
			#wpbody-content #alpha_app .fs_combined_top_bar,
			#wpbody-content #alpha_app .fs_inside_activity_menu_tab_header {
				top: calc(var(--pxlbsadminify-theme-top) + 56px);
				right: var(--pxlbsadminify-theme-right);
				left: var(--pxlbsadminify-theme-left);
				width: auto;
				margin-left: 0;
			}
			@media screen and (max-width: 1024px) {
				#wpbody-content .fs_settings_view .fs_mobile_drawer,
				#wpbody-content .fs_reports_wrapper .fs_mobile_drawer {
					top: calc(var(--pxlbsadminify-theme-top) + 56px);
					height: var(--pxlbsadminify-fs-height);
				}
			}
			#wpbody-content .fs_setup .fs_sticky_footer {
				right: var(--pxlbsadminify-theme-right);
				bottom: var(--pxlbsadminify-theme-bottom);
				left: var(--pxlbsadminify-theme-left) !important;
			}
			#wpbody-content .fs_settings_view .fs_settings_wrapper {
				padding-left: 0;
			}
			@media screen and (min-width: 1025px) {
				#wpbody-content .fs_settings_view .fs_inner_sidebar,
				#wpbody-content .fs_tickets_view .fs_tk_inner_sidebar {
					height: var(--pxlbsadminify-fs-height);
					min-height: 0;
				}
				#wpbody-content .fs_tickets_view .fs_tk_inner_body {
					max-height: var(--pxlbsadminify-fs-height);
				}
			}
			#wpbody-content #alpha_app .fs_main_navbar a,
			#wpbody-content #alpha_app .fs_sidebar_items a,
			#wpbody-content #alpha_app .fs_inner_sidebar a,
			#wpbody-content #alpha_app .fs_breadcrumb_link,
			#wpbody-content #alpha_app .fs_customer_ticket_count,
			#wpbody-content #alpha_app .fs_client_email a,
			#wpbody-content #alpha_app .fs_client_meta_link {
				color: var(--fs-text-secondary, #525866);
			}
			#wpbody-content #alpha_app .fs_main_navbar .current a,
			#wpbody-content #alpha_app .fs_main_navbar .fs_active a,
			#wpbody-content #alpha_app .fs_main_navbar .active a,
			#wpbody-content #alpha_app .fs_main_navbar a:hover,
			#wpbody-content #alpha_app .fs_sidebar_items a.fs_sidebar_active,
			#wpbody-content #alpha_app .fs_sidebar_items a:hover,
			#wpbody-content #alpha_app .fs_inner_sidebar a:hover,
			#wpbody-content #alpha_app .fs_doc_link,
			#wpbody-content #alpha_app a.fs_ticket_title,
			#wpbody-content #alpha_app a.fs_customer_name_link,
			#wpbody-content #alpha_app .fs_table_wrapper .el-table a,
			#wpbody-content #alpha_app .fs_customer_ticket_title a {
				color: var(--fs-text-primary, #0E121B);
			}
			#wpbody-content #alpha_app .fs_main_navbar .fs_nav_item a.fs_item_upgrade_to_pro {
				color: var(--fs-text-white, #FFF);
			}
			#wpbody-content #alpha_app a.fs_stat_box_link,
			#wpbody-content #alpha_app a.fs_stat_card_link,
			#wpbody-content #alpha_app a.fs_personal_performance_link,
			#wpbody-content #alpha_app a.fs_product_item_link,
			#wpbody-content #alpha_app a.fs_agent_stat_link,
			#wpbody-content #alpha_app a.fs_prev_ticket_link {
				color: inherit;
			}
			#wpbody-content #alpha_app a.el-button {
				color: var(--el-button-text-color);
			}
			#wpbody-content #alpha_app .el-input__inner:focus {
				box-shadow: none !important;
			}
		';
	}

	/**
	 * Fluent Affiliate: its menu bar.
	 *
	 * @return string
	 */
	private static function third_party_fluent_affiliate(): string {
		return '
			#fluent-affiliate-app #fa_aff_menu {
				top: var(--pxlbsadminify-theme-top);
			}
		';
	}

	/**
	 * FluentCart: its menu bar, Reports, Settings and save bars, placed by wp-admin's 160px menu and 32px toolbar.
	 * 64px is its own menu bar. Its links keep its own colours.
	 *
	 * @return string
	 */
	private static function third_party_fluent_cart(): string {
		return '
			#wpbody-content #fct_admin_menu_holder .fct_admin_menu_wrap {
				top: var(--pxlbsadminify-theme-top);
				right: var(--pxlbsadminify-theme-right);
				left: var(--pxlbsadminify-theme-left);
				width: auto;
			}
			&.auto-fold #wpbody-content #fct_admin_menu_holder .fct_admin_menu_wrap.scroll-header {
				top: var(--pxlbsadminify-theme-top);
			}
			&.fct-bulk-page #wpcontent {
				top: 0;
				height: calc(100vh - var(--pxlbsadminify-theme-bottom));
			}
			#wpbody-content {
				--pxlbsadminify-fct-height: calc(100dvh - var(--pxlbsadminify-theme-top) - var(--pxlbsadminify-theme-bottom) - 64px);
			}
			@media screen and (min-width: 783px) {
				&.toplevel_page_fluent-cart #wpcontent {
					padding-left: 20px !important;
				}
			}
			@media screen and (min-width: 1025px) {
				#wpbody-content .fct-reports-view,
				#wpbody-content .fct-setting-container {
					right: var(--pxlbsadminify-theme-right);
					bottom: var(--pxlbsadminify-theme-bottom);
					left: var(--pxlbsadminify-theme-left);
					width: auto;
					height: var(--pxlbsadminify-fct-height);
				}
			}
			#wpbody-content .fct-settings-nav-container {
				height: var(--pxlbsadminify-fct-height);
			}
			#wpbody-content .fct-settings-nav-content-inner,
			#wpbody-content .fct-report-body {
				min-height: var(--pxlbsadminify-fct-height);
				max-height: var(--pxlbsadminify-fct-height);
			}
			#wpbody-content .fct-save-bar,
			#wpbody-content .fct-adv-variant-sticky-bar {
				right: var(--pxlbsadminify-theme-right);
				left: var(--pxlbsadminify-theme-left);
				width: auto !important;
			}
			#wpbody-content .fct-adv-variant-sticky-bar {
				bottom: var(--pxlbsadminify-theme-bottom);
			}
			#wpbody-content .fct-save-bar.is-active {
				transform: translateY(var(--pxlbsadminify-theme-top));
			}
			#wpbody-content #fct_admin_menu_holder a,
			#wpbody-content #fct_admin_app_wrapper .fct-text-link,
			#wpbody-content #fct_admin_app_wrapper a.link,
			#wpbody-content #fct_admin_app_wrapper .fct-integration-table-footer a,
			#wpbody-content #fct_admin_app_wrapper .fct-settings-nav-item-active .fct-settings-nav-link {
				color: var(--fct-text);
			}
			#wpbody-content #fct_admin_app_wrapper .fct-settings-nav-link,
			#wpbody-content #fct_admin_app_wrapper .fct-settings-nav-child-wrap .fct-settings-nav-link {
				color: var(--fct-text-muted);
			}
			#wpbody-content #fct_admin_app_wrapper .fct-settings-nav-item .fct-settings-nav-link:hover {
				color: var(--fct-text);
			}
			#wpbody-content #fct_admin_app_wrapper a.text-inherit,
			#wpbody-content #fct_admin_app_wrapper a.icon-button {
				color: inherit;
			}
			#wpbody-content #fct_admin_app_wrapper a.el-button {
				color: var(--el-button-text-color);
			}
			#wpbody-content #fct_admin_app_wrapper .el-input__inner:focus {
				box-shadow: none !important;
			}
		';
	}

	/**
	 * FluentCRM: its top bar, and the settings and reports sidebars, placed by wp-admin's 160px menu and 32px toolbar.
	 * The bar reaches back over #wpcontent's 20px, which a gapped layout drops. Links and buttons keep its own colours.
	 * Its settings page is pinned and see-through: the footer behind it would show.
	 *
	 * @return string
	 */
	private static function third_party_fluent_crm(): string {
		return '
			@media screen and (min-width: 783px) {
				&.toplevel_page_fluentcrm-admin #wpcontent {
					padding-left: 20px !important;
				}
				.fcrm_topbar:not(.fcrm_has_fixed_composer) {
					top: var(--pxlbsadminify-theme-top);
				}
				&.toplevel_page_fluentcrm-admin:has(.fluentcrm-app.is-settings-page) #wpbody-content .fcrm_topbar {
					right: var(--pxlbsadminify-theme-right);
					left: var(--pxlbsadminify-theme-left);
				}
				&.toplevel_page_fluentcrm-admin:has(.fluentcrm-app.is-settings-page) #wpfooter {
					visibility: hidden;
				}
				.fcrm-route-loading-bar {
					top: var(--pxlbsadminify-theme-top);
					left: var(--pxlbsadminify-theme-left);
				}
				.fluentcrm-app.is-settings-page .fluentcrm-body {
					--pxlbsadminify-fcrm-height: calc(100vh - var(--pxlbsadminify-theme-top) - var(--pxlbsadminify-theme-bottom) - 56px);
					right: var(--pxlbsadminify-theme-right);
					bottom: var(--pxlbsadminify-theme-bottom);
					left: var(--pxlbsadminify-theme-left);
					width: auto;
					height: var(--pxlbsadminify-fcrm-height);
				}
				.fluentcrm-app.is-settings-page .fluentcrm-body .fcrm_settings_content .fcrm_settings {
					min-height: var(--pxlbsadminify-fcrm-height);
					max-height: var(--pxlbsadminify-fcrm-height);
				}
			}
			@media screen and (min-width: 1025px) {
				.fluentcrm-app.is-settings-page .fcrm_settings_inner {
					padding-left: 272px;
				}
				.fluentcrm-app.is-settings-page .fcrm_settings_inner.is-collapsed {
					padding-left: 78px;
				}
				.fluentcrm-app .fcrm_settings_sidebar {
					left: 0;
					height: var(--pxlbsadminify-fcrm-height);
				}
			}
			@media screen and (min-width: 783px) and (max-width: 1024px) {
				.fluentcrm-app.is-settings-page .fcrm_settings_inner,
				.fluentcrm-app.is-settings-page .fcrm_settings_inner.is-collapsed {
					padding-left: 0;
				}
				.fluentcrm-app .fcrm_settings_sidebar.is-open {
					left: var(--pxlbsadminify-theme-left);
				}
				.fcrm_reports_home .fcrm_reports_sidebar.is-open {
					transform: translate(var(--pxlbsadminify-theme-left));
				}
			}
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_menu_primary,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_submenu_items a,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_icon_btn {
				color: var(--fc-secondary-text);
			}
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_active .fcrm_menu_primary,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_active .fcrm_icon_btn,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_menu_primary:hover,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_submenu_items a:hover,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fcrm_topbar .fcrm_icon_btn:hover,
			&.toplevel_page_fluentcrm-admin #wpbody-content .fluentcrm_app_wrapper a.fcrm_top_nav_link {
				color: var(--fc-primary-text);
			}
			&.toplevel_page_fluentcrm-admin #wpbody-content .fluentcrm_app_wrapper a.el-button {
				color: var(--el-button-text-color);
			}
			&.toplevel_page_fluentcrm-admin #wpbody-content .fluentcrm_app_wrapper a.el-button:hover {
				color: var(--el-button-hover-text-color);
			}
			&.toplevel_page_fluentcrm-admin #wpbody-content .fluentcrm_app_wrapper .el-input__inner:focus {
				box-shadow: none !important;
			}
		';
	}

	/**
	 * FluentAuth: its bars, settings and onboarding, pinned below wp-admin's 32px toolbar.
	 * 56px is its own bar. Its links keep its own colours.
	 *
	 * @return string
	 */
	private static function third_party_fluent_auth(): string {
		return '
			#fluent_auth_app .fframe_app {
				--fls-chrome-bottom: calc(var(--pxlbsadminify-theme-top) + var(--fls-chrome));
			}
			#fluent_auth_app .fls_app_bar,
			#fluent_auth_app .fls_onb_bar {
				top: var(--pxlbsadminify-theme-top);
			}
			#fluent_auth_app .fls_sub_bar,
			#fluent_auth_app .fls_settings {
				top: calc(var(--pxlbsadminify-theme-top) + 56px);
			}
			#fluent_auth_app .fls_onb {
				min-height: calc(100vh - var(--pxlbsadminify-theme-top));
			}
			#fluent_auth_app .fls_onb_stage {
				top: calc(var(--pxlbsadminify-theme-top) + 92px);
			}
			@media screen and (min-width: 783px) {
				&.toplevel_page_fluent-auth #wpcontent {
					padding-left: 20px !important;
				}
			}
			@media screen and (min-width: 961px) {
				#fluent_auth_app .fls_app_bar,
				#fluent_auth_app .fls_sub_bar,
				#fluent_auth_app .fls_settings {
					right: var(--pxlbsadminify-theme-right);
					left: var(--pxlbsadminify-theme-left);
				}
				#fluent_auth_app .fls_settings {
					bottom: var(--pxlbsadminify-theme-bottom);
				}
			}
			#wpbody-content #fluent_auth_app a:not([class*="el-"]) {
				color: var(--fls-link);
			}
			#wpbody-content #fluent_auth_app a:not([class*="el-"]):hover {
				color: var(--fls-heading);
			}
			#wpbody-content #fluent_auth_app a.el-button {
				color: var(--el-button-text-color);
			}
			#wpbody-content #fluent_auth_app a.el-button:hover {
				color: var(--el-button-hover-text-color);
			}
			&.fluent_theme_dark #fluent_auth_app p {
				color: var(--fls-text-mid);
			}
			&.fluent_theme_dark #fluent_auth_app select {
				color: var(--fls-text);
				background-color: var(--fls-surface-sunk);
			}
			#wpbody-content #fluent_auth_app .el-input__inner:focus {
				box-shadow: none !important;
			}
		';
	}

	/**
	 * WP-Optimize: its header, and the error notice pinned 100px under the toolbar. Its menu keeps its own colours.
	 *
	 * @return string
	 */
	private static function third_party_wp_optimize(): string {
		return '
			@media screen and (min-width: 783px) {
				.wpo-main-header {
					top: var(--pxlbsadminify-theme-top);
					right: var(--pxlbsadminify-theme-right);
					left: var(--pxlbsadminify-theme-left);
				}
				&.is-scrolled #wpbody-content .wpo-main-error-notice {
					top: calc(var(--pxlbsadminify-theme-top) + 100px);
					right: var(--pxlbsadminify-theme-right);
					left: var(--pxlbsadminify-theme-left);
				}
			}
			#wpbody-content #wp-optimize-wrap .wpo-pages-menu > a {
				color: #555d66;
			}
			#wpbody-content #wp-optimize-wrap .wpo-pages-menu > a:hover {
				color: #191e23;
			}
		';
	}

	/**
	 * All in One SEO: its header and notifications, pinned below the toolbar, and the page padding it drops.
	 * Its text on coloured backgrounds, and its quiet links, keep their own colours.
	 *
	 * @return string
	 */
	private static function third_party_aioseo(): string {
		return '
			&[class*="page_aioseo"] #wpcontent {
				padding-top: var(--pxlbsadminify-theme-top);
			}
			#wpbody-content #aioseo-app .aioseo-notifications .notification-menu {
				top: var(--pxlbsadminify-theme-top);
			}
			@media screen and (min-width: 601px) {
				#wpbody-content #aioseo-app .aioseo-header,
				#wpbody-content #aioseo-app .aioseo-notifications .overlay {
					top: var(--pxlbsadminify-theme-top);
				}
			}
			@media screen and (min-width: 783px) {
				#wpbody-content #aioseo-app .aioseo-header,
				#wpbody-content #aioseo-app .aioseo-notifications .overlay {
					right: var(--pxlbsadminify-theme-right);
					left: var(--pxlbsadminify-theme-left);
				}
			}
			#wpbody-content #aioseo-app a.text-white,
			#wpbody-content #aioseo-app .aioseo-api-bar a,
			#wpbody-content #aioseo-app .dismissed-notifications a,
			#wpbody-content #aioseo-app .aioseo-setup-wizard-container p,
			#wpbody-content #aioseo-app a.aioseo-button.blue,
			#wpbody-content #aioseo-app a.aioseo-button.green,
			#wpbody-content #aioseo-app a.aioseo-button.red,
			#wpbody-content #aioseo-app a.aioseo-button.black {
				color: #fff;
			}
			#wpbody-content #aioseo-app .aioseo-radio-toggle:not(.circle) input:checked + label {
				color: #fff !important;
			}
			#wpbody-content #aioseo-app a.aioseo-button.gray {
				color: #141b38;
			}
			#wpbody-content #aioseo-app a.aioseo-button.disabled,
			#wpbody-content #aioseo-app a.dismiss,
			#wpbody-content #aioseo-app a.learn-more,
			#wpbody-content #aioseo-app .show-more a {
				color: #8c8f9a;
			}
		';
	}

	/**
	 * Gravity Forms: its form editor, pinned for a 160px menu and a 32px toolbar; 64px is its own toolbar.
	 * Its toolbar, tabs and settings menu keep their own colours.
	 *
	 * @return string
	 */
	private static function third_party_gravity_forms(): string {
		return '
			.gform-admin {
				--gform-admin-wp-admin-bar-offset: var(--pxlbsadminify-theme-top);
			}
			#wpbody-content [data-js="form-editor-wrapper"] {
				--pxlbsadminify-gf-sidebar: 370px;
				top: var(--pxlbsadminify-theme-top);
				right: var(--pxlbsadminify-theme-right);
				bottom: var(--pxlbsadminify-theme-bottom);
				left: var(--pxlbsadminify-theme-left);
				width: auto;
				height: auto;
			}
			#wpbody-content [data-js="form-editor-wrapper"] .gform-form-toolbar {
				right: var(--pxlbsadminify-theme-right);
				left: var(--pxlbsadminify-theme-left);
				width: auto;
			}
			#wpbody-content [data-js="form-editor-wrapper"] .form_editor_fields_container {
				box-sizing: border-box;
				min-height: calc(100% - 64px);
				max-height: calc(100% - 64px);
				max-width: calc(100% - var(--pxlbsadminify-gf-sidebar));
			}
			#wpbody-content [data-js="form-editor-wrapper"] .form_editor_fields_container.droppable {
				max-width: 100%;
				padding-right: calc(var(--pxlbsadminify-gf-sidebar) + 32px);
			}
			#wpbody-content [data-js="form-editor-wrapper"] .editor-sidebar {
				top: calc(var(--pxlbsadminify-theme-top) + 64px);
				bottom: var(--pxlbsadminify-theme-bottom);
				height: auto;
				background-color: #fff;
			}
			#wpbody-content [data-js="form-editor-wrapper"] .sidebar__panel.ui-tabs-panel {
				height: calc(100vh - var(--pxlbsadminify-theme-top) - var(--pxlbsadminify-theme-bottom) - 188px);
			}
			#wpbody-content [data-js="form-editor-wrapper"] .conditional_logic_flyout {
				height: calc(100vh - var(--pxlbsadminify-theme-top) - var(--pxlbsadminify-theme-bottom) - 60px);
			}
			@media screen and (max-width: 960px) {
				#wpbody-content [data-js="form-editor-wrapper"] {
					--pxlbsadminify-gf-sidebar: 270px;
				}
			}
			@media screen and (min-width: 783px) {
				#wpbody-content [data-js="form-editor-wrapper"] .editor-sidebar {
					right: var(--pxlbsadminify-theme-right);
				}
				.gf_editor_status {
					left: calc(var(--pxlbsadminify-theme-left) + 16px);
				}
			}
			@media screen and (min-width: 783px) and (max-width: 1279px) {
				#wpbody-content [data-js="form-editor-wrapper"] .conditional_logic_flyout {
					width: calc(100vw - var(--pxlbsadminify-theme-left) - var(--pxlbsadminify-theme-right) - var(--pxlbsadminify-gf-sidebar));
				}
			}
			#wpcontent #wpbody-content .gform-form-toolbar__menu > li > a,
			#wpcontent #wpbody-content .gform-settings__navigation a {
				color: #5b5e80;
			}
			#wpcontent #wpbody-content .gform-form-toolbar__menu > li > a:hover,
			#wpcontent #wpbody-content .gform-form-toolbar__menu > li > a.gf_toolbar_active,
			#wpcontent #wpbody-content .gform-form-toolbar__submenu a,
			#wpcontent #wpbody-content .gform-settings__navigation a:hover,
			#wpcontent #wpbody-content .gform-settings__navigation a.active,
			#wpcontent #wpbody-content .sidebar__nav a,
			#wpcontent #wpbody-content a.gform-button--white {
				color: #242748;
			}
		';
	}

	/**
	 * WooCommerce before 11.2: its header bar, pinned under the toolbar. Later ones sit in the page.
	 *
	 * @return string
	 */
	private static function third_party_woocommerce(): string {
		if ( ! defined( 'WC_VERSION' ) || version_compare( WC_VERSION, '11.2', '>=' ) ) {
			return '';
		}

		return '
			.woocommerce-layout__header {
				top: var(--pxlbsadminify-theme-top) !important;
				right: var(--pxlbsadminify-theme-right) !important;
				left: var(--pxlbsadminify-theme-left) !important;
				width: auto !important;
				margin-left: 0 !important;
			}
		';
	}

	/**
	 * SureCart: its sticky page header.
	 *
	 * @return string
	 */
	private static function third_party_surecart(): string {
		return '
			.css-wa3qun,
			.backdrop-blur-sm {
				top: var(--pxlbsadminify-theme-top) !important;
			}
		';
	}

	/**
	 * SureMembers: the same header as SureCart's.
	 *
	 * @return string
	 */
	private static function third_party_suremembers(): string {
		return self::third_party_surecart();
	}

	/**
	 * WPCode: the code type picker and its backdrop, laid over the page.
	 *
	 * @return string
	 */
	private static function third_party_wpcode(): string {
		return '
			.wpcode-code-type-picker,
			.wpcode-code-type-picker-backdrop {
				left: var(--pxlbsadminify-theme-left);
			}
		';
	}

	/**
	 * Meta Box: the Online Generator's panel.
	 *
	 * @return string
	 */
	private static function third_party_meta_box(): string {
		return '
			.og.mb {
				left: var(--pxlbsadminify-theme-left);
			}
		';
	}

	/**
	 * MotoPress Hotel Booking: its calendar is a list table with cells of its
	 * own, and its tables colour the first cell's edge themselves.
	 *
	 * @return string
	 */
	private static function third_party_motopress_booking(): string {
		return '
			&.bookings_page_mphb_calendar .widefat thead th,
			&.bookings_page_mphb_calendar .widefat tfoot th,
			&.bookings_page_mphb_calendar .widefat tbody td {
				padding: 0 !important;
			}
			.widefat tbody tr td:first-child {
				border-left-color: inherit !important;
			}
		';
	}

	/**
	 * Advanced Database Cleaner: tighter table cells, and its small button.
	 *
	 * @return string
	 */
	private static function third_party_db_cleaner(): string {
		return '
			&.toplevel_page_advanced_db_cleaner #wpbody-content .wp-list-table.widefat td {
				padding: 10px 10px;
			}
			&.toplevel_page_advanced_db_cleaner #wpbody-content input#aDBc_keep_button_revision {
				padding: 0 3px !important;
				line-height: inherit !important;
			}
		';
	}

	/**
	 * One Click Demo Import: its hero button.
	 *
	 * @return string
	 */
	private static function third_party_demo_import(): string {
		return '
			&.appearance_page_one-click-demo-import .button-hero {
				min-height: auto !important;
			}
		';
	}

	/**
	 * UpdraftPlus: its fields keep their own border. (Dark mode's fixes for it
	 * are LightDarkMode's Concerns\ThirdPartyCompat.)
	 *
	 * @return string
	 */
	private static function third_party_updraftplus(): string {
		return '
			&.settings_page_updraftplus input {
				border-radius: 4px !important;
				border: 1px solid #ccc !important;
			}
		';
	}

	/**
	 * WPBakery Page Builder: its dropdown's text stays white.
	 *
	 * @return string
	 */
	private static function third_party_wpbakery(): string {
		return '
			.vc_dropdown-list-item p {
				color: #fff;
			}
		';
	}

	/**
	 * Classic Editor: the Text tab's toolbar.
	 *
	 * @return string
	 */
	private static function third_party_classic_editor(): string {
		return '
			#ed_toolbar {
				width: 100% !important;
			}
			#ed_toolbar #qt_content_dfw {
				line-height: inherit;
				padding: 0;
			}
		';
	}

	/**
	 * Advanced Editor Tools (TinyMCE Advanced): its menu bar and toolbars.
	 *
	 * @return string
	 */
	private static function third_party_tinymce_advanced(): string {
		return '
			.wp-editor-container .mce-container-body .mce-menubar.mce-toolbar {
				position: initial !important;
			}
			.wp-editor-container .mce-container-body .mce-toolbar-grp .mce-container-body {
				position: relative !important;
			}
			.wp-editor-container .mce-container-body .mce-toolbar-grp .mce-toolbar.mce-first {
				padding-right: 0 !important;
			}
		' . self::third_party_classic_editor();
	}

	/**
	 * TinyMCE Templates: the preview's height.
	 *
	 * @return string
	 */
	private static function third_party_tinymce_templates(): string {
		return '
			#tinymce-templates-wrap #tinymce-templates-preview {
				height: 500px !important;
			}
		';
	}
}
