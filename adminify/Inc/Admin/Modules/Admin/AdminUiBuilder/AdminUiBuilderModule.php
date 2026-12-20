<?php
/**
 * Admin UI Builder module; its metadata lives in module.json.
 * ModuleRegistry reads the manifest without loading this file, so an off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\BrandTokens;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\DefaultUi;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\MenuStyles;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\Presets;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\Shell;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\ThirdPartyCompat;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns\UiBuilderPage;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest\ThemesController;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest\PreviewController;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest\WidgetsController;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeIndex;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\UiBuilder;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn\Health;
use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Shared\Pro;

/**
 * Admin UI Builder: Adminify's own sidebar and topbar (React, in a Shadow DOM), or wp-admin's restyled.
 * The shell reads WordPress's hidden #adminmenu and #wpadminbar, so other plugins' items still show.
 */
class AdminUiBuilderModule extends BaseModule implements AdminUiBuilder {

	use Presets;
	use Shell;
	use DefaultUi;
	use MenuStyles;
	use BrandTokens;
	use ThirdPartyCompat;
	use UiBuilderPage;

	/** User meta: the user picked a colour scheme in Profile, so a theme's WordPress scheme leaves theirs. */
	const OWN_SCHEME_META = 'pxlbsadminify_own_admin_color';

	/** Schemes a user has without picking one: new users get modern, older sites stored fresh. */
	const UNPICKED_SCHEMES = array( 'modern', 'fresh' );

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		// Keep in step with dev/admin/modules/admin-ui-builder/editor/settings.ts.
		return array(
			'ui'                       => self::UI_ADMINIFY,

			// Adminify UI.
			'layout'                   => 'classic',
			'color_preset'             => 'preset1',
			// The sidebar logo: v4's Logo Image / Logo Text. An image is {id, url};
			// none set keeps the Adminify (or white label) mark and the site name.
			'logo_type'                => 'image',
			'logo_image'               => array(),
			'logo_text'                => '',

			// Default UI — Settings tab.
			'menu_type'                => 'vertical',
			'menu_mode'                => 'default',
			'submenu_style'            => 'default',
			'submenu_link'             => false,

			// Default UI — Styles tab. Sizes are stored as text so "unset" is ''; padding is px.
			'font_size'                => '',
			'font_size_unit'           => 'px',
			'font_weight'              => '',
			'text_transform'           => '',
			'font_style'               => '',
			'text_decoration'          => '',
			'line_height'              => '',
			'line_height_unit'         => 'px',
			'letter_spacing'           => '',
			'letter_spacing_unit'      => 'px',
			'word_spacing'             => '',
			'word_spacing_unit'        => 'px',
			'wrapper_padding'          => self::PADDING,
			'wrapper_padding_unit'     => 'px',
			'parent_vertical_padding'  => '',
			'sub_wrapper_padding'      => self::PADDING,
			'sub_wrapper_padding_unit' => 'px',
			'sub_vertical_padding'     => '',
			'parent_colors'            => array(),
			'sub_colors'               => array(),
			'notification_colors'      => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 * Filtered on every read so a UI Builder theme can stand in; nothing filtered is written back.
	 *
	 * @since 5.0.0
	 */
	public function settings(): array {
		/**
		 * Filter the Admin UI Builder module's settings as they are read.
		 * Runs on every read, so keep one answer per request; `ui` is read early, on `init`.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, mixed> $settings Stored settings over the defaults, Pro's fields included.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_settings', parent::settings() );
	}

	/**
	 * {@inheritDoc}
	 * Any known layout or preset is stored; Concerns\Presets decides on read which this site may use.
	 */
	public function clean_setting( string $key, $value ) {
		switch ( $key ) {
			case 'ui':
				return in_array( $value, self::UI_MODES, true ) ? $value : self::UI_ADMINIFY;
			case 'menu_type':
				return in_array( $value, self::MENU_TYPES, true ) ? $value : 'vertical';
			case 'menu_mode':
				return in_array( $value, self::MENU_MODES, true ) ? $value : 'default';
			case 'submenu_style':
				return in_array( $value, self::SUBMENU_STYLES, true ) ? $value : 'default';
			case 'layout':
				return in_array( $value, self::LAYOUTS, true ) ? $value : 'classic';
			case 'color_preset':
				return in_array( $value, self::PRESETS, true ) ? $value : 'preset1';
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 * Runs only while the module is on; whether a screen gets the UI is decided when the hooks fire.
	 */
	public function boot(): void {
		// Theme post type and index upkeep; REST, cron and logins need these too.
		UiBuilder::instance();
		Health::track();
		Health::hooks();
		// Notes are added and trashed over AJAX: hooked before the AJAX return below.
		$this->dashboard_notes_hooks();

		// Profile's colour scheme: saved by AJAX on click (core's runs at 1), and with the form.
		add_action( 'wp_ajax_save-user-color-scheme', array( $this, 'track_ajax_scheme' ), 0 );
		add_action( 'personal_options_update', array( $this, 'track_form_scheme' ) );
		add_action( 'edit_user_profile_update', array( $this, 'track_form_scheme' ) );

		if ( ! is_admin() || wp_doing_ajax() ) {
			return;
		}

		// The user's theme. On init, not now: in wp-admin modules boot inside init @1,
		// and Pro attaches to before_runtime right after this method.
		add_action( 'init', array( UiBuilder::class, 'start_runtime' ) );

		// Either UI: keep Adminify's files on screens that drop other plugins'.
		$this->third_party_hooks();

		add_filter( 'pxlbsadminify_admin_menu_module_items', array( $this, 'ui_builder_menu_item' ) );
		add_action( 'pxlbsadminify_admin_menu_page', array( $this, 'bind_ui_builder_assets' ), 10, 2 );

		// Which UI is the user's theme's to say (UiBuilder\Runtime\Shell), and
		// it is not known yet: everything below hooks later than this.
		add_action( 'admin_init', array( $this, 'dress' ), 1 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		( new ThemesController() )->register_routes();
		( new WidgetsController() )->register_routes();
		( new PreviewController( $this ) )->register_routes();
	}

	/**
	 * {@inheritDoc}
	 * Theme deletes while the module was off were not followed, so rebuild the index.
	 */
	public function on_enable(): void {
		ThemeIndex::rebuild();
	}

	/**
	 * Profile's AJAX save, on clicking a scheme: the user picked their own, Default included.
	 *
	 * @return void
	 */
	public function track_ajax_scheme(): void {
		// Runs before core's handler, so check its nonce here; core still saves the scheme.
		if ( check_ajax_referer( 'save-color-scheme', 'nonce', false ) ) {
			update_user_meta( get_current_user_id(), self::OWN_SCHEME_META, 1 );
		}
	}

	/**
	 * Profile's form save, which always posts the scheme shown: a pick only if it changed.
	 * Unchanged and never picked, the stored one is posted back, or the theme's would be saved as the user's.
	 *
	 * @param int $user_id The user being saved.
	 * @return void
	 */
	public function track_form_scheme( $user_id ): void {
		// phpcs:disable WordPress.Security.NonceVerification.Missing -- user-edit.php checks update-user_{id} before these hooks.
		if ( ! isset( $_POST['admin_color'] ) || get_user_meta( $user_id, self::OWN_SCHEME_META, true ) ) {
			return;
		}
		$posted = sanitize_key( wp_unslash( $_POST['admin_color'] ) );
		$stored = (string) get_user_meta( $user_id, 'admin_color', true );
		if ( get_user_option( 'admin_color', $user_id ) !== $posted ) {
			update_user_meta( $user_id, self::OWN_SCHEME_META, 1 );
		} elseif ( in_array( $stored, self::UNPICKED_SCHEMES, true ) ) {
			$_POST['admin_color'] = $stored;
		}
		// phpcs:enable
	}

	/**
	 * The hooks of the UI this request gets.
	 *
	 * @return void
	 */
	public function dress(): void {
		// Either UI: the preset's accent on every Adminify screen and WordPress's own components.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_brand_tokens' ), 1 );

		// Default UI: wp-admin's own menu, restyled; no shell.
		if ( self::UI_DEFAULT === $this->settings()['ui'] ) {
			add_filter( 'admin_body_class', array( $this, 'default_ui_body_class' ) );
			add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_default_ui' ) );

			// The WordPress preset: the theme's colour scheme, unless the user picked their own in Profile.
			// Every user has a default stored, so it counts as theirs only once they picked it.
			if ( self::PRESET_WORDPRESS === $this->settings()['color_preset'] ) {
				// Free: WordPress's Default scheme only.
				$scheme = Pro::is_active() ? (string) ( $this->settings()['wp_scheme'] ?? self::FREE_SCHEME ) : self::FREE_SCHEME;
				add_filter(
					'get_user_option_admin_color',
					static function ( $own, $option, $user ) use ( $scheme ) {
						$picked = ( $own && ! in_array( $own, self::UNPICKED_SCHEMES, true ) ) || ( $user instanceof \WP_User && get_user_meta( $user->ID, self::OWN_SCHEME_META, true ) );
						return $picked ? $own : $scheme;
					},
					10,
					3
				);
			}

			return;
		}

		add_filter( 'admin_body_class', array( $this, 'body_class' ) );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );
		add_action( 'admin_head', array( $this, 'print_head' ) );
		add_action( 'in_admin_header', array( $this, 'print_host' ), 0 );

		// Other plugins' screens, under the shell.
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_third_party_fixes' ), 100 );
	}
}
