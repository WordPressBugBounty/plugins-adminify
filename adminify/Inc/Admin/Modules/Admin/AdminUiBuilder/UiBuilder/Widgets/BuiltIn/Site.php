<?php
/**
 * Widgets about the site itself.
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
 * Welcome, Stats cards and Recent posts.
 */
final class Site {

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		$registry->register(
			'adminify/welcome',
			array(
				'title'       => __( 'Welcome', 'adminify' ),
				'description' => __( 'A greeting for whoever signs in.', 'adminify' ),
				'icon'        => 'hand',
				'fields'      => array(
					'heading'     => array(
						'type'    => 'text',
						'label'   => __( 'Heading', 'adminify' ),
						'default' => __( 'Welcome back', 'adminify' ),
					),
					'message'     => array(
						'type'  => 'textarea',
						'label' => __( 'Message', 'adminify' ),
					),
					'show_avatar' => array(
						'type'    => 'toggle',
						'label'   => __( 'Show avatar', 'adminify' ),
						'default' => true,
					),
				),
				'render'      => array( self::class, 'welcome' ),
			)
		);

		$registry->register(
			'adminify/stats',
			array(
				'title'        => __( 'Stats Cards', 'adminify' ),
				'description'  => __( 'One number about the site.', 'adminify' ),
				'icon'         => 'bar-chart-3',
				'default_span' => 3,
				'fields'       => array(
					'metric' => array(
						'type'    => 'select',
						'label'   => __( 'Metric', 'adminify' ),
						'default' => 'posts',
						'options' => array( self::class, 'metrics' ),
					),
					'label'  => array(
						'type'    => 'text',
						'label'   => __( 'Label', 'adminify' ),
						'default' => '',
						'help'    => __( 'Leave empty to use the metric\'s name.', 'adminify' ),
					),
				),
				'render'       => array( self::class, 'stats' ),
			)
		);

		$registry->register(
			'adminify/recent-posts',
			array(
				'title'       => __( 'Recent Posts', 'adminify' ),
				'description' => __( 'The latest published content.', 'adminify' ),
				'icon'        => 'pen-line',
				'fields'      => array(
					'post_type' => array(
						'type'    => 'select',
						'label'   => __( 'Post type', 'adminify' ),
						'default' => 'post',
						'options' => array( self::class, 'post_types' ),
					),
					'limit'     => array(
						'type'    => 'number',
						'label'   => __( 'Number of posts', 'adminify' ),
						'default' => 5,
						'min'     => 1,
						'max'     => 20,
					),
					'show_date' => array(
						'type'    => 'toggle',
						'label'   => __( 'Show date', 'adminify' ),
						'default' => true,
					),
					'show_author'   => array(
						'type'    => 'toggle',
						'label'   => __( 'Show author', 'adminify' ),
						'default' => false,
					),
					'show_terms'    => array(
						'type'    => 'toggle',
						'label'   => __( 'Show categories', 'adminify' ),
						'default' => false,
					),
					'show_comments' => array(
						'type'    => 'toggle',
						'label'   => __( 'Show comment count', 'adminify' ),
						'default' => false,
					),
					'show_image'    => array(
						'type'    => 'toggle',
						'label'   => __( 'Show featured image', 'adminify' ),
						'default' => false,
					),
				),
				'render'      => array( self::class, 'recent_posts' ),
			)
		);
	}

	/**
	 * Welcome: a heading, a message and the viewer's avatar.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function welcome( array $settings, array $ctx ): string {
		$user    = isset( $ctx['user'] ) && $ctx['user'] instanceof \WP_User ? $ctx['user'] : wp_get_current_user();
		$message = (string) $settings['message'];
		$html    = '';

		if ( $settings['show_avatar'] && $user->exists() ) {
			$html .= '<div class="pxlbsadminify-welcome__avatar">' . get_avatar( $user->ID, 48 ) . '</div>';
		}

		$html .= '<div class="pxlbsadminify-welcome__text">';
		$html .= '<h2 class="pxlbsadminify-welcome__heading">' . esc_html( (string) $settings['heading'] ) . '</h2>';
		if ( '' !== $message ) {
			$html .= '<p class="pxlbsadminify-welcome__message">' . nl2br( esc_html( $message ) ) . '</p>';
		}
		$html .= '</div>';

		return BuiltIn::wrap( 'welcome', $html );
	}

	/**
	 * What a Stats card can count.
	 *
	 * @return array<string, string> Metric => label.
	 */
	public static function metrics(): array {
		return array(
			'posts'    => __( 'Posts', 'adminify' ),
			'pages'    => __( 'Pages', 'adminify' ),
			'comments' => __( 'Comments', 'adminify' ),
			'users'    => __( 'Users', 'adminify' ),
			'media'    => __( 'Media', 'adminify' ),
		);
	}

	/**
	 * Stats card: one count and its label.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function stats( array $settings, array $ctx ): string {
		$metric = (string) $settings['metric'];

		switch ( $metric ) {
			case 'pages':
				$count = (int) wp_count_posts( 'page' )->publish;
				break;
			case 'comments':
				$count = (int) wp_count_comments()->approved;
				break;
			case 'users':
				$count = (int) count_users()['total_users'];
				break;
			case 'media':
				$count = (int) wp_count_posts( 'attachment' )->inherit;
				break;
			default:
				$count = (int) wp_count_posts( 'post' )->publish;
		}

		$label = (string) $settings['label'];
		if ( '' === $label ) {
			$label = self::metrics()[ $metric ] ?? '';
		}

		return BuiltIn::wrap(
			'stats',
			'<span class="pxlbsadminify-stats__value">' . esc_html( number_format_i18n( $count ) ) . '</span>'
			. '<span class="pxlbsadminify-stats__label">' . esc_html( $label ) . '</span>'
		);
	}

	/**
	 * The post types Recent posts can list.
	 *
	 * @return array<string, string> Name => label.
	 */
	public static function post_types(): array {
		$types = array();
		foreach ( get_post_types( array( 'public' => true ), 'objects' ) as $type ) {
			// Attachments are never `publish`, so they would always list nothing.
			if ( 'attachment' !== $type->name ) {
				$types[ $type->name ] = $type->labels->name;
			}
		}

		return $types;
	}

	/**
	 * Recent posts: the latest published posts of one type. A title links to
	 * the editor for a viewer who may edit the post, otherwise to the post.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function recent_posts( array $settings, array $ctx ): string {
		$posts = get_posts(
			array(
				'post_type'   => (string) $settings['post_type'],
				'post_status' => 'publish',
				'numberposts' => (int) $settings['limit'],
			)
		);

		if ( ! $posts ) {
			return BuiltIn::wrap( 'recent-posts', BuiltIn::note( __( 'Nothing published yet.', 'adminify' ) ) );
		}

		$items = '';
		foreach ( $posts as $post ) {
			$url   = current_user_can( 'edit_post', $post->ID ) ? get_edit_post_link( $post->ID, 'raw' ) : get_permalink( $post );
			$title = get_the_title( $post );

			$items .= '<li class="pxlbsadminify-recent-posts__item">';
			if ( ! empty( $settings['show_image'] ) ) {
				$items .= has_post_thumbnail( $post )
					? get_the_post_thumbnail( $post, array( 40, 40 ), array( 'class' => 'pxlbsadminify-recent-posts__image' ) )
					: '<span class="pxlbsadminify-recent-posts__image is-empty"></span>';
			}
			$items .= '<span class="pxlbsadminify-recent-posts__text">';
			$items .= '<a href="' . esc_url( (string) $url ) . '">' . esc_html( '' !== $title ? $title : __( '(no title)', 'adminify' ) ) . '</a>';

			$meta = array();
			if ( $settings['show_date'] ) {
				$meta[] = '<time datetime="' . esc_attr( (string) get_the_date( 'c', $post ) ) . '">' . esc_html( (string) get_the_date( '', $post ) ) . '</time>';
			}
			if ( ! empty( $settings['show_author'] ) ) {
				$meta[] = esc_html( (string) get_the_author_meta( 'display_name', (int) $post->post_author ) );
			}
			if ( ! empty( $settings['show_terms'] ) ) {
				// Its category-like taxonomy: Posts' categories, or the first hierarchical one a type has.
				$taxonomy = 'category';
				if ( 'post' !== $post->post_type ) {
					$hierarchical = wp_list_filter( get_object_taxonomies( $post->post_type, 'objects' ), array( 'hierarchical' => true ) );
					$taxonomy     = $hierarchical ? (string) key( $hierarchical ) : '';
				}
				$terms = '' !== $taxonomy ? get_the_terms( $post, $taxonomy ) : false;
				if ( is_array( $terms ) && $terms ) {
					$meta[] = esc_html( implode( ', ', wp_list_pluck( $terms, 'name' ) ) );
				}
			}
			if ( $meta ) {
				$items .= '<span class="pxlbsadminify-recent-posts__meta">' . implode( ' · ', $meta ) . '</span>';
			}
			$items .= '</span>';
			if ( ! empty( $settings['show_comments'] ) ) {
				$items .= '<span class="pxlbsadminify-recent-posts__comments" title="' . esc_attr__( 'Comments', 'adminify' ) . '">' . esc_html( number_format_i18n( (int) $post->comment_count ) ) . '</span>';
			}
			$items .= '</li>';
		}

		return BuiltIn::wrap( 'recent-posts', '<ul class="pxlbsadminify-recent-posts__list">' . $items . '</ul>' );
	}
}
