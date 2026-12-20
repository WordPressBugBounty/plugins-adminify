<?php
/**
 * Theme storage.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;
use WP_Post;

/**
 * A theme is one private post: the title is its name, status says Live or not, menu_order its place.
 * It keeps a draft and a published copy; publish() copies draft over and stores the compiled row.
 */
final class ThemeRepository {

	const POST_TYPE       = 'pxlbsadminify_theme';
	const META_DRAFT      = '_pxlbsadminify_theme_draft';
	const META_PUBLISHED  = '_pxlbsadminify_theme_published';
	const META_COMPILED   = '_pxlbsadminify_theme_compiled';
	const META_VERSION    = '_pxlbsadminify_theme_version';
	const META_REVISION   = '_pxlbsadminify_theme_revision';
	const OPTION_FALLBACK = 'pxlbsadminify_theme_fallback';

	/**
	 * Register the post type. No UI and no REST of its own: themes are only
	 * reached through adminify/v2/ui-builder.
	 *
	 * @return void
	 */
	public static function register_post_type(): void {
		register_post_type(
			self::POST_TYPE,
			array(
				'label'           => __( 'UI Builder themes', 'adminify' ),
				'public'          => false,
				'show_ui'         => false,
				'show_in_rest'    => false,
				'rewrite'         => false,
				'query_var'       => false,
				'can_export'      => true,
				'supports'        => array( 'title' ),
				'capability_type' => 'post',
				'map_meta_cap'    => true,
			)
		);
	}

	/**
	 * The fallback theme's id.
	 *
	 * @return int 0 when none is set.
	 */
	public static function fallback_id(): int {
		return (int) get_option( self::OPTION_FALLBACK, 0 );
	}

	/**
	 * Create a draft theme.
	 *
	 * @param string $name Theme name.
	 * @param array  $data Theme data; sanitised here.
	 * @return int|WP_Error The new id.
	 */
	public static function create( string $name, array $data = array() ) {
		$name   = sanitize_text_field( $name );
		$orders = array_column( self::all(), 'order' );
		$id     = wp_insert_post(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => 'draft',
				// No author: on multisite, deleting a network user deletes
				// every post they wrote, and a theme belongs to the site.
				'post_author' => 0,
				'post_title'  => wp_slash( '' !== $name ? $name : __( 'Untitled theme', 'adminify' ) ),
				// The newest goes first: top of the list, and tried first.
				'menu_order'  => $orders ? min( $orders ) - 1 : 0,
			),
			true
		);

		if ( is_wp_error( $id ) ) {
			return $id;
		}

		update_post_meta( $id, self::META_DRAFT, wp_slash( ThemeSchema::sanitize( $data ) ) );
		update_post_meta( $id, self::META_VERSION, 0 );
		update_post_meta( $id, self::META_REVISION, 1 );

		return (int) $id;
	}

	/**
	 * One theme.
	 *
	 * @param int $id Theme id.
	 * @return array<string, mixed>|null
	 */
	public static function find( int $id ): ?array {
		$post = get_post( $id );

		return $post instanceof WP_Post && self::POST_TYPE === $post->post_type && 'trash' !== $post->post_status
			? self::shape( $post )
			: null;
	}

	/**
	 * Every theme, in list order.
	 *
	 * @return array<int, array<string, mixed>>
	 */
	public static function all(): array {
		$posts = get_posts(
			array(
				'post_type'   => self::POST_TYPE,
				'post_status' => array( 'publish', 'draft' ),
				'numberposts' => -1,
				'orderby'     => array(
					'menu_order' => 'ASC',
					'ID'         => 'ASC',
				),
			)
		);

		return array_map( array( self::class, 'shape' ), $posts );
	}

	/**
	 * Save changes to a theme.
	 *
	 * @param int   $id    Theme id.
	 * @param array $patch Any of: name (string), data (array), status ('draft'),
	 *                     fallback (true), revision (int, the one the caller loaded).
	 * @return array<string, mixed>|WP_Error The theme after saving.
	 */
	public static function save( int $id, array $patch ) {
		$theme = self::find( $id );
		if ( ! $theme ) {
			return self::not_found();
		}

		if ( isset( $patch['revision'] ) && (int) $patch['revision'] !== $theme['revision'] ) {
			return new WP_Error(
				'pxlbsadminify_theme_conflict',
				__( 'This theme was changed somewhere else since you opened it.', 'adminify' ),
				array( 'status' => 409 )
			);
		}

		// The fallback is what everyone else gets: it stays Live, and only a Live theme becomes it.
		$fallback = self::fallback_id() === $id;
		if ( $fallback && isset( $patch['status'] ) && 'draft' === $patch['status'] ) {
			return new WP_Error(
				'pxlbsadminify_theme_is_fallback',
				__( 'The fallback theme is always Live. Make another theme the fallback first.', 'adminify' ),
				array( 'status' => 400 )
			);
		}
		if ( ! $fallback && ! empty( $patch['fallback'] ) && 'publish' !== $theme['status'] ) {
			return new WP_Error(
				'pxlbsadminify_theme_not_live',
				__( 'Only a Live theme can be the fallback. Publish it first.', 'adminify' ),
				array( 'status' => 400 )
			);
		}

		$reindex = false;
		$post    = array( 'ID' => $id );

		if ( isset( $patch['name'] ) && is_string( $patch['name'] ) ) {
			$name = sanitize_text_field( $patch['name'] );
			if ( '' !== $name ) {
				$post['post_title'] = wp_slash( $name );
			}
		}

		// Going Live is publish()'s job; here a theme can only be taken offline.
		if ( isset( $patch['status'] ) && 'draft' === $patch['status'] && 'publish' === $theme['status'] ) {
			$post['post_status'] = 'draft';
			$reindex             = true;
		}

		if ( count( $post ) > 1 ) {
			wp_update_post( $post );
		}

		if ( isset( $patch['data'] ) ) {
			update_post_meta( $id, self::META_DRAFT, wp_slash( ThemeSchema::sanitize( $patch['data'] ) ) );
		}

		if ( ! empty( $patch['fallback'] ) && self::fallback_id() !== $id ) {
			update_option( self::OPTION_FALLBACK, $id, false );
			$reindex = true;
		}

		update_post_meta( $id, self::META_REVISION, $theme['revision'] + 1 );

		if ( $reindex ) {
			ThemeIndex::rebuild();
		}

		$saved = self::find( $id );

		/**
		 * Fires after a theme's draft, name or status is saved.
		 *
		 * @since 5.0.0
		 *
		 * @param int   $id    Theme id.
		 * @param array $theme The theme, in ThemeRepository's shape.
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/theme_saved', $id, $saved );

		return $saved;
	}

	/**
	 * Make the draft Live.
	 *
	 * @param int $id Theme id.
	 * @return array<string, mixed>|WP_Error The theme after publishing.
	 */
	public static function publish( int $id ) {
		$theme = self::find( $id );
		if ( ! $theme ) {
			return self::not_found();
		}

		update_post_meta( $id, self::META_PUBLISHED, wp_slash( $theme['draft'] ) );
		update_post_meta( $id, self::META_VERSION, $theme['version'] + 1 );

		// What the runtime reads, built from exactly what was just published.
		Compiler::store(
			array_merge(
				$theme,
				array(
					'version'   => $theme['version'] + 1,
					'published' => $theme['draft'],
				)
			)
		);

		if ( 'publish' !== $theme['status'] ) {
			wp_update_post(
				array(
					'ID'          => $id,
					'post_status' => 'publish',
				)
			);
		}

		ThemeIndex::rebuild();

		$published = self::find( $id );

		/**
		 * Fires after a theme is published.
		 *
		 * @since 5.0.0
		 *
		 * @param int   $id    Theme id.
		 * @param array $theme The theme, in ThemeRepository's shape.
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/theme_published', $id, $published );

		return $published;
	}

	/**
	 * Delete a theme for good.
	 *
	 * @param int $id Theme id.
	 * @return true|WP_Error
	 */
	public static function delete( int $id ) {
		if ( ! self::find( $id ) ) {
			return self::not_found();
		}

		if ( self::fallback_id() === $id ) {
			return new WP_Error(
				'pxlbsadminify_theme_is_fallback',
				__( 'The fallback theme cannot be deleted. Make another theme the fallback first.', 'adminify' ),
				array( 'status' => 400 )
			);
		}

		// wp_delete_post() fires deleted_post, so forget() rebuilds the index.
		if ( ! wp_delete_post( $id, true ) ) {
			return new WP_Error(
				'pxlbsadminify_theme_delete_failed',
				__( 'The theme could not be deleted.', 'adminify' ),
				array( 'status' => 500 )
			);
		}

		/**
		 * Fires after a theme is deleted.
		 *
		 * @since 5.0.0
		 *
		 * @param int $id Theme id.
		 */
		do_action( 'pxlbsadminify_module/admin/admin_ui_builder/theme_deleted', $id );

		return true;
	}

	/**
	 * Set the list order. Ids not named keep their place after the named ones.
	 *
	 * @param int[] $ids Theme ids, first to last.
	 * @return void
	 */
	public static function reorder( array $ids ): void {
		$themes = array();
		foreach ( self::all() as $theme ) {
			$themes[ $theme['id'] ] = $theme['order'];
		}

		$named = array();
		foreach ( array_map( 'absint', $ids ) as $id ) {
			if ( isset( $themes[ $id ] ) && ! in_array( $id, $named, true ) ) {
				$named[] = $id;
			}
		}

		$full = array_merge( $named, array_diff( array_keys( $themes ), $named ) );
		foreach ( $full as $position => $id ) {
			if ( $themes[ $id ] !== $position ) {
				wp_update_post(
					array(
						'ID'         => $id,
						'menu_order' => $position,
					)
				);
			}
		}

		ThemeIndex::rebuild();
	}

	/**
	 * Keep the index true when a theme post is deleted outside this class
	 * (multisite user deletion, other plugins, WP-CLI). Hooked to `deleted_post`.
	 *
	 * @param int          $post_id Post id.
	 * @param WP_Post|null $post    The post; null when a caller fires the hook without it.
	 * @return void
	 */
	public static function forget( $post_id, $post = null ): void {
		$post_id = (int) $post_id;

		if ( ! $post instanceof WP_Post || self::POST_TYPE !== $post->post_type ) {
			return;
		}

		if ( self::fallback_id() === $post_id ) {
			delete_option( self::OPTION_FALLBACK );
		}

		// A trashed theme still has its version; a deleted one was handled on delete_post.
		Compiler::forget( $post_id );

		ThemeIndex::rebuild();
	}

	/**
	 * Same as forget(), for `trashed_post`, which passes only the id.
	 *
	 * @param int $post_id Post id.
	 * @return void
	 */
	public static function forget_trashed( $post_id ): void {
		$post = get_post( (int) $post_id );

		if ( $post instanceof WP_Post ) {
			self::forget( $post_id, $post );
		}
	}

	/**
	 * A post as a theme array.
	 *
	 * @param WP_Post $post Theme post.
	 * @return array<string, mixed>
	 */
	private static function shape( WP_Post $post ): array {
		$published = get_post_meta( $post->ID, self::META_PUBLISHED, true );

		return array(
			'id'        => (int) $post->ID,
			'name'      => (string) $post->post_title,
			'status'    => 'publish' === $post->post_status ? 'publish' : 'draft',
			'order'     => (int) $post->menu_order,
			'fallback'  => self::fallback_id() === (int) $post->ID,
			'version'   => (int) get_post_meta( $post->ID, self::META_VERSION, true ),
			'revision'  => (int) get_post_meta( $post->ID, self::META_REVISION, true ),
			'draft'     => ThemeSchema::sanitize( get_post_meta( $post->ID, self::META_DRAFT, true ) ),
			'published' => is_array( $published ) ? ThemeSchema::sanitize( $published ) : null,
		);
	}

	/**
	 * Write the same values into a theme's draft and its published data, leaving the rest as it is.
	 * For changes that are not edits: a migration, or a setting that applies at once.
	 *
	 * @param int                           $id    Theme id.
	 * @param array<string, mixed>|\Closure $patch Top-level keys of a theme's data, or a closure
	 *                                             given the draft, then the published data, returning them.
	 * @return bool False when there is no such theme.
	 */
	public static function rewrite( int $id, $patch ): bool {
		$theme = self::find( $id );
		if ( ! $theme ) {
			return false;
		}

		$patch_for = $patch instanceof \Closure ? $patch : static function () use ( $patch ) {
			return (array) $patch;
		};

		update_post_meta( $id, self::META_DRAFT, wp_slash( ThemeSchema::sanitize( array_merge( $theme['draft'], $patch_for( $theme['draft'] ) ) ) ) );

		if ( null !== $theme['published'] ) {
			$theme['published'] = ThemeSchema::sanitize( array_merge( $theme['published'], $patch_for( $theme['published'] ) ) );
			update_post_meta( $id, self::META_PUBLISHED, wp_slash( $theme['published'] ) );
			Compiler::store( $theme );
			Compiler::forget( $id );
		}

		return true;
	}

	/**
	 * @return WP_Error
	 */
	private static function not_found(): WP_Error {
		return new WP_Error( 'rest_not_found', __( 'Theme not found.', 'adminify' ), array( 'status' => 404 ) );
	}
}
