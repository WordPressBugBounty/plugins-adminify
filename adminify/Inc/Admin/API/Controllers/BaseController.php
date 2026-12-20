<?php
/**
 * Base REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Middleware\AuthMiddleware;
use PXLBSAdminify\Inc\Admin\API\Validators\InputValidator;
use WP_Error;
use WP_REST_Request;

/**
 * Shared permission + response helpers for the adminify/v2 controllers.
 */
abstract class BaseController {

	/** REST namespace every panel route lives under. */
	const REST_NAMESPACE = 'adminify/v2';

	/**
	 * Auth middleware.
	 *
	 * @var AuthMiddleware
	 */
	protected $auth;

	/**
	 * Validator.
	 *
	 * @var InputValidator
	 */
	protected $validator;

	public function __construct() {
		$this->auth      = new AuthMiddleware();
		$this->validator = new InputValidator();
	}

	/** REST namespace. */
	protected function namespace(): string {
		return self::REST_NAMESPACE;
	}

	/**
	 * Permission callback delegating to the auth middleware.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return true|WP_Error
	 */
	public function permission_check( WP_REST_Request $request ) {
		return $this->auth->check( $request );
	}

	/**
	 * Build a response.
	 * The payload is returned as-is, with no envelope: the panel's api<T>() expects the raw body.
	 *
	 * @param mixed $data Payload.
	 * @return \WP_REST_Response
	 */
	protected function respond( $data ) {
		return rest_ensure_response( $data );
	}

	/** Register this controller's routes. */
	abstract public function register_routes(): void;
}
