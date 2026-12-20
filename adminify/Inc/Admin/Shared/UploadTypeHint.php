<?php
/**
 * Points a refused upload at Restrict Upload Types.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\ModuleState;
use PXLBSAdminify\Inc\Admin\Settings\Init;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Always on, since the hint matters most while the module is off: loads the script wherever the uploader is.
 */
class UploadTypeHint {

	/** The module the hint links to. */
	const MODULE = 'security/restrict-uploads';

	/** Script handle. */
	const HANDLE = 'pxlbsadminify-upload-hint';

	/**
	 * Hook in.
	 *
	 * @return void
	 */
	public static function init() {
		// The media modal, wherever it is opened.
		add_action( 'wp_enqueue_media', array( self::class, 'enqueue' ) );
		// Block editors (posts, site, widgets) report upload errors as notices.
		add_action( 'enqueue_block_editor_assets', array( self::class, 'enqueue' ) );
		// Media › Add New uploads without the modal.
		add_action( 'load-media-new.php', array( self::class, 'enqueue_on_media_new' ) );
	}

	/**
	 * Media › Add New: once its scripts are queued.
	 *
	 * @return void
	 */
	public static function enqueue_on_media_new() {
		add_action( 'admin_enqueue_scripts', array( self::class, 'enqueue' ) );
	}

	/**
	 * Load the script for those who can change modules.
	 *
	 * @return void
	 */
	public static function enqueue() {
		if ( ! current_user_can( 'manage_options' ) || wp_script_is( self::HANDLE ) ) {
			return;
		}

		wp_enqueue_script( self::HANDLE, self::src(), array(), PXLBSADMINIFY_VER, true );
		wp_localize_script( self::HANDLE, 'pxlbsadminifyUploadHint', self::data() );
	}

	/**
	 * On a panel page: no script until wpMedia.ts opens the modal, from the `src` printed here.
	 *
	 * @return void
	 */
	public static function defer() {
		remove_action( 'wp_enqueue_media', array( self::class, 'enqueue' ) );
		if ( ! current_user_can( 'manage_options' ) || wp_script_is( self::HANDLE ) ) {
			return;
		}

		add_action(
			'admin_print_footer_scripts',
			static function () {
				$data = self::data() + array( 'src' => add_query_arg( 'ver', PXLBSADMINIFY_VER, self::src() ) );
				wp_print_inline_script_tag( 'window.pxlbsadminifyUploadHint = ' . wp_json_encode( $data ) . ';' );
			}
		);
	}

	/**
	 * The built script's URL.
	 *
	 * @return string
	 */
	private static function src(): string {
		return PXLBSADMINIFY_ASSETS . 'admin/modules/restrict-uploads/upload-hint' . Utils::assets_ext( '.js' );
	}

	/**
	 * What the script reads.
	 *
	 * @return array<string, mixed>
	 */
	private static function data(): array {
		$enabled = ModuleState::instance()->is_enabled( self::MODULE );

		return array(
			// Core's refusals, translated as core shows them: the server's, then the browser uploader's.
			'errors' => array(
				__( 'Sorry, you are not allowed to upload this file type.' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- must match core's string.
				__( 'This file cannot be processed by the web server.' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- must match core's string.
			),
			'url'    => admin_url( 'admin.php?page=' . Init::SLUG . '#/modules/security?focus=' . rawurlencode( self::MODULE ) ),
			'module' => __( 'Restrict Upload Types', 'adminify' ),
			'before' => $enabled ? __( 'Choose which types are allowed in Adminify’s', 'adminify' ) : __( 'Allow more file types with Adminify’s', 'adminify' ),
			'after'  => __( 'module.', 'adminify' ),
		);
	}
}
