<?php
/**
 * Disable XML-RPC module.
 *
 * Metadata lives in module.json; ModuleRegistry never loads this file while the module is off.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\DisableXmlRpc
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\DisableXmlRpc;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Disable XML-RPC.
 */
class DisableXmlRpc extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is on, once WordPress is ready for hooks.
	 */
	public function boot(): void {
		add_filter( 'wp_xmlrpc_server_class', array( $this, 'block_xmlrpc' ) );
	}

	/**
	 * Answer every xmlrpc.php request with a 403 before the server is built.
	 *
	 * @return void
	 */
	public function block_xmlrpc() {
		status_header( 403 );
		exit;
	}
}
