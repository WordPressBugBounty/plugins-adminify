<?php
/**
 * Whether whatever asked for a page was a person or a program.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The one bot list every visit counter uses, matched on the user agent.
 * Not a security check: a lying crawler is counted.
 */
final class Robots {

	/** Enough of a name to know a crawler by. */
	const NAMES = array(
		'bot',
		'crawl',
		'spider',
		'slurp',
		'archiver',
		'curl',
		'wget',
		'python-requests',
		'headlesschrome',
		'facebookexternalhit',
		'preview',
		'monitor',
		'pingdom',
		'lighthouse',
		'feedfetcher',
	);

	/**
	 * @param string $agent The user agent, as it arrived.
	 * @return bool
	 */
	public static function is( string $agent ): bool {
		$agent = strtolower( trim( $agent ) );

		// Nothing identifying itself at all is not a browser either.
		if ( '' === $agent ) {
			return true;
		}

		foreach ( self::NAMES as $name ) {
			if ( false !== strpos( $agent, $name ) ) {
				return true;
			}
		}

		return false;
	}
}
