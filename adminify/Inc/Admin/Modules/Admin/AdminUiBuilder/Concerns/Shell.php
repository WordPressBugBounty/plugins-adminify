<?php
/**
 * Where the Admin UI Builder is drawn, and what it is drawn with.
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
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeSchema;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn\Layout;
use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\AdminBar as WhiteLabelBar;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\IconPicker;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Adminify UI's page side: screens, body classes, page CSS, preset variables and the shadow host.
 * The page stays hidden until the shell's first render (or a timeout), so the two appear together.
 */
trait Shell {

	/** @var bool|null Whether this request gets the Admin UI Builder; decided once. */
	private $renders = null;

	/** @var array{src: string, boot: array}|null The entry to print, once enqueued. */
	private $entry = null;

	/**
	 * What this trait needs from the class that composes it (Presets).
	 *
	 * @return string
	 */
	abstract public function layout(): string;

	/**
	 * @return string
	 */
	abstract public function preset_css(): string;

	/**
	 * @return array
	 */
	abstract public function settings(): array;

	/**
	 * Whether this screen gets the Admin UI Builder.
	 *
	 * @return bool
	 */
	public function renders(): bool {
		if ( null !== $this->renders ) {
			return $this->renders;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check of the request shape.
		$thickbox = isset( $_GET['TB_iframe'] ) || ( defined( 'IFRAME_REQUEST' ) && IFRAME_REQUEST );

		$renders = is_user_logged_in()
			&& AdminUiBuilder::LAYOUT_NONE !== $this->layout()
			&& ! $thickbox
			&& ! ( $screen && in_array( $screen->id, array( 'customize', 'site-editor' ), true ) );

		/**
		 * Filter whether a screen gets the Admin UI Builder.
		 *
		 * @param bool            $renders Whether it does.
		 * @param \WP_Screen|null $screen  Current screen.
		 */
		$this->renders = (bool) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_renders', $renders, $screen );

		return $this->renders;
	}

	/**
	 * Body classes the page layout keys on.
	 *
	 * @param string $classes Space-separated classes.
	 * @return string
	 */
	public function body_class( $classes ) {
		if ( ! $this->renders() ) {
			return $classes;
		}

		return $classes . ' ' . AdminUiBuilder::BODY_CLASS . ' ' . AdminUiBuilder::BODY_CLASS . '-layout-' . $this->layout() . ' ';
	}

	/**
	 * The collapsed state, read before the body paints so the page does not
	 * jump when the shell mounts; and the entry.
	 *
	 * @return void
	 */
	public function print_head() {
		if ( ! $this->renders() ) {
			return;
		}

		// Inline from the build: the page's safety net cannot depend on a request.
		wp_print_inline_script_tag( Utils::asset_source( 'admin/modules/admin-ui-builder/shell/head', '.js' ) );

		if ( ! $this->entry ) {
			return;
		}

		Boot::print_entry( AdminUiBuilder::BOOT_GLOBAL, $this->entry['boot'], $this->entry['src'], false );

		// The layout's stylesheet, fetched by the entry once it runs: started now instead.
		$layout = (string) ( $this->entry['boot']['layout'] ?? '' );
		$chunk  = ViteManifest::entry( 'dev/admin/modules/admin-ui-builder/shell/layouts/' . $layout . '/style.css?inline' );
		if ( $chunk ) {
			printf( '<link rel="modulepreload" href="%s">' . "\n", esc_url( ViteManifest::base_url() . $chunk['js'] ) );
		} elseif ( ! empty( $this->entry['boot']['layoutCss'] ) ) {
			printf( '<link rel="preload" as="fetch" crossorigin href="%s">' . "\n", esc_url( (string) $this->entry['boot']['layoutCss'] ) );
		}
	}

	/**
	 * The element the shell's shadow root is attached to. in_admin_header
	 * runs on every admin screen, the block editor included.
	 *
	 * @return void
	 */
	public function print_host() {
		if ( ! $this->renders() ) {
			return;
		}

		printf( '<div id="%s"></div>', esc_attr( AdminUiBuilder::HOST_ID ) );

		// Async, after the host, the menu and the toolbar: the shell draws as soon as it loads,
		// not after every footer script, as a deferred module would (the page is hidden till then).
		if ( $this->entry ) {
			wp_print_script_tag(
				array(
					'type'  => 'module',
					'async' => true,
					'src'   => esc_url_raw( $this->entry['src'] ),
				)
			);
		}
	}

	/**
	 * Load the page stylesheet, and the entry with its data.
	 *
	 * @return void
	 */
	public function enqueue() {
		if ( ! $this->renders() ) {
			return;
		}

		$entry = ViteManifest::entry( AdminUiBuilder::ENTRY );
		if ( ! $entry ) {
			return;
		}

		// The page stylesheet (styles/page.css, imported by the entry), built
		// to assets/admin/modules/admin-ui-builder/shell/ — in the head, before first paint.
		ViteManifest::enqueue_styles( AdminUiBuilder::HANDLE, $entry );

		// Inline so the variables are in the head before any script: Light/Dark Mode darkens
		// only the styles present when it runs, and the page's background is one of these.
		/**
		 * Filter the CSS printed with the preset's variables. The Pro half
		 * adds the scrollbar width.
		 *
		 * @param string $css CSS rules.
		 */
		$css = (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_css', $this->preset_css() );
		wp_add_inline_style( AdminUiBuilder::HANDLE, wp_strip_all_tags( $css ) );

		$boot = $this->shell_boot();

		// Boot data and preloads in the head (print_head()); the script itself after the host (print_host()).
		$this->entry = array(
			'src'  => ViteManifest::base_url() . $entry['js'],
			'boot' => $boot,
		);
	}

	/**
	 * The shell's boot data for this request: layout, logo, user, and what filters add.
	 * Also the UI Builder canvas's (Rest\PreviewController), so its logo and user card are the page's.
	 *
	 * @return array<string, mixed>
	 */
	public function shell_boot(): array {
		$user = wp_get_current_user();

		$boot           = Boot::common();
		$boot['layout'] = $this->layout();
		$boot['logo']   = IconPicker::logo_url();
		// Adminify's mark in white, for a dark menu; a white label's own mark has one only.
		if ( IconPicker::wordmark() ) {
			$boot['logoMarkDark'] = PXLBSADMINIFY_ASSETS_IMAGE . 'light-mini-logo.svg';
		}
		$boot['home']      = home_url( '/' );
		$boot['pluginCss'] = self::third_party_css( '_shell' );

		// The site's own logo: an image in place of the mark and the name, or a text in place of the name.
		$settings          = $this->settings();
		$type              = in_array( $settings['logo_type'], array( 'text', 'none' ), true ) ? $settings['logo_type'] : 'image';
		$modes             = ThemeSchema::logo_modes( $settings );
		$boot['logoType']  = $type;
		$boot['logoModes'] = $modes;
		// Removed (a UI Builder theme's choice): nothing at the head of the menu.
		if ( 'none' === $type ) {
			$boot['logoHidden'] = true;
		}
		// Nothing chosen: the Adminify logo with its name, where there is room for it.
		if ( 'image' === $type && '' === $modes['light']['url'] && IconPicker::wordmark() ) {
			$boot['logoFull'] = IconPicker::wordmark();
		}
		$boot['submenu']     = (string) $settings['submenu_style'];
		$boot['submenuLink'] = ! empty( $settings['submenu_link'] );
		// The profile card: off, or its look as variables on it (base.css reads them).
		$card                = ThemeSchema::profile_card( $settings['profile_card'] ?? array() );
		$boot['profileCard'] = array(
			'enabled' => $card['enabled'],
			'vars'    => (object) Layout::look_vars(
				$card,
				'--pxlbsadminify-profile',
				array(
					'background'      => 'bg',
					'color'           => 'color',
					'menu_background' => 'menu-bg',
					'menu_color'      => 'menu-color',
				),
				'padding',
				'border'
			),
		);
		$name                = $user->display_name ? $user->display_name : $user->user_login;
		$boot['user']        = array(
			'name'    => $name,
			// White label's greeting: reworded, or removed to the name alone (WhiteLabel\AdminBar).
			'howdy'   => WhiteLabelBar::greeting( $name ),
			'avatar'  => get_avatar_url( $user->ID, array( 'size' => 64 ) ),
			'profile' => get_edit_profile_url( $user->ID ),
			// wp_logout_url() is escaped for HTML (&amp;); React escapes it again, losing the nonce.
			'logout'  => wp_specialchars_decode( wp_logout_url() ),
		);

		/**
		 * Filter the shell's boot data.
		 *
		 * @param array $boot Boot data.
		 */
		$boot = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_boot', $boot );

		return $boot;
	}
}
