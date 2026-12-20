<?php
/**
 * Previewing a theme's draft.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * `?adminify_preview_theme=<id>` dresses one request in a theme's draft, for theme managers only.
 * It changes what is drawn, never what is saved, so it needs no nonce; carry() keeps it for the tab.
 */
final class Preview {

	/** The query argument naming the theme to preview. */
	const PARAM = 'adminify_preview_theme';

	/** The query argument that ends a preview in this tab. */
	const EXIT = 'adminify_exit_preview';

	/** Every argument that makes a request a preview, Desktop Mode's too. */
	const PARAMS = array( self::PARAM, 'adminify_desktop_preview' );

	/**
	 * @var int|null The theme being previewed, 0 for none. Memoised.
	 */
	private static $theme_id = null;

	/**
	 * @var bool Whether a badge has been printed on this screen.
	 */
	private static $announced = false;

	/**
	 * The theme this request previews.
	 *
	 * @return int Theme id, or 0 when this is not a preview.
	 */
	public static function theme_id(): int {
		if ( null !== self::$theme_id ) {
			return self::$theme_id;
		}

		self::$theme_id = 0;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; see the class comment.
		$id = isset( $_GET[ self::PARAM ] ) ? absint( wp_unslash( $_GET[ self::PARAM ] ) ) : 0;
		if ( $id <= 0 ) {
			return 0;
		}

		/** This filter is documented in Inc/Admin/Modules/Admin/AdminUiBuilder/UiBuilder/Rest/BuilderController.php */
		$capability = (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/capability', 'manage_options' );
		if ( ! current_user_can( $capability ) || ! ThemeRepository::find( $id ) ) {
			return 0;
		}

		self::$theme_id = $id;

		return $id;
	}

	/**
	 * The previewed theme, compiled from its draft. Never stored, never cached:
	 * a draft changes with every save, and this is one request.
	 *
	 * @param int $id Theme id.
	 * @return array<string, mixed>|null
	 */
	public static function compiled( int $id ): ?array {
		$theme = ThemeRepository::find( $id );
		if ( ! $theme ) {
			return null;
		}

		$theme['published'] = $theme['draft'];

		return Compiler::compile( $theme );
	}

	/**
	 * Keep a preview going across the screens of the tab it was opened in.
	 * The tab's sessionStorage keeps it and adds it to admin links; nothing is stored on the server.
	 *
	 * @return void
	 */
	public static function carry(): void {
		/** This filter is documented in Inc/Admin/Modules/Admin/AdminUiBuilder/UiBuilder/Rest/BuilderController.php */
		if ( ! current_user_can( (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/capability', 'manage_options' ) ) ) {
			return;
		}

		// Only a tab in a preview needs it: on this screen, the one before (a form, a redirect), or leaving.
		parse_str( (string) wp_parse_url( (string) wp_get_raw_referer(), PHP_URL_QUERY ), $before );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- display only; see the class comment.
		if ( ! array_intersect_key( $_GET + $before, array_flip( array_merge( self::PARAMS, array( self::EXIT ) ) ) ) ) {
			return;
		}

		// Inline in the head: a script this small is not worth a blocking request.
		wp_print_inline_script_tag(
			'var PXLBSAdminifyUiBuilderPreview = ' . wp_json_encode(
				array(
					'params' => self::PARAMS,
					'exit'   => self::EXIT,
				)
			) . ";\n" . Utils::asset_source( 'admin/modules/admin-ui-builder/preview/preview-carry', '.js' ),
			array( 'id' => 'pxlbsadminify-ui-builder-preview-carry-js' )
		);
	}

	/**
	 * Say that this is a preview, and offer the way out of it.
	 *
	 * @return void
	 */
	public static function announce(): void {
		/**
		 * Filter whether a previewed screen shows its preview badge.
		 * Desktop Mode's canvas turns it off, where the badge would be in the way.
		 *
		 * @since 5.0.0
		 *
		 * @param bool $announce Whether to print the badge.
		 */
		if ( apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/preview_badge', true ) ) {
			// At the end of <body>, not on admin_footer: that fires inside
			// #wpfooter, which a screen is free to hide.
			add_action( 'admin_print_footer_scripts', array( __CLASS__, 'badge' ) );
		}
	}

	/**
	 * A small badge in the corner of a previewed screen.
	 *
	 * @return void
	 */
	public static function badge(): void {
		self::print_badge(
			sprintf(
				/* translators: %s: theme name. */
				__( 'Previewing “%s”, its draft, for you only', 'adminify' ),
				(string) get_post_field( 'post_title', self::theme_id(), 'raw' )
			),
			array( self::PARAM )
		);
	}

	/**
	 * The badge itself, shared with Desktop Mode's preview.
	 *
	 * @param string   $label  What is being previewed.
	 * @param string[] $params The query arguments that make this a preview: "Exit" drops them.
	 * @return void
	 */
	public static function print_badge( string $label, array $params ): void {
		// One badge a screen: a desktop preview with a theme in its window
		// is announced once, by whichever asked first.
		if ( self::$announced ) {
			return;
		}
		self::$announced = true;

		// Low and centred, above where a dock or a taskbar can be, and clear
		// of the window's bar and of a dock down either side.
		printf(
			'<div class="pxlbsadminify-preview-badge" style="position:fixed;z-index:100001;left:50%%;bottom:124px;transform:translateX(-50%%);white-space:nowrap;display:flex;align-items:center;gap:10px;padding:8px 12px;border-radius:999px;background:#18181b;color:#fff;font-size:12px;line-height:1.3;box-shadow:0 8px 24px rgba(9,9,11,.3)"><span>%s</span><a href="%s" style="color:#c7c6ff;font-weight:600;text-decoration:none">%s</a></div>',
			esc_html( $label ),
			// Without the preview's arguments, and with the one that tells the
			// tab to stop carrying them (carry()).
			esc_url( add_query_arg( self::EXIT, '1', remove_query_arg( $params ) ) ),
			esc_html__( 'Exit preview', 'adminify' )
		);
	}
}
