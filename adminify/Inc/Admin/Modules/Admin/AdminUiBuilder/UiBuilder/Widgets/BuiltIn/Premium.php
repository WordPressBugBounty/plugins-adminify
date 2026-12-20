<?php
/**
 * Pro widgets.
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
 * Woo orders (with WooCommerce) and Analytics: registered so the library can show them locked.
 * Pro draws them (Pro/Modules/Admin/AdminUiBuilder/Widgets/Premium.php).
 */
final class Premium {

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		// Without WooCommerce there is nothing to list: no widget, so no empty WooCommerce group.
		if ( Woo::active() ) {
			$registry->register(
				'adminify/woo-orders',
				array(
					'title'       => __( 'Woo Orders', 'adminify' ),
					'description' => __( 'The latest WooCommerce orders.', 'adminify' ),
					'category'    => 'woocommerce',
					'source'      => 'WooCommerce',
					'icon'        => 'shopping-cart',
					'pro'         => true,
					'fields'      => array(
						'limit' => array(
							'type'    => 'number',
							'label'   => __( 'Number of orders', 'adminify' ),
							'default' => 5,
							'min'     => 1,
							'max'     => 20,
						),
					),
					'render'      => BuiltIn::pro( 'adminify/woo-orders' ),
				)
			);
		}

		$registry->register(
			'adminify/analytics',
			array(
				'title'       => __( 'Analytics', 'adminify' ),
				'description' => __( 'Visits over a chosen range.', 'adminify' ),
				'category'    => 'google-analytics',
				'icon'        => 'line-chart',
				'pro'         => true,
				'fields'      => array(
					'range' => array(
						'type'    => 'select',
						'label'   => __( 'Range', 'adminify' ),
						'default' => '30',
						'options' => array(
							'7'  => __( 'Last 7 days', 'adminify' ),
							'30' => __( 'Last 30 days', 'adminify' ),
							'90' => __( 'Last 90 days', 'adminify' ),
						),
					),
				),
				'render'      => BuiltIn::pro( 'adminify/analytics' ),
			)
		);
	}
}
