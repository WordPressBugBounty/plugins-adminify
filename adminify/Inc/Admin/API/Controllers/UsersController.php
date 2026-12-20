<?php
/**
 * User search REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_REST_Request;

/**
 * GET /adminify/v2/users?search=: users for any roles-or-users field
 * (@shared/components/RoleUserSelect). Each field stores them in its own form.
 */
class UsersController extends BaseController {

	/** Characters typed before a search, as the field asks. */
	const SEARCH_MIN = 3;

	/** Most matches one search returns. */
	const SEARCH_LIMIT = 20;

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/users',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'search' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'search' => array(
						'type'              => 'string',
						'default'           => '',
						'sanitize_callback' => 'sanitize_text_field',
					),
				),
			)
		);
	}

	/**
	 * Matches on login, email or name; nothing under SEARCH_MIN characters.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function search( WP_REST_Request $request ) {
		$search = trim( (string) $request['search'] );
		if ( strlen( $search ) < self::SEARCH_MIN ) {
			return rest_ensure_response( array() );
		}

		return rest_ensure_response(
			self::rows(
				array(
					'search'         => '*' . $search . '*',
					'search_columns' => array( 'user_login', 'user_email', 'display_name' ),
					'number'         => self::SEARCH_LIMIT,
					'orderby'        => 'display_name',
				)
			)
		);
	}

	/**
	 * Users as the fields list them.
	 *
	 * @param array $args get_users() arguments.
	 * @return array<int, array{id: int, login: string, label: string}>
	 */
	public static function rows( array $args ): array {
		$rows = array();
		foreach ( get_users( $args + array( 'fields' => array( 'ID', 'user_login', 'display_name' ) ) ) as $user ) {
			$rows[] = array(
				'id'    => (int) $user->ID,
				'login' => (string) $user->user_login,
				'label' => sprintf( '%s (%s)', $user->display_name, $user->user_login ),
			);
		}

		return $rows;
	}
}
