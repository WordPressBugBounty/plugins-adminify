<?php
/**
 * UI Builder widgets REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Pro;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\FieldTypes;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\WpDashboard;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Renderer;
use WP_Error;
use WP_REST_Request;

/**
 * adminify/v2/ui-builder: GET /widgets (the registry) and POST /widgets/render (one widget's preview).
 * Widget definitions are the Registry's; turning them into HTML is the Renderer's.
 */
class WidgetsController extends BuilderController {

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$permission = array( $this, 'permission_check' );

		register_rest_route(
			$this->namespace(),
			'/ui-builder/widgets',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'list_widgets' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$this->namespace(),
			'/ui-builder/widgets/defaults',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'default_dashboard' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$this->namespace(),
			'/ui-builder/widgets/render',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'render_widget' ),
				'permission_callback' => $permission,
			)
		);
	}

	/**
	 * The Dashboard this site has now, as widget nodes — what a theme with no
	 * dashboard of its own opens on, for the builder to put back on request.
	 *
	 * @return \WP_REST_Response|\WP_Error
	 */
	public function default_dashboard() {
		return $this->respond( array( 'children' => WpDashboard::seed() ) );
	}

	/**
	 * Categories and every widget, with the schema of its settings.
	 * `render` and `capability` are the server's business and are left out.
	 */
	public function list_widgets() {
		$categories = array();
		foreach ( Registry::categories() as $id => $label ) {
			$categories[] = array(
				'id'    => (string) $id,
				'label' => (string) $label,
			);
		}

		$widgets = array();
		foreach ( Registry::instance()->all() as $type => $widget ) {
			$defaults = array();
			foreach ( $widget['fields'] as $key => $field ) {
				$defaults[ $key ] = $field['default'];
			}

			$widgets[] = array(
				'type'         => (string) $type,
				'title'        => $widget['title'],
				'description'  => $widget['description'],
				'category'     => $widget['category'],
				'icon'         => $widget['icon'],
				'source'       => $widget['source'],
				'pro'          => $widget['pro'],
				'locked'       => $this->locked( $widget ),
				'container'    => $widget['container'],
				'child_meta'   => $this->fields( $widget['child_meta'] ),
				'default_span' => $widget['default_span'],
				// An object even when empty, so the client can spread it.
				'defaults'     => (object) $defaults,
				'fields'       => $this->fields( $widget['fields'] ),
			);
		}

		return $this->respond(
			array(
				'categories' => $categories,
				'widgets'    => $widgets,
			)
		);
	}

	/**
	 * Render one widget with the settings being edited.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function render_widget( WP_REST_Request $request ) {
		$body   = (array) $request->get_json_params();
		$type   = isset( $body['type'] ) && is_string( $body['type'] ) ? $body['type'] : '';
		$widget = Registry::instance()->get( $type );

		if ( ! $widget ) {
			return new WP_Error( 'rest_not_found', __( 'Widget not found.', 'adminify' ), array( 'status' => 404 ) );
		}

		if ( $this->locked( $widget ) ) {
			return new WP_Error( 'pxlbsadminify_widget_locked', __( 'This widget needs Adminify Pro.', 'adminify' ), array( 'status' => 403 ) );
		}

		if ( ! current_user_can( $widget['capability'] ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You cannot see this widget.', 'adminify' ), array( 'status' => 403 ) );
		}

		// A container's output is its children's; there are none to give it here.
		if ( $widget['container'] ) {
			return new WP_Error( 'rest_invalid_param', __( 'A container widget cannot be rendered on its own.', 'adminify' ), array( 'status' => 400 ) );
		}

		$settings = Registry::instance()->settings( $type, $body['settings'] ?? array() );
		$ctx      = array(
			'theme_id'      => 0,
			'theme_version' => 0,
			'frame'         => 'dashboard',
			'widget_id'     => 'preview',
			'span'          => $widget['default_span'],
			'user'          => wp_get_current_user(),
			'preview'       => true,
		);

		// The same render a frame gets: filters, the callback, wp_kses.
		try {
			$html = Renderer::output( $type, $settings, $ctx );
		} catch ( \Throwable $error ) {
			return new WP_Error( 'pxlbsadminify_widget_failed', __( 'The widget could not be rendered.', 'adminify' ), array( 'status' => 500 ) );
		}

		return $this->respond( array( 'html' => $html ) );
	}

	/**
	 * Whether a widget is Pro on a site without Pro.
	 *
	 * @param array<string, mixed> $widget Widget definition.
	 * @return bool
	 */
	private function locked( array $widget ): bool {
		return $widget['pro'] && ! Pro::is_active();
	}

	/**
	 * Fields as an ordered list, so the client keeps the order they were
	 * declared in. Options given as a callable are resolved.
	 *
	 * @param array<string, array<string, mixed>> $fields Key => field, as the registry holds them.
	 * @return array<int, array<string, mixed>>
	 */
	private function fields( array $fields ): array {
		$out = array();

		foreach ( $fields as $key => $field ) {
			if ( isset( $field['options'] ) ) {
				$options = array();
				foreach ( FieldTypes::options( $field ) as $value => $label ) {
					$options[] = array(
						'value' => (string) $value,
						'label' => $label,
					);
				}
				$field['options'] = $options;
			}

			$out[] = array_merge( array( 'key' => (string) $key ), $field );
		}

		return $out;
	}
}
