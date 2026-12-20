<?php
/**
 * Widgets an agency fills in for its client.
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
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Renderer;

/**
 * Video / tutorial, Support contact, RSS / news and
 * HTML / shortcode.
 */
final class Client {

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		$title = array(
			'type'  => 'text',
			'label' => __( 'Title', 'adminify' ),
		);

		$registry->register(
			'adminify/video',
			array(
				'title'       => __( 'Video / Tutorial', 'adminify' ),
				'description' => __( 'An embedded video from a link.', 'adminify' ),
				'icon'        => 'video',
				'fields'      => array(
					'title' => $title,
					'url'   => array(
						'type'  => 'url',
						'label' => __( 'Video URL', 'adminify' ),
						'help'  => __( 'YouTube, Vimeo or any other provider WordPress can embed.', 'adminify' ),
					),
				),
				'render'      => array( self::class, 'video' ),
			)
		);

		$registry->register(
			'adminify/support',
			array(
				'title'       => __( 'Support Contact', 'adminify' ),
				'description' => __( 'Who to ask for help, and how.', 'adminify' ),
				'icon'        => 'life-buoy',
				'fields'      => array(
					'name'  => array(
						'type'  => 'text',
						'label' => __( 'Name', 'adminify' ),
					),
					'email' => array(
						'type'  => 'text',
						'label' => __( 'Email', 'adminify' ),
					),
					'phone' => array(
						'type'  => 'text',
						'label' => __( 'Phone', 'adminify' ),
					),
					'url'   => array(
						'type'  => 'url',
						'label' => __( 'Help site', 'adminify' ),
					),
				),
				'render'      => array( self::class, 'support' ),
			)
		);

		$registry->register(
			'adminify/rss',
			array(
				'title'       => __( 'RSS / News', 'adminify' ),
				'description' => __( 'The latest items of a feed.', 'adminify' ),
				'icon'        => 'rss',
				'cache'       => HOUR_IN_SECONDS,
				'fields'      => array(
					'url'   => array(
						'type'  => 'url',
						'label' => __( 'Feed URL', 'adminify' ),
					),
					'limit' => array(
						'type'    => 'number',
						'label'   => __( 'Number of items', 'adminify' ),
						'default' => 5,
						'min'     => 1,
						'max'     => 10,
					),
				),
				'render'      => array( self::class, 'rss' ),
			)
		);

		$registry->register(
			'adminify/html',
			array(
				'title'       => __( 'HTML / Shortcode', 'adminify' ),
				'description' => __( 'Your own markup, or a shortcode.', 'adminify' ),
				'icon'        => 'code',
				'fields'      => array(
					'content' => array(
						'type'  => 'code',
						'label' => __( 'HTML or shortcode', 'adminify' ),
					),
				),
				'render'      => array( self::class, 'html' ),
			)
		);
	}

	/**
	 * Video: the provider's embed, or a link when WordPress cannot embed the URL.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function video( array $settings, array $ctx ): string {
		$url  = (string) $settings['url'];
		// The canvas's card already names it (as BuiltIn::card()).
		$html = BuiltIn::title( empty( $ctx['preview'] ) ? (string) $settings['title'] : '' );

		if ( '' === $url ) {
			return BuiltIn::wrap( 'video', $html . BuiltIn::note( __( 'Add a video URL.', 'adminify' ) ) );
		}

		// The embed is the provider's own markup, fetched and filtered by WordPress.
		$embed = wp_oembed_get( $url );
		$html .= $embed
			? '<div class="pxlbsadminify-video__embed">' . $embed . '</div>'
			: '<a class="pxlbsadminify-video__link" href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a>';

		return BuiltIn::wrap( 'video', $html );
	}

	/**
	 * Support contact: a name and the ways to reach them.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function support( array $settings, array $ctx ): string {
		$email = (string) $settings['email'];
		$phone = (string) $settings['phone'];
		$url   = (string) $settings['url'];
		$items = '';

		if ( is_email( $email ) ) {
			$items .= '<li><a href="' . esc_url( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a></li>';
		}
		if ( '' !== $phone ) {
			$items .= '<li><a href="' . esc_url( 'tel:' . preg_replace( '/[^0-9+]/', '', $phone ) ) . '">' . esc_html( $phone ) . '</a></li>';
		}
		if ( '' !== $url ) {
			$items .= '<li><a href="' . esc_url( $url ) . '" target="_blank" rel="noopener noreferrer">' . esc_html( $url ) . '</a></li>';
		}

		return BuiltIn::wrap(
			'support',
			// Who to contact, not the card's title: the card is headed "Support contact" (Renderer::headed()).
			( '' === trim( (string) $settings['name'] ) ? '' : '<p class="pxlbsadminify-support__name">' . esc_html( (string) $settings['name'] ) . '</p>' )
			. ( '' === $items ? '' : '<ul class="pxlbsadminify-support__list">' . $items . '</ul>' )
		);
	}

	/**
	 * RSS: the newest items of a feed, as links. fetch_feed() keeps its own
	 * twelve-hour cache of the feed.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function rss( array $settings, array $ctx ): string {
		$url = (string) $settings['url'];
		if ( '' === $url ) {
			return BuiltIn::wrap( 'rss', BuiltIn::note( __( 'Add a feed URL.', 'adminify' ) ) );
		}

		$feed = fetch_feed( $url );
		if ( is_wp_error( $feed ) ) {
			return BuiltIn::wrap( 'rss', BuiltIn::note( __( 'The feed could not be read.', 'adminify' ) ) );
		}

		$items = '';
		foreach ( (array) $feed->get_items( 0, (int) $settings['limit'] ) as $item ) {
			$items .= sprintf(
				'<li class="pxlbsadminify-rss__item"><a href="%1$s" target="_blank" rel="noopener noreferrer">%2$s</a></li>',
				esc_url( (string) $item->get_permalink() ),
				esc_html( wp_strip_all_tags( html_entity_decode( (string) $item->get_title(), ENT_QUOTES, 'UTF-8' ) ) )
			);
		}

		return BuiltIn::wrap(
			'rss',
			'' === $items ? BuiltIn::note( __( 'The feed has no items.', 'adminify' ) ) : '<ul class="pxlbsadminify-rss__list">' . $items . '</ul>'
		);
	}

	/**
	 * HTML: the markup WordPress allows in a post, with shortcodes run.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function html( array $settings, array $ctx ): string {
		return BuiltIn::wrap( 'html', do_shortcode( wp_kses( (string) $settings['content'], Renderer::allowed_html( 'adminify/html' ) ) ) );
	}
}
