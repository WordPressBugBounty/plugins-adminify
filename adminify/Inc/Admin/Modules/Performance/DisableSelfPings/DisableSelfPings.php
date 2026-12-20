<?php
/**
 * Disable Self Pings module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\DisableSelfPings
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\DisableSelfPings;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable Self Pings: stop WordPress pinging its own posts when one is published.
 * The extra URLs field drops other sites the same way, e.g. a staging copy or a second domain.
 */
class DisableSelfPings extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Key => default; each default's type is the field's type, and undeclared keys are dropped.
	 */
	public function settings_defaults(): array {
		return array(
			// One URL per entry; a list because a string field is stored
			// through sanitize_text_field(), which drops the newlines between URLs.
			'extra_urls' => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on; read $this->settings() and hook here.
	 */
	public function boot(): void {
		add_action( 'pre_ping', array( $this, 'remove_self_pings' ) );
	}

	/**
	 * Drop links to this site, and the extra URLs, from the ping list.
	 *
	 * @param array $links URLs WordPress is about to ping, by reference.
	 * @return void
	 */
	public function remove_self_pings( &$links ) {
		$extra    = array_map( 'trim', (array) $this->settings()['extra_urls'] );
		$prefixes = array_merge( array( home_url() ), array_filter( $extra, 'strlen' ) );

		foreach ( $links as $l => $link ) {
			foreach ( $prefixes as $prefix ) {
				if ( 0 === strpos( $link, $prefix ) ) {
					unset( $links[ $l ] );
					break;
				}
			}
		}
	}
}
