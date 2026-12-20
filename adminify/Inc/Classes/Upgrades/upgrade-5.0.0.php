<?php
/**
 * 5.0.0: move v4 settings into v5's storage via LegacyMigration, which runs once.
 * Included on plugins_loaded, before modules and translations are ready, so it waits for init.
 *
 * @package PXLBSAdminify
 * @since 5.0.0
 */

// no direct access allowed
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

add_action( 'init', array( '\PXLBSAdminify\Inc\Admin\API\Services\Transfer\LegacyMigration', 'run' ), 20 );
