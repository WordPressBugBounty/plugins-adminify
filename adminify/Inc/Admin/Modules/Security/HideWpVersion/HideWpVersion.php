<?php
/**
 * Hide WP Version module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\HideWpVersion
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\HideWpVersion;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Hide WP Version.
 */
class HideWpVersion extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on, once WordPress is ready for hooks.
	 */
	public function boot(): void {
		// Page head and RSS feeds.
		remove_action( 'wp_head', 'wp_generator' );
		add_filter( 'the_generator', '__return_empty_string' );

		// ?ver= on core CSS/JS.
		add_filter( 'style_loader_src', array( $this, 'remove_version_query' ), 9999 );
		add_filter( 'script_loader_src', array( $this, 'remove_version_query' ), 9999 );

		// Admin footer.
		add_filter( 'update_footer', '__return_empty_string', 11 );
	}

	/**
	 * Drop the ver query arg when it is the WordPress version.
	 *
	 * @param string $src Asset URL.
	 * @return string
	 */
	public function remove_version_query( $src ) {
		$query = (string) wp_parse_url( (string) $src, PHP_URL_QUERY );
		parse_str( $query, $args );

		if ( isset( $args['ver'] ) && get_bloginfo( 'version' ) === $args['ver'] ) {
			$src = remove_query_arg( 'ver', $src );
		}

		return $src;
	}
}
