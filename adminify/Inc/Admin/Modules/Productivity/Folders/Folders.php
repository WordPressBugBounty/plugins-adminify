<?php
/**
 * Folders module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns\Assets;
use PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns\ListTable;
use PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns\Queries;

/**
 * Folders for posts, pages, custom post types and the media library.
 * Custom post types are Pro; Pro differences go through filters, never a licence check here.
 */
class Folders extends BaseModule {

	use Assets;
	use ListTable;
	use Queries;

	/**
	 * The resolved `enable_for` and `media` settings, set in boot() and read by the Concerns.
	 *
	 * @var array
	 */
	public $options = array();

	/** The sidebar's React entry, as vite.config.js names it. */
	const ENTRY = 'dev/admin/modules/folders/index.tsx';

	/** The sidebar itself (React), which the entry imports when it is needed. */
	const APP = 'dev/admin/modules/folders/app.tsx';

	/** Its boot global. */
	const BOOT_GLOBAL = 'PXLBSAdminifyFolders';

	/** Term meta holding a folder's colour (the key v4 stored it under). */
	const COLOR_META = 'pxlbsadminify_fodler_color';

	/**
	 * {@inheritDoc}
	 * The `enable_for` and `media` fields, named as the folder code already reads them.
	 */
	public function settings_defaults(): array {
		return array(
			'enable_for' => self::FREE_POST_TYPES,
			'media'      => true,
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * The post type field picks from what this site registers.
	 */
	public function settings_options(): array {
		return array( SettingsOptions::POST_TYPES );
	}

	/**
	 * {@inheritDoc}
	 * Resolves `$options` once, then registers the folder tree's hooks.
	 */
	public function boot(): void {
		$this->options = $this->folder_settings();

		add_action( 'init', array( $this, 'register_folders_terms' ), 999 );

		add_action( 'admin_footer', array( $this, 'add_footer_markup' ) );

		// The layout class the folder stylesheet keys off. Late enough that
		// get_current_screen() is available, early enough to land in <body>.
		add_filter( 'admin_body_class', array( $this, 'admin_body_class' ) );

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_scripts' ), PHP_INT_MAX );

		add_action( 'ajax_query_attachments_args', array( $this, 'filter_grid' ) );

		add_filter( 'pre_get_posts', array( $this, 'filter_list' ) );

		add_action( 'admin_init', array( $this, 'modify_columns_actions' ) );

		add_action( 'print_media_templates', array( $this, 'modify_media_templates' ) );

		add_filter( 'wp_prepare_attachment_for_js', array( $this, 'modify_attachment_for_js' ) );

		add_action( 'pre-upload-ui', array( $this, 'select_folder_when_upload' ) );

		add_action( 'restrict_manage_posts', array( $this, 'show_folders_in_list_filter' ) );

		add_action( 'add_attachment', array( $this, 'assign_media_folder_to_new_attachment' ) );

		if ( ! empty( $this->options['media'] ) ) {
			add_filter( 'attachment_fields_to_edit', array( $this, 'edit_attachment_fields' ), 25, 2 );

			add_action( 'enqueue_block_editor_assets', array( $this, 'enqueue_scripts_for_media_uploads' ), PHP_INT_MAX );
			add_action( 'customize_controls_enqueue_scripts', array( $this, 'enqueue_scripts_for_media_uploads' ), PHP_INT_MAX );

			// Elementor editor support
			add_action( 'elementor/editor/before_enqueue_scripts', array( $this, 'enqueue_scripts_for_media_uploads' ), PHP_INT_MAX );

			// Classic editor support (post/page/CPT edit screens without Gutenberg)
			add_action( 'admin_enqueue_scripts', array( $this, 'maybe_enqueue_for_classic_editor' ), PHP_INT_MAX );
		}
	}

	/**
	 * Settings as the folders implementation expects them.
	 *
	 * @return array<string, mixed>
	 */
	/**
	 * {@inheritDoc}
	 *
	 * The sidebar's routes — FoldersController.
	 */
	public function register_routes(): void {
		( new FoldersController( $this ) )->register_routes();
	}

	private function folder_settings(): array {
		$settings = $this->settings();

		return array(
			// Not checked against the registered post types: this module boots
			// on `init` at 1, before plugins register theirs (WooCommerce at 5).
			'enable_for' => $this->chosen_post_types( 'enable_for' ),
			'media'      => ! empty( $settings['media'] ),
		);
	}

	public function is_module_active( $post_type = null ) {
		$current_screen = get_current_screen();
		if ( empty( $current_screen->base ) || ! in_array( $current_screen->base, array( 'upload', 'edit', 'media' ) ) ) {
			return false;
		}
		if ( 'media' === $current_screen->base && 'add' === $current_screen->action ) {
			$post_type = 'attachment';
		}

		if ( empty( $post_type ) ) {
			if ( empty( $post_type = $current_screen->post_type ) ) {
				return false;
			}
		}

		return $this->is_enabled_for( (string) $post_type );
	}

	/**
	 * Whether folders are on for a post type.
	 * The Pro split is already applied in post_types(), so `enable_for` holds only what is allowed.
	 *
	 * @param string $post_type Post type.
	 * @return bool
	 */
	public function is_enabled_for( string $post_type ): bool {
		if ( 'attachment' === $post_type ) {
			return (bool) $this->options['media'];
		}

		return in_array( $post_type, (array) $this->options['enable_for'], true );
	}

	/**
	 * The post types that get folders: the enabled ones, plus attachments when media folders are on.
	 *
	 * @return array<int, string>
	 */
	public function get_post_types() {
		$post_types = (array) $this->options['enable_for'];

		if ( ! empty( $this->options['media'] ) ) {
			$post_types[] = 'attachment';
		}

		return $post_types;
	}

	public static function get_post_type_taxonomy( $post_type ) {
		if ( 'page' == $post_type ) {
			return 'folder';
		}

		if ( 'attachment' == $post_type ) {
			$post_type = 'media';
		}

		return $post_type . '_folder';
	}

	public function register_folders_terms() {
		$post_types = $this->get_post_types();

		foreach ( $post_types as $post_type ) {
			$labels = array(
				'name'          => esc_html__( 'Folders', 'adminify' ),
				'singular_name' => esc_html__( 'Folder', 'adminify' ),
				'all_items'     => esc_html__( 'All Folders', 'adminify' ),
				'edit_item'     => esc_html__( 'Edit Folder', 'adminify' ),
				'update_item'   => esc_html__( 'Update Folder', 'adminify' ),
				'add_new_item'  => esc_html__( 'Add New Folder', 'adminify' ),
				'new_item_name' => esc_html__( 'Add folder name', 'adminify' ),
				'menu_name'     => esc_html__( 'Folders', 'adminify' ),
				'search_items'  => esc_html__( 'Search Folders', 'adminify' ),
				'parent_item'   => esc_html__( 'Parent Folder', 'adminify' ),
			);

			$args = array(
				'label'             => esc_html__( 'Folder', 'adminify' ),
				'labels'            => $labels,
				'show_tagcloud'     => false,
				'hierarchical'      => true,
				'public'            => false,
				'show_ui'           => false,
				'show_in_menu'      => false,
				'show_in_rest'      => true,
				'show_admin_column' => true,
				'query_var'         => true,
				'rewrite'           => false,
				'capabilities'      => array(
					'manage_terms' => 'manage_categories',
					'edit_terms'   => 'manage_categories',
					'delete_terms' => 'manage_categories',
					'assign_terms' => 'manage_categories',
				),
			);

			$taxonomy = self::get_post_type_taxonomy( $post_type );

			register_taxonomy( $taxonomy, $post_type, $args );
		}
	}
}
