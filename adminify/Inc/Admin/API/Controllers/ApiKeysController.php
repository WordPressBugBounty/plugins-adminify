<?php
/**
 * REST: Settings › API Keys.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\AiModels;
use PXLBSAdminify\Inc\Admin\ApiKeys\ApiKeys;
use PXLBSAdminify\Inc\Admin\ApiKeys\Clients\ClaudeCliClient;
use PXLBSAdminify\Inc\Admin\ApiKeys\Subscription;
use WP_Error;
use WP_REST_Request;

/**
 * `adminify/v2/api-keys`: add, replace, remove and test provider keys (never returning them).
 * Also the Claude subscription token and each provider's models.
 */
class ApiKeysController extends BaseController {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/api-keys',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'index' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save' ),
					'permission_callback' => array( $this, 'permission_check' ),
					'args'                => $this->args(),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/api-keys/models',
			array(
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'add_model' ),
					'permission_callback' => array( $this, 'permission_check' ),
					'args'                => $this->model_args() + array(
						'label' => array(
							'type'    => 'string',
							'default' => '',
						),
						'jobs'  => array(
							'type'     => 'array',
							'items'    => array(
								'type' => 'string',
								'enum' => AiModels::JOBS,
							),
							'required' => true,
						),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'remove_model' ),
					'permission_callback' => array( $this, 'permission_check' ),
					'args'                => $this->model_args(),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/api-keys/subscription',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'save_subscription' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => $this->token_args(),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/api-keys/subscription/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'test_subscription' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => $this->token_args(),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/api-keys/test',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'test' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => $this->args(),
			)
		);
	}

	/**
	 * Every provider, and whether it has a key.
	 *
	 * @return \WP_REST_Response
	 */
	public function index() {
		$providers = array();
		foreach ( ApiKeys::providers() as $id => $meta ) {
			$providers[] = array(
				'id'       => $id,
				'label'    => $meta['label'],
				'keys_url' => $meta['keys_url'],
				'uses'     => $meta['uses'],
				'has_key'  => ApiKeys::has( $id ),
				'hint'     => ApiKeys::hint( $id ),
				'models'   => AiModels::for_provider( $id ),
			);
		}

		return $this->respond(
			array(
				'providers'    => $providers,
				'subscription' => array(
					'binary'    => Subscription::binary(),
					'has_token' => Subscription::has_token(),
					'models'    => AiModels::for_provider( AiModels::SUBSCRIPTION ),
				),
			)
		);
	}

	/**
	 * Add a model by name.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function add_model( WP_REST_Request $request ) {
		$done = AiModels::add_custom( (string) $request['provider'], (string) $request['id'], (string) $request['label'], (array) $request['jobs'] );

		return is_wp_error( $done ) ? $done : $this->index();
	}

	/**
	 * Remove a model added by name.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function remove_model( WP_REST_Request $request ) {
		AiModels::remove_custom( (string) $request['provider'], (string) $request['id'] );

		return $this->index();
	}

	/**
	 * Store a provider's key; an empty one removes it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function save( WP_REST_Request $request ) {
		$result = ApiKeys::set( (string) $request['provider'], (string) $request['key'] );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->index();
	}

	/**
	 * Try a key — the one pasted, else the stored one.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function test( WP_REST_Request $request ) {
		$provider = (string) $request['provider'];
		$key      = (string) $request['key'];
		if ( '' === $key ) {
			$key = ApiKeys::get( $provider );
		}
		if ( '' === $key ) {
			return new WP_Error( 'pxlbsadminify_api_keys_none', __( 'Paste a key first.', 'adminify' ), array( 'status' => 400 ) );
		}

		$result = ApiKeys::test( $provider, $key );
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->respond(
			array(
				'ok'      => true,
				'message' => __( 'The key works.', 'adminify' ),
			)
		);
	}

	/**
	 * Store the subscription's setup-token; an empty one removes it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function save_subscription( WP_REST_Request $request ) {
		$result = Subscription::set_token( (string) $request['token'] );

		return is_wp_error( $result ) ? $result : $this->index();
	}

	/**
	 * One tiny turn over the subscription — the token pasted, else the stored one.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function test_subscription( WP_REST_Request $request ) {
		$binary = Subscription::binary();
		if ( '' === $binary ) {
			return new WP_Error( 'pxlbsadminify_api_keys_cli_missing', __( 'No Claude Code CLI found on this server.', 'adminify' ), array( 'status' => 409 ) );
		}

		$token  = (string) $request['token'];
		$result = ( new ClaudeCliClient( $binary, '', '' !== $token ? $token : Subscription::token() ) )->test();
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->respond(
			array(
				'ok'      => true,
				'message' => __( 'Connected, Claude replied over your subscription.', 'adminify' ),
			)
		);
	}

	/**
	 * A provider (or the subscription) and a model's name.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function model_args(): array {
		return array(
			'provider' => array(
				'required' => true,
				'type'     => 'string',
				'enum'     => array_merge( array( AiModels::SUBSCRIPTION ), array_keys( ApiKeys::providers() ) ),
			),
			'id'       => array(
				'required' => true,
				'type'     => 'string',
			),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function token_args(): array {
		return array(
			'token' => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn ( $token ) => trim( sanitize_text_field( (string) $token ) ),
			),
		);
	}

	/**
	 * @return array<string, array<string, mixed>>
	 */
	private function args(): array {
		return array(
			'provider' => array(
				'required' => true,
				'type'     => 'string',
				'enum'     => array_keys( ApiKeys::providers() ),
			),
			'key'      => array(
				'type'              => 'string',
				'default'           => '',
				'sanitize_callback' => static fn ( $key ) => trim( sanitize_text_field( (string) $key ) ),
			),
		);
	}
}
