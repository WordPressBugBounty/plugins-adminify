<?php
/**
 * Google PageSpeed REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\BaseController;
use PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services\Insight;
use PXLBSAdminify\Inc\Admin\Modules\Performance\Pagespeed\Services\Store;
use WP_Error;
use WP_REST_Request;

/**
 * REST routes under /adminify/v2/pagespeed: run a test, and list, read or delete reports.
 * One request tests one device: two Lighthouse runs in a row outlast most proxies' timeout.
 */
class PagespeedController extends BaseController {

	/** Reports on one page of the history. */
	const PER_PAGE = 10;

	/** @var Pagespeed */
	private $module;

	/**
	 * @param Pagespeed $module The module, for its settings.
	 */
	public function __construct( Pagespeed $module ) {
		parent::__construct();
		$this->module = $module;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$manage   = array( $this, 'permission_check' );
		$strategy = array(
			'type'    => 'string',
			'enum'    => Store::STRATEGIES,
			'default' => 'mobile',
		);

		register_rest_route(
			$this->namespace(),
			'/pagespeed',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'index' ),
					'permission_callback' => $manage,
					'args'                => array(
						'page' => array(
							'type'    => 'integer',
							'minimum' => 1,
							'default' => 1,
						),
					),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create' ),
					'permission_callback' => $manage,
					'args'                => array(
						'url'      => array(
							'type'              => 'string',
							'required'          => true,
							'sanitize_callback' => 'esc_url_raw',
						),
						'strategy' => $strategy,
					),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/pagespeed/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'show' ),
					'permission_callback' => $manage,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'update' ),
					'permission_callback' => $manage,
					'args'                => array( 'strategy' => $strategy ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'delete' ),
					'permission_callback' => $manage,
				),
			)
		);
	}

	/**
	 * One page of the history, newest first.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response
	 */
	public function index( WP_REST_Request $request ) {
		$total = Store::total();

		return $this->respond(
			array(
				'reports' => Store::page( (int) $request['page'], self::PER_PAGE ),
				'total'   => $total,
				'pages'   => (int) ceil( $total / self::PER_PAGE ),
			)
		);
	}

	/**
	 * Test an address on one device and start its report.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create( WP_REST_Request $request ) {
		return $this->test( (string) $request['url'], (string) $request['strategy'] );
	}

	/**
	 * Test a report's address on one device and put the result in that report.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function update( WP_REST_Request $request ) {
		$url = Store::url( (int) $request['id'] );

		return null === $url ? $this->missing() : $this->test( $url, (string) $request['strategy'], (int) $request['id'] );
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function show( WP_REST_Request $request ) {
		$report = Store::get( (int) $request['id'] );

		return $report ? $this->respond( $report ) : $this->missing();
	}

	/**
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete( WP_REST_Request $request ) {
		return Store::delete( (int) $request['id'] ) ? $this->respond( array( 'deleted' => true ) ) : $this->missing();
	}

	/**
	 * Run Lighthouse and keep what it found.
	 *
	 * @param string $url      The page to test.
	 * @param string $strategy mobile or desktop.
	 * @param int    $id       The report to fill in; 0 starts one.
	 * @return \WP_REST_Response|WP_Error
	 */
	private function test( string $url, string $strategy, int $id = 0 ) {
		// Asked before Google is: a run costs a minute and counts against the quota.
		if ( strlen( $url ) > Store::URL_LENGTH ) {
			return new WP_Error( 'adminify_pagespeed_long', __( 'That address is too long to keep a report for.', 'adminify' ), array( 'status' => 400 ) );
		}

		@set_time_limit( 300 ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, Squiz.PHP.DiscouragedFunctions.Discouraged -- a Lighthouse run outlives the default limit; hosts that forbid it keep theirs.

		$settings = $this->module->settings();
		$result   = ( new Insight( (string) $settings['api_key'] ) )->run(
			$url,
			array(
				'strategy' => $strategy,
				'locale'   => (string) $settings['locale'],
			)
		);

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		$saved = Store::save( $url, $strategy, $result, $id );

		return $saved
			? $this->respond( array( 'id' => $saved ) )
			: new WP_Error( 'adminify_pagespeed_save', __( 'The report could not be saved.', 'adminify' ), array( 'status' => 500 ) );
	}

	/** The answer for a report that is not there. */
	private function missing(): WP_Error {
		return new WP_Error( 'adminify_pagespeed_missing', __( 'That report is no longer here.', 'adminify' ), array( 'status' => 404 ) );
	}
}
