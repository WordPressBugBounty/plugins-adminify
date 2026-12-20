<?php
/**
 * Dark-mode fixes for other plugins' admin screens.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services\ColorMode;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * CSS for colours the dark-mode engine gets wrong on other plugins' screens and the block editor.
 * Every rule is scoped to body.pxlbsadminify-dark-mode, so it never reaches a light page.
 */
trait ThirdPartyCompat {

	/**
	 * Section (a third_party_<name>() method below) => the plugin it is for;
	 * '' = always.
	 *
	 * @var array<string, string>
	 */
	private static $third_party_plugins = array(
		'general'       => '',
		'betterlinks'   => 'betterlinks/betterlinks.php',
		'forminator'    => 'forminator/forminator.php',
		'loginpress'    => 'loginpress/loginpress.php',
		'notificationx' => 'notificationx/notificationx.php',
		'wpdatatables'  => 'wpdatatables/wpdatatables.php',
		'updraftplus'   => 'updraftplus/updraftplus.php',
	);

	/**
	 * From Concerns\ResolvesMode — declared so editors can resolve it here.
	 *
	 * @return string
	 */
	abstract protected function known_mode(): string;

	/**
	 * Print the fixes that apply, after other plugins' own styles (priority 100).
	 *
	 * @return void
	 */
	public function enqueue_third_party_fixes() {
		if ( ColorMode::LIGHT === $this->known_mode() ) {
			return;
		}

		$css = self::third_party_css();
		if ( '' === $css ) {
			return;
		}

		wp_register_style( 'pxlbsadminify-light-dark-third-party', false, array(), PXLBSADMINIFY_VER );
		wp_enqueue_style( 'pxlbsadminify-light-dark-third-party' );
		wp_add_inline_style( 'pxlbsadminify-light-dark-third-party', $css );
	}

	/**
	 * Fixes for the block editor's chrome only; the canvas previews the front end, so it stays light.
	 *
	 * @return void
	 */
	public function enqueue_block_editor_fixes() {
		if ( ColorMode::LIGHT === $this->known_mode() ) {
			return;
		}

		wp_register_style( 'pxlbsadminify-light-dark-block-editor', false, array(), PXLBSADMINIFY_VER );
		wp_enqueue_style( 'pxlbsadminify-light-dark-block-editor' );
		wp_add_inline_style( 'pxlbsadminify-light-dark-block-editor', trim( self::scope_to_dark( self::block_editor_css() ) ) );
	}

	/**
	 * The CSS that applies here: the general block and the active plugins',
	 * scoped to dark mode and trimmed of whitespace.
	 *
	 * @return string
	 */
	private static function third_party_css(): string {
		$css = '';

		foreach ( self::$third_party_plugins as $section => $plugin ) {
			if ( '' === $plugin || Utils::is_plugin_active( $plugin ) ) {
				$css .= self::{'third_party_' . $section}();
			}
		}

		return trim( self::scope_to_dark( $css ) );
	}

	/**
	 * Prefix each rule's selectors with body.pxlbsadminify-dark-mode.
	 * `&x` joins it directly (a class on <body>); anything else becomes a descendant.
	 *
	 * @param string $css Rules: `selectors { declarations }`, no @-rules.
	 * @return string
	 */
	private static function scope_to_dark( string $css ): string {
		$scope = 'body.pxlbsadminify-dark-mode';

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
	 * Block editor parts the engine leaves white or too dark get explicit colours.
	 * `color: black` elsewhere is recoloured by the engine and comes out light.
	 *
	 * @return string
	 */
	private static function block_editor_css(): string {
		return '
			.editor-document-bar__title .editor-document-bar__post-title {
				color: black;
			}
			.interface-complementary-area {
				border-left: 1px solid #dedee7!important;
			}
			.block-editor-inserter__main-area .block-editor-tabbed-sidebar .block-editor-tabbed-sidebar__tablist button,
			.block-editor-tabbed-sidebar .block-editor-tabbed-sidebar__tab {
				color: black;
			}
			.block-editor-inserter__main-area .block-editor-inserter__category-tablist button {
				color: black;
			}
			.interface-interface-skeleton__body .interface-interface-skeleton__secondary-sidebar {
				border-right: 1px solid #e0e0e0;
			}
			.block-editor__container .edit-post-header {
				border-bottom: 1px solid #e0e0e0;
			}
			.components-modal__content .components-text,
			.components-panel .components-text,
			.components-popover__content .components-text,
			.preferences__tabs button[aria-selected=false] > span {
				color: black!important;
			}
			.block-editor-block-inspector .components-tools-panel {
				border-top-color: #e0e0e0;
			}
			.admin-ui-navigable-region .components-panel__header > div > button {
				color: black;
			}
			.editor-sidebar__panel .editor-post-card-panel__header svg,
			.commands-command-menu__container .commands-command-menu__header svg {
				fill: black;
			}
			.components-toggle-group-control {
				background: #1e1e1e!important;
				border-color: #4a4a4a!important;
			}
			.block-editor-block-inspector textarea,
			.block-editor-block-inspector .components-textarea-control__input,
			.block-editor-block-inspector input[type="number"],
			.block-editor-block-inspector input[type="text"],
			.block-editor-block-inspector .components-input-control__input,
			.block-editor-block-inspector .components-unit-control input {
				background: #1e1e1e!important;
				color: #f0f0f1!important;
				border-color: #4a4a4a!important;
			}
			div[data-dialog][data-open="true"][role="menu"],
			.block-editor-block-inspector .components-unit-control__unit-select,
			.block-editor-block-inspector .components-unit-control select,
			.block-editor-block-inspector .components-input-control__suffix,
			.block-editor-block-inspector .components-input-control__suffix * {
				background: #1e1e1e!important;
				color: #f0f0f1!important;
				border-color: #4a4a4a!important;
			}
			.components-dropdown-menu__menu .components-menu-item__item,
			.components-menu-group .components-menu-item__item,
			[role="menu"] .components-menu-item__item,
			[role="menu"] [role="menuitem"],
			[role="menu"] [role="menuitemcheckbox"],
			[role="menu"] [role="menuitemradio"],
			[role="menu"] [role="menuitem"] *,
			[role="menu"] [role="menuitemcheckbox"] *,
			[role="menu"] [role="menuitemradio"] * {
				color: #f0f0f1!important;
			}
			.block-editor-block-inspector .block-editor-block-card__description,
			.block-editor-block-card__description {
				color: #c0c0c5!important;
			}
			.block-editor-block-inspector [role="tab"] svg,
			.block-editor-block-inspector-tabs__tablist svg {
				fill: #e0e0e0!important;
			}
		';
	}

	/**
	 * General — any admin screen: React modals, select2, Folders, Yoast, AIOSEO, Jetpack, Squirrly
	 * and others.
	 *
	 * @return string
	 */
	private static function third_party_general(): string {
		return '
			.ReactModal__Content,
			.select2-selection,
			.select2-results__options,
			&.toplevel_page_aio-contact-lite,
			.aio-contact-menu,
			.bsr-action-form input.regular-text,
			.select2-dropdown,
			.form-cancel-btn,
			.folders-tabs,
			.folder-tab-menu,
			.folder-tab-menu a,
			.custom-checkbox span,
			.preview-inner-box,
			.preview-inner-box .form-options,
			.media-buttons,
			.popup-form-content,
			.select2-results__option,
			div.tagsinput,
			.settings-tabs-list .nav-tab,
			input[type=number],
			.bulk-action-select .bulk-action-select__control,
			.bulk-action-select__menu,
			.wprf-section-fields,
			.wprf-section-title,
			.wprf-input-radio-option:not(.wprf-option-selected) .wprf-input-label,
			.wprf-control-field .components-button,
			.wprf-select__menu,
			.wprf-select__control,
			.wprf-tab-content,
			&.squirrly-seo-settings #wpcontent .bg-light,
			.bootstrap-select,
			.bg-white,
			.wdt-addons-intro {
				background: white !important;
			}

			.el-checkbox.is-checked ~ div,
			.fluentcrm_header {
				background: none!important;
			}

			.folder-user-settings .pro-feature-popup {
				background: rgb(0, 0, 0, 0.4);
			}

			.big-pluspro-btn,
			.dokan-btn,
			.close_dp_help,
			.dup-btn,
			.folder-tab-menu a,
			.pro-feature-popup .pro-feature-content > a,
			.user-upgrade-inline-btn,
			.pro-feature-popup .pro-feature-content .pro-user-title,
			.pro-feature-popup .pro-feature-content .pro-user-desc,
			.folder-access,
			.add-new-folder,
			.media-select option,
			.popup-form-content,
			.nf-button:hover,
			.wp-react-form h1,
			.wp-react-form h2,
			.wp-react-form h3,
			.wp-react-form h4,
			.wprf-input-label,
			.wprf-tab-nav-item:not(:hover),
			.swift-btn,
			.wpcode-button,
			.wdt-constructor-type-selecter-block .card-body h4,
			.wdt-constructor-type-selecter-block .card-body h4 span,
			.yoast-button-upsell,
			.aioseo-button:hover,
			.el-button {
				color: white !important;
			}

			.folders-tabs .dashicons-editor-help,
			.folder-tab-menu a.active,
			.folder-list li a span,
			.select2-selection__rendered,
			.fp-item-name,
			.select2-results__option,
			.form-sample,
			input[type=number],
			.wprf-select__single-value,
			.wprf-code-viewer textarea,
			.wdt-constructor-type-selecter-block .card-body span,
			.mce-menu-item > span {
				color: gray !important;
			}

			.select2-selection,
			.bsr-action-form input.regular-text,
			#bsr-table-select,
			.custom-checkbox input+span,
			.preview-inner-box,
			div.tagsinput,
			input[type=number],
			.bulk-action-select .bulk-action-select__control,
			.wprf-tab-nav-item,
			.wprf-control-field .components-button,
			.wprf-select__control,
			.wprf-control-field input[type="checkbox"],
			.bootstrap-select {
				border-color: #D0D5DD !important;
			}

			.dokan-admin-header-logo img,
			.dup-header img {
				filter: grayscale(1) brightness(5);
			}

			.jetpack-logo,
			.it-ui-list div[direction="horizontal"] > svg {
				fill: black !important;
			}

			.jp-form-block-fade {
				opacity: 0.5;
			}
		';
	}

	/**
	 * BetterLinks.
	 *
	 * @return string
	 */
	private static function third_party_betterlinks(): string {
		return '
			#betterlinksbody .kpyoXL,
			.btl-react-select__menu,
			#betterlinksbody .jlDjrx {
				background: white !important;
			}

			#betterlinksbody .kpyoXL {
				color: white !important;
			}
		';
	}

	/**
	 * Forminator (the "sui" UI kit).
	 *
	 * @return string
	 */
	private static function third_party_forminator(): string {
		return '
			.sui-box,
			.sui-icon-plugin-2,
			.sui-vertical-tab a.current,
			.sui-wrap .fui-multi-answers,
			.sui-wrap .fui-multi-answers .fui-answers>li,
			.sui-dropdown.open ul,
			.sui-notice-content,
			.sui-wrap .sui-box-selectors,
			.sui-select-dropdown,
			.sui-accordion-item,
			.sui-tabs-menu,
			.forminator-addon-card--footer,
			.sui-vertical-tab.current,
			.sui-form-control,
			select#forminator-field-user_role,
			.forminator-save-field-settings {
				background: white !important;
			}

			.sui-upgrade-page,
			.sui-upgrade-page-header,
			.sui-upgrade-page-cta {
				background: none!important;
			}

			.sui-header-title,
			.sui-summary-large,
			.sui-list-label,
			.sui-box-title,
			.sui-wrap h1,
			.sui-wrap h2,
			.sui-wrap h3,
			.sui-button,
			.sui-vertical-tab a.current,
			.sui-table thead>tr>th,
			.sui-trim-text,
			.sui-message-content h2,
			.sui-tab-item.active,
			.sui-vertical-tab.current a,
			select#forminator-field-user_role {
				color: white !important;
			}

			.sui-upsell-list li,
			.sui-table-item-title,
			.sui-vertical-tab a,
			.sui-form-control,
			.sui-settings-label {
				color: gray !important;
			}

			.sui-list li,
			.sui-box-header,
			#sui-cross-sell-footer>div,
			.sui-box-settings-row,
			.sui-dropdown.open ul,
			.sui-box-footer,
			.sui-status-changes,
			.sui-table thead>tr>th,
			.sui-select-dropdown,
			.sui-tab-content,
			.forminator-addon-card--footer,
			.sui-table.fui-table--apps,
			.sui-table tbody>tr>td,
			.sui-tabs-overflow,
			.sui-form-control,
			.sui-button,
			select#forminator-field-user_role {
				border-color: #D0D5DD !important;
			}

			.sui-dropdown.open ul::after,
			.sui-dropdown.open ul::before {
				border-color: #D0D5DD rgba(0, 0, 0, 0)!important;
			}

			.sui-box,
			.sui-accordion-item,
			.sui-tabs-menu {
				box-shadow: none!important;
			}

			.sui-chartjs-message--empty {
				background-blend-mode: exclusion;
			}

			.sui-tag,
			.sui-tabs-menu .sui-tab-item {
				background: #6f6f6f!important;
				color: #fff!important;
			}

			.sui-tab-item.active {
				background: black!important;
			}
		';
	}

	/**
	 * LoginPress.
	 *
	 * @return string
	 */
	private static function third_party_loginpress(): string {
		return '
			.loginpress-help-page pre textarea,
			.loginpress-import-export-page .upload-file,
			.loginpress-extension {
				background: white !important;
			}

			&.toplevel_page_loginpress-settings #wpcontent,
			&.loginpress_page_loginpress-help #wpcontent,
			&.loginpress_page_loginpress-import-export #wpcontent,
			.loginpress-header-wrapper,
			.loginpress-settings {
				background: none!important;
			}

			.loginpress-help-page h2,
			.loginpress-import-export-page h2,
			.loginpress-addons-wrap h2,
			.loginpress-extension h3 span,
			.loginpress-settings h3 {
				color: white !important;
			}

			.loginpress-help-page pre textarea,
			.loginpress-import-export-page > div,
			.loginpress-settings .form-table tr th,
			.loginpress-settings .form-table tr td fieldset label {
				color: gray !important;
			}

			.loginpress-help-page pre textarea,
			.loginpress-import-export-page .upload-file,
			.loginpress-extension h3,
			.loginpress-extension {
				border-color: #D0D5DD !important;
			}

			.loginpress-header-logo img {
				filter: grayscale(1) brightness(5);
			}
		';
	}

	/**
	 * NotificationX.
	 *
	 * @return string
	 */
	private static function third_party_notificationx(): string {
		return '
			.nx-analytics-counter,
			#notificationx .notificationx-items .nx-admin-menu>ul li:not(.nx-active) a,
			.nx-admin-sidebar .sidebar-widget,
			.nx-settings-right,
			.nx-admin-block,
			.nx-sidebar,
			.nx-quick-builder-wrapper {
				background: white !important;
			}

			.nx-button:not(:hover) {
				background: none!important;
			}

			.nx-counter-number,
			.nx-admin-title {
				color: white !important;
			}

			#notificationx .notificationx-items .nx-admin-menu>ul li:not(.nx-active) a,
			#nx-title,
			#notification-template,
			.nx-admin-sidebar-cta a:not(:hover) {
				color: gray !important;
			}

			#notificationx .notificationx-items .nx-admin-menu>ul li:not(.nx-active) a,
			#nx-title,
			.nx-widget-title,
			#notification-template {
				border-color: #D0D5DD !important;
			}

			.nx-admin-sidebar-logo img {
				filter: grayscale(1) brightness(5);
			}

			.nx-admin-header svg g {
				fill: #fff!important;
			}
		';
	}

	/**
	 * wpDataTables.
	 *
	 * @return string
	 */
	private static function third_party_wpdatatables(): string {
		return '
			&.wpdt-c.toplevel_page_wpdatatables-dashboard,
			&.wpdt-c .wdt-datatables-admin-wrap .plugin-dashboard,
			&.wpdt-c.wpdatatables_page_wpdatatables-administration,
			.card-header.wdt-admin-card-header.ch-alt,
			#wdt-datatables-browse-table,
			.manage-column,
			&.wpdt-c.wpdatatables_page_wpdatatables-constructor,
			.wdt-constructor-type-selecter-block .card-header,
			&.wpdt-c,
			.chart-wizard-breadcrumb,
			&.wpdt-c .chart-name,
			&.wpdt-c .render-engine {
				background: white !important;
			}
		';
	}

	/**
	 * UpdraftPlus.
	 *
	 * @return string
	 */
	private static function third_party_updraftplus(): string {
		return '
			.updraft_feat_table,
			.updraft_feat_table td,
			.updraft_next_scheduled_backups_wrapper > div,
			.updraft_migrate_widget_module_content {
				background: inherit;
			}

			.updraft_premium_cta,
			.updraft_premium_cta__bottom,
			.udp-box,
			.updraftcentral_cloud_connect,
			.updraft_advert_bottom,
			#remote-storage-container label {
				background: #020407;
			}

			.expertmode .advanced_settings_container .advanced_settings_menu .advanced_tools_button {
				color: inherit;
			}
		';
	}
}
