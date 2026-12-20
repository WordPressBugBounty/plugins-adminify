<?php
/**
 * The PageSpeed Insights API, asked one URL at a time.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;

/**
 * Fetches Google's Lighthouse report for a page.
 * API errors come back as valid JSON without `lighthouseResult`, so it is checked before reading.
 */
final class Insight {

	const ENDPOINT = 'https://www.googleapis.com/pagespeedonline/v5/runPagespeed';

	/** The scores asked for; Google gives only performance unless each is named. */
	const CATEGORIES = array( 'performance', 'accessibility', 'best-practices', 'seo', 'agentic-browsing' );

	/**
	 * @var string
	 */
	private $key;

	/**
	 * @param string $key A PageSpeed API key. May be empty — Google allows a
	 *                    small number of unkeyed requests, which is enough to
	 *                    try the feature before signing up for one.
	 */
	public function __construct( string $key = '' ) {
		$this->key = $key;
	}

	/**
	 * Run Lighthouse against one address.
	 *
	 * @param string               $url     The page to test.
	 * @param array<string, mixed> $options strategy, locale.
	 * @return array<string, mixed>|WP_Error
	 */
	public function run( string $url, array $options = array() ) {
		if ( ! wp_http_validate_url( $url ) ) {
			return new WP_Error( 'adminify_pagespeed_url', __( 'That is not an address Google could fetch.', 'adminify' ), array( 'status' => 400 ) );
		}

		$query = array(
			'url'      => $url,
			'locale'   => (string) ( $options['locale'] ?? 'en' ),
			'strategy' => 'mobile' === ( $options['strategy'] ?? 'mobile' ) ? 'mobile' : 'desktop',
		);

		if ( '' !== $this->key ) {
			$query['key'] = $this->key;
		}

		// Encoded here as add_query_arg() does not; `category` repeats, which an array cannot say.
		$address = add_query_arg( array_map( 'rawurlencode', $query ), self::ENDPOINT )
			. '&category=' . implode( '&category=', self::CATEGORIES );

		$response = wp_remote_get(
			$address,
			array(
				// Lighthouse really does take this long on a slow page.
				'timeout' => (int) apply_filters( 'pxlbsadminify_module/performance/pagespeed/timeout', 120 ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		$code = (int) wp_remote_retrieve_response_code( $response );
		$body = json_decode( (string) wp_remote_retrieve_body( $response ) );

		if ( ! is_object( $body ) ) {
			return new WP_Error(
				'adminify_pagespeed_unreadable',
				__( 'Google answered with something this could not read.', 'adminify' ),
				array( 'status' => 502 )
			);
		}

		// Google puts its own reason here, and it is always more useful than
		// anything this could invent — a quota, a key, an unreachable page.
		if ( isset( $body->error ) ) {
			return new WP_Error(
				'adminify_pagespeed_api',
				(string) ( $body->error->message ?? __( 'PageSpeed refused the request.', 'adminify' ) ),
				array( 'status' => $code ?: 502 )
			);
		}

		if ( 200 !== $code || ! isset( $body->lighthouseResult ) ) {
			return new WP_Error(
				'adminify_pagespeed_empty',
				__( 'PageSpeed returned no report for that page.', 'adminify' ),
				array( 'status' => 200 === $code || ! $code ? 502 : $code )
			);
		}

		return Report::shape( $body );
	}
}
