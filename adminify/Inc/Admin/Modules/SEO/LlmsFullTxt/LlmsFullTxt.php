<?php
/**
 * LLMs-full.txt module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\SEO\LlmsFullTxt
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\SEO\LlmsFullTxt;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * /llms-full.txt, wholly Pro: the site's writing in one file for AI assistants.
 * `boot()` is empty on purpose; LlmsFullTxtPro attaches the behaviour on licensed sites.
 */
class LlmsFullTxt extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array(
			SettingsOptions::POST_TYPES,
			SettingsOptions::CUSTOM => array(
				'llmsFullUrl' => self::url(),
				'fileExists'  => file_exists( ABSPATH . 'llms-full.txt' ),
			),
		);
	}

	/**
	 * The file's address.
	 *
	 * @return string
	 */
	public static function url(): string {
		return home_url( '/llms-full.txt' );
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/seo/llms_full_txt/clean_setting', null, $key, $value );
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
	 * Drops the built file (LlmsFullTxtPro::CACHE), so turning it back on starts fresh.
	 */
	public function on_disable(): void {
		delete_transient( 'pxlbsadminify_llms_full_txt' );
	}
}
