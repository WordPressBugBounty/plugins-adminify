<?php
/**
 * Header Security module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\HeaderSecurity
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\HeaderSecurity;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use WP_REST_Request;

/**
 * Security response headers (frame, nosniff, referrer, HSTS), plus removing X-Powered-By.
 * Safe ones default on; HSTS stays off since browsers remember it. Pro adds CSP and the rest.
 */
class HeaderSecurity extends BaseModule {

	/**
	 * What the headers check reads back, in the order a report shows them.
	 */
	const CHECKED = array(
		'strict-transport-security',
		'content-security-policy',
		'content-security-policy-report-only',
		'x-frame-options',
		'x-content-type-options',
		'referrer-policy',
		'permissions-policy',
		'cross-origin-opener-policy',
		'cross-origin-embedder-policy',
		'cross-origin-resource-policy',
	);

	/**
	 * {@inheritDoc}
	 *
	 * Key => default; each default's type is the field's type, and undeclared keys are dropped.
	 */
	public function settings_defaults(): array {
		return array(
			'remove_x_powered_by' => true,
			// X-Pingback names the XML-RPC endpoint on every single post.
			'remove_x_pingback'   => true,

			// Strict-Transport-Security: off, and only sent over HTTPS.
			// Browsers keep refusing plain HTTP long after the setting is turned off.
			'hsts'                => false,
			'hsts_max_age'        => 15552000,
			'hsts_subdomains'     => false,
			'hsts_preload'        => false,

			// X-Frame-Options: '' | SAMEORIGIN | DENY.
			'frame'               => 'SAMEORIGIN',

			// X-Content-Type-Options: nosniff.
			'nosniff'             => true,

			// Referrer-Policy; '' sends none.
			'referrer'            => 'strict-origin-when-cross-origin',

			// Send them on wp-admin too. Off: a front-end policy tends to break editors and plugins.
			'in_admin'            => false,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function clean_setting( string $key, $value ) {
		switch ( $key ) {
			case 'hsts_max_age':
				// A day at the least — anything shorter is not worth the risk
				// — and two years at the most, which is what preload asks for.
				return max( DAY_IN_SECONDS, min( 63072000, (int) $value ) );
			case 'frame':
				return in_array( $value, array( 'SAMEORIGIN', 'DENY' ), true ) ? $value : '';
			case 'referrer':
				return in_array( $value, self::REFERRER, true ) ? $value : '';
		}

		return null;
	}

	/** The Referrer-Policy values a browser understands. */
	const REFERRER = array(
		'no-referrer',
		'no-referrer-when-downgrade',
		'same-origin',
		'origin',
		'strict-origin',
		'origin-when-cross-origin',
		'strict-origin-when-cross-origin',
		'unsafe-url',
	);

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		add_action( 'send_headers', array( $this, 'send' ) );

		if ( $this->settings()['remove_x_pingback'] ) {
			// X-Pingback is WordPress's own, not PHP's, so it is taken out of
			// the list before it is sent rather than removed afterwards.
			add_filter( 'wp_headers', array( $this, 'drop_pingback' ) );
		}

		add_action( 'rest_api_init', array( $this, 'register_routes' ) );

		if ( $this->settings()['in_admin'] ) {
			// send_headers does not fire for an admin screen; this is the
			// last hook before output on one.
			add_action( 'admin_init', array( $this, 'send' ) );
		}
	}

	/**
	 * Put the headers on the response.
	 *
	 * @return void
	 */
	public function send(): void {
		if ( headers_sent() ) {
			return;
		}

		$settings = $this->settings();

		if ( $settings['remove_x_powered_by'] ) {
			header_remove( 'X-Powered-By' );
		}

		foreach ( $this->headers() as $name => $value ) {
			header( $name . ': ' . $value );
		}
	}

	/**
	 * Take X-Pingback out of the headers; the pingback endpoint still answers.
	 *
	 * @param array<string, string> $headers What WordPress is sending.
	 * @return array<string, string>
	 */
	public function drop_pingback( $headers ) {
		$headers = (array) $headers;
		unset( $headers['X-Pingback'] );

		return $headers;
	}

	/**
	 * The headers the settings add up to, built apart so the check endpoint needs no self-request.
	 *
	 * @return array<string, string>
	 */
	public function headers(): array {
		$settings = $this->settings();
		$out      = array();

		// Only over HTTPS. A browser given HSTS over plain HTTP ignores it,
		// and a site that later loses its certificate is unreachable.
		if ( $settings['hsts'] && is_ssl() ) {
			$value = 'max-age=' . (int) $settings['hsts_max_age'];

			if ( $settings['hsts_subdomains'] ) {
				$value .= '; includeSubDomains';
			}

			// Preload needs includeSubDomains; submitting to the list is a separate, hard-to-undo step.
			if ( $settings['hsts_preload'] && $settings['hsts_subdomains'] ) {
				$value .= '; preload';
			}

			$out['Strict-Transport-Security'] = $value;
		}

		if ( '' !== $settings['frame'] ) {
			$out['X-Frame-Options'] = $settings['frame'];
		}

		if ( $settings['nosniff'] ) {
			$out['X-Content-Type-Options'] = 'nosniff';
		}

		if ( '' !== $settings['referrer'] ) {
			$out['Referrer-Policy'] = $settings['referrer'];
		}

		/**
		 * Filter the security headers before they are sent; Pro adds CSP and the rest here.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, string> $out Header name => value.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/security/header_security/headers', $out );
	}

	/**
	 * `adminify/v2/security/headers`: what the home page actually answers with.
	 * A real request, since a server, cache or CDN may add or drop headers on the way out.
	 *
	 * @return void
	 */
	public function register_routes(): void {
		register_rest_route(
			'adminify/v2',
			'/security/headers',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'check' ),
				'permission_callback' => static function () {
					return current_user_can( 'manage_options' );
				},
			)
		);
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function check( WP_REST_Request $request ) {
		$response = wp_remote_head(
			home_url( '/' ),
			array(
				'timeout'   => 10,
				// A loopback request to a site behind a self-signed
				// certificate is the local-development case, not an attack.
				'sslverify' => ! in_array( wp_get_environment_type(), array( 'local', 'development' ), true ),
			)
		);

		if ( is_wp_error( $response ) ) {
			return $response;
		}

		// An array, not the headers object, when a pre_http_request filter answered.
		$live   = wp_remote_retrieve_headers( $response );
		$live   = array_change_key_case( is_object( $live ) ? $live->getAll() : (array) $live );
		$report = array();

		foreach ( self::CHECKED as $name ) {
			$value = isset( $live[ $name ] ) ? $live[ $name ] : '';

			$report[] = array(
				'header'  => $name,
				// An array when the server sent the header twice.
				'value'   => is_array( $value ) ? implode( ', ', $value ) : (string) $value,
				'present' => '' !== $value,
			);
		}

		return rest_ensure_response(
			array(
				'url'     => home_url( '/' ),
				'status'  => (int) wp_remote_retrieve_response_code( $response ),
				'headers' => $report,
				// What the server gave away, if anything.
				'server'  => array(
					'x-powered-by' => isset( $live['x-powered-by'] ) ? (string) $live['x-powered-by'] : '',
					'server'       => isset( $live['server'] ) ? (string) $live['server'] : '',
				),
			)
		);
	}
}
