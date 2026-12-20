<?php
/**
 * Inline Editing module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\InlineEdit
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\InlineEdit;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Inline Editing, wholly Pro: title, author and terms edited on the posts list.
 * `boot()` is empty on purpose; InlineEditPro attaches the behaviour on licensed sites.
 */
class InlineEdit extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists the post types it would pick from.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
