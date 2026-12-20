<?php
/**
 * Module management REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Controllers
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Controllers;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\ModuleLoader;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;
use WP_REST_Request;

/**
 * GET /adminify/v2/modules, POST /adminify/v2/modules/(?P<id>...),
 * GET|POST /adminify/v2/modules/(?P<id>...)/settings
 */
class ModuleController extends BaseController {

	/**
	 * Catalog, categories and toggles all live in ModulesManager — this
	 * controller only exposes them over REST.
	 *
	 * @var ModulesManager
	 */
	private $modules;

	public function __construct( ModulesManager $modules ) {
		parent::__construct();
		$this->modules = $modules;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/modules',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'get_modules' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		// Many modules in one request and one write — "Enable all". Toggling
		// them one request each races: every request rewrites the whole state.
		register_rest_route(
			$this->namespace(),
			'/modules/bulk',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'toggle_modules' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'ids'     => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'string' ),
					),
					'enabled' => array(
						'type'     => 'boolean',
						'required' => true,
					),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/modules/(?P<id>[a-z0-9_\-]+/[a-z0-9\-]+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'toggle_module' ),
				'permission_callback' => array( $this, 'permission_check' ),
			)
		);

		// One pair of routes serves every module's settings, declared in settings_defaults().
		register_rest_route(
			$this->namespace(),
			'/modules/(?P<id>[a-z0-9_\-]+/[a-z0-9\-]+)/settings',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_settings' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'save_settings' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'reset_settings' ),
					'permission_callback' => array( $this, 'permission_check' ),
				),
			)
		);
	}

	/**
	 * A module's stored settings, plus the lists its fields choose from.
	 * Options are built here, not localized, so they cost nothing until a panel is opened.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function get_settings( WP_REST_Request $request ) {
		$module = $this->settings_module( $request->get_param( 'id' ) );

		if ( is_wp_error( $module ) ) {
			return $module;
		}

		return $this->respond(
			array(
				'settings' => $module->settings(),
				'options'  => SettingsOptions::collect( $module->settings_option_keys() ),
			)
		);
	}

	/**
	 * Write the declared fields a request carries, and answer with the result.
	 * A partial body is a partial update, so two screens editing different fields cannot clash.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function save_settings( WP_REST_Request $request ) {
		$module = $this->settings_module( $request->get_param( 'id' ) );

		if ( is_wp_error( $module ) ) {
			return $module;
		}

		$body     = (array) $request->get_json_params();
		$settings = $module->settings();

		foreach ( $module->settings_schema() as $key => $default ) {
			if ( array_key_exists( $key, $body ) ) {
				$clean            = $module->clean_setting( (string) $key, $body[ $key ] );
				$settings[ $key ] = null !== $clean ? $clean : self::cast_like( $default, $body[ $key ] );
			}
		}

		$saved = $this->modules->save_module_data( $module->id(), $settings );

		if ( is_wp_error( $saved ) ) {
			return $saved;
		}

		return $this->respond( $settings );
	}

	/**
	 * Put a module's settings back to its defaults: the stored values are
	 * deleted, so every field — Pro ones included — reads its default again.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function reset_settings( WP_REST_Request $request ) {
		$module = $this->settings_module( $request->get_param( 'id' ) );

		if ( is_wp_error( $module ) ) {
			return $module;
		}

		$this->modules->delete_module_data( $module->id() );

		return $this->respond( $module->settings() );
	}

	/**
	 * The booted module behind an id, or a 404 when it is off or unknown.
	 *
	 * @param string $id Module id.
	 * @return \PXLBSAdminify\Inc\Admin\Modules\BaseModule|\WP_Error
	 */
	private function settings_module( $id ) {
		$module = ModuleLoader::instance()->get( (string) $id );

		if ( ! $module ) {
			return new \WP_Error( 'rest_not_found', __( 'Unknown or inactive module.', 'adminify' ), array( 'status' => 404 ) );
		}

		if ( ! $module->settings_schema() ) {
			return new \WP_Error( 'rest_not_found', __( 'This module has no settings.', 'adminify' ), array( 'status' => 404 ) );
		}

		return $module;
	}

	/**
	 * Coerce an incoming value to the type of the field's default (repeater rows one level deep).
	 * Anything that does not fit falls back to the default.
	 *
	 * @param mixed $default Declared default.
	 * @param mixed $value   Value from the request.
	 * @return mixed
	 */
	public static function cast_like( $default, $value ) {
		if ( is_bool( $default ) ) {
			return (bool) $value;
		}

		if ( is_int( $default ) ) {
			return is_numeric( $value ) ? (int) $value : $default;
		}

		if ( is_float( $default ) ) {
			return is_numeric( $value ) ? (float) $value : $default;
		}

		if ( is_array( $default ) ) {
			if ( ! is_array( $value ) ) {
				return $default;
			}

			$clean = array();
			foreach ( $value as $key => $item ) {
				if ( is_scalar( $item ) ) {
					$clean[ sanitize_key( (string) $key ) ] = sanitize_text_field( (string) $item );
				} elseif ( is_array( $item ) ) {
					// A list of records — a repeater's rows. One level only: a
					// record's own values must be scalars.
					$record = array();
					foreach ( $item as $field => $field_value ) {
						if ( is_scalar( $field_value ) ) {
							$record[ sanitize_key( (string) $field ) ] = sanitize_text_field( (string) $field_value );
						}
					}
					$clean[ sanitize_key( (string) $key ) ] = $record;
				}
			}

			return $clean;
		}

		return is_scalar( $value ) ? sanitize_text_field( (string) $value ) : $default;
	}

	/**
	 * Every module with its state, grouped by category slug.
	 * Empty categories stay as empty arrays so the rail can show a zero count.
	 */
	public function get_modules() {
		return $this->respond( $this->modules->get_by_category() );
	}

	/**
	 * Activate or deactivate several modules.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response
	 */
	public function toggle_modules( WP_REST_Request $request ) {
		return $this->respond(
			$this->modules->set_enabled_many( (array) $request->get_param( 'ids' ), (bool) $request->get_param( 'enabled' ) )
		);
	}

	/**
	 * Activate or deactivate a module.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function toggle_module( WP_REST_Request $request ) {
		$body   = $request->get_json_params();
		$result = $this->modules->set_enabled(
			$request->get_param( 'id' ),
			! empty( $body['enabled'] )
		);

		// set_enabled() validates the id and returns why it refused.
		if ( is_wp_error( $result ) ) {
			return $result;
		}

		return $this->respond( $result );
	}
}
