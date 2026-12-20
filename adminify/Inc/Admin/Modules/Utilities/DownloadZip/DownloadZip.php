<?php
/**
 * Download as ZIP module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Utilities\DownloadZip
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Utilities\DownloadZip;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Download as ZIP, wholly Pro: a plugin, theme or media selection as one archive.
 * `boot()` is empty on purpose; DownloadZipPro attaches the behaviour on licensed sites.
 */
class DownloadZip extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * The locked panel still lists where it would be offered.
	 */
	public function settings_options(): array {
		return array(
			SettingsOptions::CUSTOM => array(
				'where'  => $this->offered(),
				'canZip' => class_exists( 'ZipArchive' ),
			),
		);
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/utilities/download_zip/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}

	/**
	 * The screens it can be offered on, for the panel.
	 *
	 * @return array<int, array{slug:string, label:string, hint:string}>
	 */
	private function offered(): array {
		return array(
			array(
				'slug'  => 'plugins',
				'label' => esc_html__( 'Plugins', 'adminify' ),
				'hint'  => esc_html__( 'A link on each row, and a bulk action for several at once.', 'adminify' ),
			),
			array(
				'slug'  => 'themes',
				'label' => esc_html__( 'Themes', 'adminify' ),
				'hint'  => esc_html__( 'A button in the theme’s details panel.', 'adminify' ),
			),
			array(
				'slug'  => 'media',
				'label' => esc_html__( 'Media', 'adminify' ),
				'hint'  => esc_html__( 'A bulk action on the Media screen, for the files as they were uploaded.', 'adminify' ),
			),
		);
	}
}
