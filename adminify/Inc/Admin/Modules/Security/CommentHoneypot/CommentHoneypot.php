<?php
/**
 * Comment Spam Honeypot module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\CommentHoneypot
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\CommentHoneypot;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Comment Spam Honeypot, wholly Pro.
 * `boot()` is empty on purpose; CommentHoneypotPro attaches the behaviour on licensed sites.
 */
class CommentHoneypot extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
