<?php
/**
 * Categories & Tags for Pages module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\PageTaxonomies
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\PageTaxonomies;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Categories & Tags for Pages, wholly Pro.
 * `boot()` is empty on purpose; PageTaxonomiesPro attaches the behaviour on licensed sites.
 */
class PageTaxonomies extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists what it would pick from.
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
