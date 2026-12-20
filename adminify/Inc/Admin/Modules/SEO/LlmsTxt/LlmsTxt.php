<?php
/**
 * LLMs.txt module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\LlmsTxt
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\LlmsTxt;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * /llms.txt, wholly Pro: a Markdown map of the site for AI assistants.
 * `boot()` is empty on purpose; LlmsTxtPro attaches the behaviour on licensed sites.
 */
class LlmsTxt extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array(
			SettingsOptions::POST_TYPES,
			SettingsOptions::TAXONOMIES,
			SettingsOptions::CUSTOM => array(
				'llmsUrl'    => self::url(),
				'fileExists' => file_exists( ABSPATH . 'llms.txt' ),
			),
		);
	}

	/**
	 * The file's address.
	 *
	 * @return string
	 */
	public static function url(): string {
		return home_url( '/llms.txt' );
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/seo/llms_txt/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}

	/**
	 * {@inheritDoc}
	 * Drops the built file (LlmsTxtPro::CACHE), so turning it back on starts fresh.
	 */
	public function on_disable(): void {
		delete_transient( 'pxlbsadminify_llms_txt' );
	}
}
