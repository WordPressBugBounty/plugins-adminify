<?php
/**
 * UI Builder canvas: a draft theme's shell CSS, as a real screen would print it.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilderModule;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Compiler;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Runtime\Shell;
use PXLBSAdminify\Inc\Classes\AdminFooterText;
use WP_REST_Request;

/**
 * POST adminify/v2/ui-builder/preview-css: the CSS and boot data the canvas draws the real shell with.
 */
class PreviewController extends BuilderController {

	/**
	 * The module that prints the shell's CSS.
	 *
	 * @var AdminUiBuilderModule
	 */
	private $module;

	/**
	 * Keep the module for its CSS.
	 *
	 * @param AdminUiBuilderModule $module The module that prints the shell's CSS.
	 */
	public function __construct( AdminUiBuilderModule $module ) {
		parent::__construct();
		$this->module = $module;
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		register_rest_route(
			$this->namespace(),
			'/ui-builder/preview-css',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'preview_css' ),
				'permission_callback' => array( $this, 'permission_check' ),
				'args'                => array(
					'draft' => array(
						'required' => true,
						'type'     => 'object',
					),
				),
			)
		);
	}

	/**
	 * The draft compiled and applied through Runtime\Shell's filters, so this request's
	 * settings are the draft's; then the same CSS Concerns\Shell prints. Compile sanitises it.
	 *
	 * @param WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public function preview_css( WP_REST_Request $request ) {
		$compiled = Compiler::compile( array( 'published' => (array) $request->get_param( 'draft' ) ) );
		new Shell( $compiled );

		/** This filter is documented in Inc/Admin/Modules/Admin/AdminUiBuilder/Concerns/Shell.php */
		$css = (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_css', $this->module->preset_css() );

		return rest_ensure_response(
			array(
				'css'    => wp_strip_all_tags( $this->module->brand_tokens_css() . $css ),
				'boot'   => $this->module->shell_boot(),
				// White Label's footer: credit on the left, diagnostics on the right.
				'footer' => AdminFooterText::html(),
			)
		);
	}
}
