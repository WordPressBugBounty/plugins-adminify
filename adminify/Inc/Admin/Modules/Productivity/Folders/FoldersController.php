<?php
/**
 * Folders' REST routes.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Controllers\BaseController;
use WP_Error;
use WP_REST_Request;

/**
 * REST routes for one post type's folder tree: read, create, rename, delete and assign items.
 * Every write returns the fresh tree; the taxonomy is always derived from the post type.
 */
class FoldersController extends BaseController {

	/** Folders a site without a licence may have per post type. */
	const FREE_LIMIT = 3;

	/** @var Folders */
	private $module;

	/**
	 * Folders allowed per post type; 0 = no limit (Pro).
	 *
	 * @return int
	 */
	public static function limit() {
		return absint( apply_filters( 'pxlbsadminify_module/productivity/folders/limit', self::FREE_LIMIT ) );
	}

	public function __construct( Folders $module ) {
		parent::__construct();
		$this->module = $module;
	}

	public function register_routes(): void {
		$type = '/folders/(?P<post_type>[a-z0-9_\-]+)';

		register_rest_route(
			$this->namespace(),
			$type,
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_tree' ),
					'permission_callback' => array( $this, 'can_use' ),
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'name'   => array(
							'type'     => 'string',
							'required' => true,
						),
						'color'  => array(
							'type'    => 'string',
							'default' => '',
						),
						'parent' => array(
							'type'    => 'integer',
							'default' => 0,
						),
					),
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'delete' ),
					'permission_callback' => array( $this, 'can_manage' ),
					'args'                => array(
						'ids' => array(
							'type'     => 'array',
							'required' => true,
							'items'    => array( 'type' => 'integer' ),
						),
					),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			$type . '/(?P<id>\d+)',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'update' ),
				'permission_callback' => array( $this, 'can_manage' ),
				'args'                => array(
					'name'  => array(
						'type'     => 'string',
						'required' => true,
					),
					'color' => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			$type . '/assign',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'assign' ),
				'permission_callback' => array( $this, 'can_use' ),
				'args'                => array(
					'items'  => array(
						'type'     => 'array',
						'required' => true,
						'items'    => array( 'type' => 'integer' ),
					),
					// A folder id, or 0 for "Uncategorized".
					'folder' => array(
						'type'     => 'integer',
						'required' => true,
					),
					// move: the item leaves its other folders; copy: it keeps them.
					'mode'   => array(
						'type'    => 'string',
						'enum'    => array( 'move', 'copy' ),
						'default' => 'move',
					),
				),
			)
		);
	}

	/**
	 * May view folders and file items: needs the post type's own edit capability, folders enabled.
	 * Each filed item is checked again in assign().
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return true|WP_Error
	 */
	public function can_use( WP_REST_Request $request ) {
		$post_type = (string) $request->get_param( 'post_type' );

		if ( ! $this->module->is_enabled_for( $post_type ) ) {
			return new WP_Error( 'rest_not_found', __( 'Folders are not switched on for this content type.', 'adminify' ), array( 'status' => 404 ) );
		}

		if ( ! current_user_can( self::edit_cap( $post_type ) ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You do not have permission to perform this action.', 'adminify' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * May create, rename or delete folders: needs the taxonomy's manage_terms capability.
	 * Folders are shared site-wide, so editing one's own posts is not enough.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return true|WP_Error
	 */
	public function can_manage( WP_REST_Request $request ) {
		$allowed = $this->can_use( $request );
		if ( true !== $allowed ) {
			return $allowed;
		}

		if ( ! current_user_can( self::manage_cap( (string) $request->get_param( 'post_type' ) ) ) ) {
			return new WP_Error( 'rest_forbidden', __( 'You do not have permission to manage folders.', 'adminify' ), array( 'status' => 403 ) );
		}

		return true;
	}

	/**
	 * The capability to edit items of a post type.
	 *
	 * @param string $post_type Post type.
	 * @return string
	 */
	public static function edit_cap( $post_type ) {
		if ( 'attachment' === $post_type ) {
			return 'upload_files';
		}

		$object = get_post_type_object( $post_type );

		return $object && ! empty( $object->cap->edit_posts ) ? (string) $object->cap->edit_posts : 'edit_posts';
	}

	/**
	 * The capability to manage a post type's folders — the folder taxonomy's
	 * manage_terms.
	 *
	 * @param string $post_type Post type.
	 * @return string
	 */
	public static function manage_cap( $post_type ) {
		$taxonomy = get_taxonomy( Folders::get_post_type_taxonomy( $post_type ) );

		return $taxonomy && ! empty( $taxonomy->cap->manage_terms ) ? (string) $taxonomy->cap->manage_terms : 'manage_categories';
	}

	public function get_tree( WP_REST_Request $request ) {
		return $this->respond( $this->module->folder_payload( (string) $request->get_param( 'post_type' ) ) );
	}

	public function create( WP_REST_Request $request ) {
		$post_type = (string) $request->get_param( 'post_type' );
		$taxonomy  = Folders::get_post_type_taxonomy( $post_type );

		$limit = self::limit();

		if ( $limit && (int) wp_count_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		) >= $limit ) {
			return new WP_Error( 'folders_limit', __( 'Upgrade to Pro for more than three folders.', 'adminify' ), array( 'status' => 403 ) );
		}

		// Sub-folders are Pro: the Pro half answers with the parent asked for,
		// the free build keeps every folder at the top level.
		$parent = absint( apply_filters( 'pxlbsadminify_module/productivity/folders/parent_term', 0, array( 'parent_folder' => (int) $request->get_param( 'parent' ) ) ) );

		$term = wp_insert_term( sanitize_text_field( (string) $request->get_param( 'name' ) ), $taxonomy, array( 'parent' => $parent ) );
		if ( is_wp_error( $term ) ) {
			return new WP_Error( 'folders_create', $term->get_error_message(), array( 'status' => 400 ) );
		}

		$this->save_color( (int) $term['term_id'], (string) $request->get_param( 'color' ) );

		return $this->respond( $this->module->folder_payload( $post_type ) );
	}

	public function update( WP_REST_Request $request ) {
		$post_type = (string) $request->get_param( 'post_type' );
		$taxonomy  = Folders::get_post_type_taxonomy( $post_type );
		$id        = absint( $request->get_param( 'id' ) );

		$term = wp_update_term( $id, $taxonomy, array( 'name' => sanitize_text_field( (string) $request->get_param( 'name' ) ) ) );
		if ( is_wp_error( $term ) ) {
			return new WP_Error( 'folders_update', $term->get_error_message(), array( 'status' => 400 ) );
		}

		$this->save_color( $id, (string) $request->get_param( 'color' ) );

		return $this->respond( $this->module->folder_payload( $post_type ) );
	}

	public function delete( WP_REST_Request $request ) {
		$post_type = (string) $request->get_param( 'post_type' );
		$taxonomy  = Folders::get_post_type_taxonomy( $post_type );

		// Items in a deleted folder stay; they only lose that folder.
		foreach ( array_map( 'absint', (array) $request->get_param( 'ids' ) ) as $id ) {
			wp_delete_term( $id, $taxonomy );
		}

		return $this->respond( $this->module->folder_payload( $post_type ) );
	}

	public function assign( WP_REST_Request $request ) {
		$post_type = (string) $request->get_param( 'post_type' );
		$taxonomy  = Folders::get_post_type_taxonomy( $post_type );
		$folder    = absint( $request->get_param( 'folder' ) );
		$move      = 'move' === $request->get_param( 'mode' );

		if ( $folder ) {
			$term = get_term( $folder, $taxonomy );
			if ( ! $term || is_wp_error( $term ) ) {
				return new WP_Error( 'folders_assign', __( 'That folder no longer exists.', 'adminify' ), array( 'status' => 404 ) );
			}
		}

		foreach ( array_map( 'absint', (array) $request->get_param( 'items' ) ) as $item ) {
			// Only items of this post type, and only ones this user may edit.
			if ( get_post_type( $item ) !== $post_type || ! current_user_can( 'edit_post', $item ) ) {
				continue;
			}

			if ( $folder ) {
				wp_set_object_terms( $item, $folder, $taxonomy, ! $move );
			} else {
				wp_set_object_terms( $item, array(), $taxonomy );
			}
		}

		return $this->respond( $this->module->folder_payload( $post_type ) );
	}

	/**
	 * Store a folder's colour, when it is one.
	 *
	 * @param int    $term_id Folder.
	 * @param string $color   Hex colour.
	 * @return void
	 */
	private function save_color( int $term_id, string $color ) {
		$color = \PXLBSAdminify\Inc\Helpers\Utils::sanitize_color( $color );
		if ( $color ) {
			update_term_meta( $term_id, Folders::COLOR_META, $color );
		}
	}
}
