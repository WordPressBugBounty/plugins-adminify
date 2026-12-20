<?php
/**
 * WooCommerce widgets.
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
 * Adminify's WooCommerce widgets (store figures, latest reviews), registered only with Woo active.
 * Woo's own boxes register on `admin_init`, so cannot render over REST; these query it directly.
 */
final class Woo {

	/** Orders that count as money taken. */
	const PAID = array( 'wc-processing', 'wc-completed' );

	/**
	 * Whether WooCommerce is installed and running.
	 * Checks the class WooCommerce itself checks for, which only exists once the plugin has loaded.
	 *
	 * @return bool
	 */
	public static function active(): bool {
		return class_exists( 'WooCommerce' ) && function_exists( 'wc_get_orders' );
	}

	/**
	 * Hooked from BuiltIn::register().
	 *
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		if ( ! self::active() ) {
			return;
		}

		$registry->register(
			'adminify/woo-status',
			array(
				'title'        => __( 'Store Status', 'adminify' ),
				'description'  => __( 'Sales this month, orders waiting, and stock that needs attention.', 'adminify' ),
				'category'     => 'woocommerce',
				'icon'         => 'store',
				'source'       => 'WooCommerce',
				'capability'   => 'view_woocommerce_reports',
				'default_span' => 4,
				// These are several queries; a few minutes old is fine for a figure
				// that is glanced at.
				'cache'        => 300,
				'fields'       => array(
					'show_sales' => array(
						'type'    => 'toggle',
						'label'   => __( 'Sales this month', 'adminify' ),
						'default' => true,
					),
					'show_orders' => array(
						'type'    => 'toggle',
						'label'   => __( 'Orders waiting', 'adminify' ),
						'default' => true,
					),
					'show_stock' => array(
						'type'    => 'toggle',
						'label'   => __( 'Stock warnings', 'adminify' ),
						'default' => true,
					),
				),
				'render'       => array( self::class, 'status' ),
			)
		);

		$registry->register(
			'adminify/woo-reviews',
			array(
				'title'        => __( 'Recent Reviews', 'adminify' ),
				'description'  => __( 'The latest product reviews customers have left.', 'adminify' ),
				'category'     => 'woocommerce',
				'icon'         => 'star',
				'source'       => 'WooCommerce',
				'capability'   => 'moderate_comments',
				'default_span' => 4,
				'cache'        => 300,
				'fields'       => array(
					'limit' => array(
						'type'    => 'number',
						'label'   => __( 'Number of reviews', 'adminify' ),
						'default' => 5,
						'min'     => 1,
						'max'     => 20,
					),
				),
				'render'       => array( self::class, 'reviews' ),
			)
		);
	}

	/**
	 * The store's standing figures.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function status( array $settings, array $ctx ): string {
		unset( $ctx );

		if ( ! self::active() ) {
			return '';
		}

		$rows = '';

		if ( ! empty( $settings['show_sales'] ) ) {
			$rows .= self::row(
				__( 'Net sales this month', 'adminify' ),
				wp_strip_all_tags( (string) wc_price( self::sales_this_month() ) )
			);
		}

		if ( ! empty( $settings['show_orders'] ) ) {
			$rows .= self::row(
				__( 'Awaiting processing', 'adminify' ),
				(string) self::order_count( 'wc-processing' )
			);
			$rows .= self::row(
				__( 'On hold', 'adminify' ),
				(string) self::order_count( 'wc-on-hold' )
			);
		}

		if ( ! empty( $settings['show_stock'] ) ) {
			$rows .= self::row(
				__( 'Out of stock', 'adminify' ),
				(string) self::out_of_stock()
			);
		}

		return BuiltIn::wrap(
			'woo-status',
			'' === $rows
				? BuiltIn::note( __( 'Nothing selected to show.', 'adminify' ) )
				: '<ul class="pxlbsadminify-woo-status__list">' . $rows . '</ul>'
		);
	}

	/**
	 * The latest approved product reviews.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function reviews( array $settings, array $ctx ): string {
		unset( $ctx );

		if ( ! self::active() ) {
			return '';
		}

		$comments = get_comments(
			array(
				'number'      => max( 1, min( 20, (int) $settings['limit'] ) ),
				'status'      => 'approve',
				'post_status' => 'publish',
				'post_type'   => 'product',
			)
		);

		$items = '';
		foreach ( (array) $comments as $comment ) {
			if ( ! $comment instanceof \WP_Comment ) {
				continue;
			}

			$rating = (int) get_comment_meta( $comment->comment_ID, 'rating', true );

			$items .= sprintf(
				'<li class="pxlbsadminify-woo-reviews__item"><a href="%1$s">%2$s</a>%3$s<span class="pxlbsadminify-woo-reviews__by">%4$s</span></li>',
				esc_url( (string) get_permalink( $comment->comment_post_ID ) ),
				esc_html( (string) get_the_title( $comment->comment_post_ID ) ),
				$rating > 0
					? '<span class="pxlbsadminify-woo-reviews__rating">' . esc_html( str_repeat( '★', min( 5, $rating ) ) ) . '</span>'
					: '',
				esc_html(
					sprintf(
						/* translators: %s: reviewer name. */
						__( 'by %s', 'adminify' ),
						$comment->comment_author
					)
				)
			);
		}

		return BuiltIn::wrap(
			'woo-reviews',
			'' === $items
				? BuiltIn::note( __( 'No product reviews yet.', 'adminify' ) )
				: '<ul class="pxlbsadminify-woo-reviews__list">' . $items . '</ul>'
		);
	}

	/**
	 * One label-and-figure line.
	 *
	 * @param string $label Label, unescaped.
	 * @param string $value Figure, unescaped.
	 * @return string
	 */
	private static function row( string $label, string $value ): string {
		return sprintf(
			'<li class="pxlbsadminify-woo-status__row"><span>%1$s</span><strong>%2$s</strong></li>',
			esc_html( $label ),
			esc_html( $value )
		);
	}

	/**
	 * Net sales since the first of this month, in the store's currency.
	 *
	 * @return float
	 */
	private static function sales_this_month(): float {
		$orders = wc_get_orders(
			array(
				'limit'        => -1,
				'status'       => self::PAID,
				'date_created' => '>=' . gmdate( 'Y-m-01' ),
				'return'       => 'objects',
			)
		);

		$total = 0.0;
		foreach ( (array) $orders as $order ) {
			if ( $order instanceof \WC_Order ) {
				$total += (float) $order->get_total() - (float) $order->get_total_refunded();
			}
		}

		return $total;
	}

	/**
	 * How many orders sit in one status.
	 *
	 * @param string $status A `wc-` prefixed status.
	 * @return int
	 */
	private static function order_count( string $status ): int {
		if ( function_exists( 'wc_orders_count' ) ) {
			return (int) wc_orders_count( str_replace( 'wc-', '', $status ) );
		}

		return count(
			(array) wc_get_orders(
				array(
					'limit'  => -1,
					'status' => $status,
					'return' => 'ids',
				)
			)
		);
	}

	/**
	 * How many products are out of stock.
	 *
	 * @return int
	 */
	private static function out_of_stock(): int {
		if ( ! function_exists( 'wc_get_products' ) ) {
			return 0;
		}

		return count(
			(array) wc_get_products(
				array(
					'limit'        => -1,
					'status'       => 'publish',
					'stock_status' => 'outofstock',
					'return'       => 'ids',
				)
			)
		);
	}
}
