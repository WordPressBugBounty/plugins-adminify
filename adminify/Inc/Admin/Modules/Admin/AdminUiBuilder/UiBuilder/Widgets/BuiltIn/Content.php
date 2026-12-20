<?php
/**
 * A widget about what the site holds.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;

/**
 * Content report (Pro): registered here so the library shows it locked; Pro draws it (Widgets/ContentReport.php).
 */
final class Content {

	/** The same group as the other Dashboard boxes of ours. */
	const CATEGORY = Health::CATEGORY;

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		$title = __( 'Content Report', 'adminify' );

		$registry->register(
			'adminify/content-report',
			array(
				'title'        => $title,
				'description'  => __( 'How many posts, pages, media, comments, users and categories the site has, and where each of them stands.', 'adminify' ),
				'category'     => self::CATEGORY,
				'icon'         => 'clipboard-list',
				'pro'          => true,
				'capability'   => 'edit_posts',
				'default_span' => 6,
				'fields'       => array(
					'title'          => array(
						'type'        => 'text',
						'label'       => __( 'Title', 'adminify' ),
						'default'     => $title,
						'placeholder' => $title,
					),
					'show_statuses'  => array(
						'type'    => 'toggle',
						'label'   => __( 'Post status breakdown', 'adminify' ),
						'default' => true,
					),
					'show_types'     => array(
						'type'    => 'toggle',
						'label'   => __( 'Custom post types', 'adminify' ),
						'default' => true,
					),
					'show_comments'  => array(
						'type'    => 'toggle',
						'label'   => __( 'Comment status', 'adminify' ),
						'default' => true,
					),
				),
				'render'       => BuiltIn::pro( 'adminify/content-report' ),
			)
		);
	}
}
