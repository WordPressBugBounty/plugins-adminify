<?php
/**
 * Module categories shown in the settings panel.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The category rail for the settings panel; modules themselves are declared in ModuleRegistry.
 */
class ModuleCatalog {

	/**
	 * Every category: slug => ['label' => …, 'folder' => …]; the stored slug is kept apart from the folder.
	 * Mirrors ModuleCategory in dev/admin/settings/api/modules.ts; "favorites" is computed by the panel.
	 *
	 * @return array
	 */
	private static function table() {
		return array(
			'admin'            => array(
				'label'  => __( 'Admin', 'adminify' ),
				'folder' => 'Admin',
			),
			'media'            => array(
				'label'  => __( 'Media', 'adminify' ),
				'folder' => 'Media',
			),
			'content'          => array(
				'label'  => __( 'Content', 'adminify' ),
				'folder' => 'Content',
			),
			'seo'              => array(
				'label'  => __( 'SEO', 'adminify' ),
				'folder' => 'SEO',
			),
			'productivity'     => array(
				'label'  => __( 'Productivity', 'adminify' ),
				'folder' => 'Productivity',
			),
			'security'         => array(
				'label'  => __( 'Security', 'adminify' ),
				'folder' => 'Security',
			),
			'performance'      => array(
				'label'  => __( 'Performance', 'adminify' ),
				'folder' => 'Performance',
			),
			'users_management' => array(
				'label'  => __( 'Users Management', 'adminify' ),
				'folder' => 'UsersManagement',
			),
			'developer'        => array(
				'label'  => __( 'Developer', 'adminify' ),
				'folder' => 'Developer',
			),
			'commerce'         => array(
				'label'  => __( 'Commerce', 'adminify' ),
				'folder' => 'Commerce',
			),
			// No modules yet — uncomment with the first one, together with its
			// lines in dev/admin/settings/lib/catalog.ts and dev/admin/shared/api/modules.ts.
			// 'database'         => array(
			// 'label'  => __( 'Database', 'adminify' ),
			// 'folder' => 'Database',
			// ),
			'utilities'        => array(
				'label'  => __( 'Utilities', 'adminify' ),
				'folder' => 'Utilities',
			),
		);
	}

	/**
	 * Category rail: slug => label.
	 *
	 * @return array
	 */
	public static function categories() {
		$labels = array();

		foreach ( self::table() as $slug => $category ) {
			$labels[ $slug ] = $category['label'];
		}

		return $labels;
	}

	/**
	 * The folder a category's modules live in, or '' for an unknown slug.
	 *
	 * @param string $slug Category slug.
	 * @return string
	 */
	public static function folder( $slug ) {
		$table = self::table();
		return isset( $table[ $slug ] ) ? $table[ $slug ]['folder'] : '';
	}
}
