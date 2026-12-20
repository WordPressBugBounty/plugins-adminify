<?php
/**
 * Admin Columns module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services\Catalog;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services\Columns;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services\Thumbnails;
use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn\Health;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;

/**
 * Admin Columns: show, hide, reorder, rename and add columns on post and taxonomy list tables.
 * `known` holds the defaults seen at save, so columns added later still show; more types need a licence.
 */
class AdminColumns extends BaseModule {

	/** Submenu slug under the Adminify menu. */
	const SLUG = 'wp-adminify-admin-columns';

	/** Entry source path — the key this module's bundle has in the manifest. */
	const ENTRY = 'dev/admin/modules/admin-columns/index.tsx';

	/** Global the entry reads its boot data from. */
	const BOOT_GLOBAL = 'PXLBSAdminifyAdminColumns';

	/** Taxonomies a site without a licence may configure. */
	const FREE_TAXONOMIES = array( 'category', 'post_tag' );

	/** What a column may be. Taxonomy lists take `default` and `custom` only. */
	const GROUPS = array( 'default', 'taxonomy', 'custom', 'field', 'function', 'shortcode' );

	/** The custom columns this module renders on a post list, key => label. */
	const CUSTOM = array(
		'id'             => 'ID',
		'slug'           => 'Slug',
		'url_path'       => 'URL Path',
		'last_modified'  => 'Last Modified',
		'featured_image' => 'Featured Image',
		'excerpt'        => 'Excerpt',
		'parent'         => 'Parent',
		'menu_order'     => 'Order',
		'template'       => 'Template',
		'word_count'     => 'Word Count',
		'permalink'      => 'Permalink',
		'status'         => 'Status',
	);

	/** WordPress's other lists this module configures: Media (in list view), Comments, Users. */
	const SCREENS = array(
		'media'    => 'Media',
		'comments' => 'Comments',
		'users'    => 'Users',
	);

	/** The custom columns each of those lists can add, key => label. */
	const SCREEN_CUSTOM = array(
		'media'    => array(
			'id'         => 'ID',
			'file_name'  => 'File Name',
			'file_size'  => 'File Size',
			'dimensions' => 'Dimensions',
			'mime_type'  => 'File Type',
			'alt_text'   => 'Alt Text',
			'caption'    => 'Caption',
			'url_path'   => 'URL Path',
		),
		'comments' => array(
			'id'           => 'ID',
			'author_email' => 'Email',
			'author_ip'    => 'IP Address',
			'approved'     => 'Status',
			'word_count'   => 'Word Count',
		),
		'users'    => array(
			'id'           => 'ID',
			'display_name' => 'Display Name',
			'registered'   => 'Registered',
			'last_login'   => 'Last Sign-in',
			'website'      => 'Website',
		),
	);

	/** The custom columns this module renders on a taxonomy's list, key => label. */
	const TERM_CUSTOM = array(
		'term_id'  => 'ID',
		'url_path' => 'URL Path',
		'parent'   => 'Parent',
	);

	/** One column, as stored. Keep in step with dev/admin/modules/admin-columns/types.ts. */
	const COLUMN = array(
		'key'       => '',
		'type'      => '',
		'group'     => 'default',
		'label'     => '',
		'width'     => '',
		'unit'      => '%',
		'function'  => '',
		'shortcode' => '',
	);

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			'post_types' => array(),
			'taxonomies' => array(),
			// Media, Comments, Users: SCREENS.
			'screens'    => array(),
		);
	}

	/**
	 * The custom columns a list can add.
	 *
	 * @param string $scope post_types, taxonomies, or one of SCREENS.
	 * @return array<string, string> Key => label.
	 */
	public static function custom_for( string $scope ): array {
		if ( 'taxonomies' === $scope ) {
			return self::TERM_CUSTOM;
		}

		return self::SCREEN_CUSTOM[ $scope ] ?? self::CUSTOM;
	}

	/**
	 * Whether this site may configure a post type (`post_types`) or taxonomy.
	 *
	 * @param string $kind post_types, taxonomies or screens.
	 * @param string $slug Post type or taxonomy.
	 * @return bool
	 */
	public function may_configure( string $kind, string $slug ): bool {
		// WordPress's own Media, Comments and Users lists come with the free plugin.
		if ( 'screens' === $kind ) {
			return isset( self::SCREENS[ $slug ] );
		}
		$free = 'taxonomies' === $kind ? self::FREE_TAXONOMIES : static::FREE_POST_TYPES;

		return in_array( $slug, $free, true ) || $this->has_pro_licence();
	}

	/**
	 * {@inheritDoc}
	 *
	 * Without a licence, a type this site may not configure keeps what is stored for it.
	 */
	public function clean_setting( string $key, $value ) {
		if ( ! in_array( $key, array( 'post_types', 'taxonomies', 'screens' ), true ) ) {
			return null;
		}

		$stored = (array) $this->settings()[ $key ];
		$out    = array();

		foreach ( (array) $value as $slug => $entry ) {
			$slug = sanitize_key( (string) $slug );
			if ( '' === $slug || ! is_array( $entry ) ) {
				continue;
			}

			if ( ! $this->may_configure( $key, $slug ) ) {
				continue;
			}

			$out[ $slug ] = self::clean_entry( $entry, (array) ( $stored[ $slug ] ?? array() ), 'screens' === $key ? $slug : $key );
		}

		foreach ( $stored as $slug => $entry ) {
			if ( ! isset( $out[ $slug ] ) && ! $this->may_configure( $key, (string) $slug ) ) {
				$out[ $slug ] = $entry;
			}
		}

		return $out;
	}

	/**
	 * One type's entry, cleaned.
	 *
	 * @param array     $entry    Incoming `{ columns, known }`.
	 * @param array     $stored   The same type as stored.
	 * @param string|bool $scope   post_types, taxonomies or one of SCREENS (true: taxonomies, false: post_types).
	 * @param bool|null   $trusted May set a function name. Null: ask WordPress.
	 * @return array{columns: array, known: array}
	 */
	public static function clean_entry( array $entry, array $stored = array(), $scope = 'post_types', $trusted = null ): array {
		$scope   = is_bool( $scope ) ? ( $scope ? 'taxonomies' : 'post_types' ) : (string) $scope;
		$trusted = null !== $trusted ? $trusted : current_user_can( 'unfiltered_html' );

		// Stored functions by column key: one an untrusted user cannot edit is kept.
		$functions = array();
		foreach ( (array) ( $stored['columns'] ?? array() ) as $column ) {
			if ( is_array( $column ) && ! empty( $column['key'] ) ) {
				$functions[ (string) $column['key'] ] = (string) ( $column['function'] ?? '' );
			}
		}

		$columns = array();
		foreach ( (array) ( $entry['columns'] ?? array() ) as $column ) {
			if ( ! is_array( $column ) ) {
				continue;
			}

			$column = self::clean_column( $column, $scope, $trusted, $functions );
			if ( null === $column ) {
				continue;
			}

			// One column per key: a second "title" would collide in the list.
			while ( isset( $columns[ $column['key'] ] ) ) {
				if ( in_array( $column['group'], array( 'function', 'shortcode' ), true ) ) {
					$column['key'] = self::new_key( $column['group'] );
				} elseif ( $column['key'] !== $column['type'] ) {
					$column['key'] = self::copy_key( $column['type'] );
				} else {
					continue 2;
				}
			}

			$columns[ $column['key'] ] = $column;
		}

		$known = array_values( array_unique( array_filter( array_map( 'sanitize_key', array_filter( (array) ( $entry['known'] ?? array() ), 'is_scalar' ) ) ) ) );

		return array(
			'columns' => array_values( $columns ),
			'known'   => $known,
		);
	}

	/**
	 * One column, every field cleaned; null when it names nothing.
	 *
	 * @param array                 $column    Incoming column.
	 * @param string                $scope     post_types, taxonomies or one of SCREENS.
	 * @param bool                  $trusted   May set a function name.
	 * @param array<string, string> $functions Stored function names by key.
	 * @return array|null
	 */
	private static function clean_column( array $column, string $scope, bool $trusted, array $functions ) {
		$column = array_merge( self::COLUMN, array_intersect_key( $column, self::COLUMN ) );
		$group  = in_array( $column['group'], self::GROUPS, true ) ? $column['group'] : 'default';

		// Every list but a post type's reorders, renames and resizes its own
		// columns, and adds the custom ones it has (custom_for()).
		if ( 'post_types' !== $scope && 'default' !== $group && ! ( 'custom' === $group && isset( self::custom_for( $scope )[ (string) $column['type'] ] ) ) ) {
			return null;
		}

		$own  = in_array( $group, array( 'function', 'shortcode' ), true );
		$type = $own ? $group : sanitize_key( (string) $column['type'] );
		if ( '' === $type || 'cb' === $type ) {
			return null;
		}

		// Function and shortcode columns have keys of their own; others are keyed by what they
		// show, plus a suffix for a copy (copy_key()).
		$key = sanitize_key( (string) $column['key'] );
		if ( ! $own && 0 !== strpos( $key, $type . '__' ) ) {
			$key = $type;
		}
		if ( '' === $key ) {
			$key = self::new_key( $group );
		}

		$function = '';
		if ( 'function' === $group ) {
			$function = $trusted
				// A PHP callable name: letters, digits, _, namespace \ and ::.
				? (string) preg_replace( '/[^A-Za-z0-9_\\\\:]/', '', (string) $column['function'] )
				: ( $functions[ $key ] ?? '' );
		}

		$width = trim( (string) $column['width'] );

		return array(
			'key'       => $key,
			'type'      => $type,
			'group'     => $group,
			'label'     => wp_kses_post( (string) $column['label'] ),
			'width'     => '' === $width || 'auto' === $width ? '' : (string) absint( $width ),
			'unit'      => 'px' === $column['unit'] ? 'px' : '%',
			'function'  => $function,
			'shortcode' => 'shortcode' === $group ? sanitize_text_field( (string) $column['shortcode'] ) : '',
		);
	}

	/**
	 * A key for a copy of a column: its type, two underscores, a suffix.
	 *
	 * @param string $type What it shows.
	 * @return string
	 */
	public static function copy_key( string $type ): string {
		return $type . '__' . substr( md5( uniqid( '', true ) ), 0, 6 );
	}

	/**
	 * A fresh key for a function or shortcode column.
	 *
	 * @param string $group function or shortcode.
	 * @return string
	 */
	private static function new_key( string $group ): string {
		return 'adminify_' . $group . '_' . substr( md5( uniqid( '', true ) ), 0, 6 );
	}

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		Thumbnails::register_routes();
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// The users list's last-login column.
		Health::track();

		add_filter( 'pxlbsadminify_admin_menu_module_items', array( $this, 'menu_item' ) );
		add_action( 'pxlbsadminify_admin_menu_page', array( $this, 'bind_assets' ), 10, 2 );

		// The list tables themselves.
		add_action( 'current_screen', array( $this, 'apply' ) );
	}

	/**
	 * On a post type's or taxonomy's list, apply what is configured for it.
	 *
	 * @param \WP_Screen $screen Current screen.
	 * @return void
	 */
	public function apply( $screen ): void {
		if ( 'edit' === $screen->base && $screen->post_type ) {
			$kind = 'post_types';
			$slug = $screen->post_type;
		} elseif ( 'edit-tags' === $screen->base && $screen->taxonomy ) {
			$kind = 'taxonomies';
			$slug = $screen->taxonomy;
		} elseif ( in_array( $screen->id, array( 'upload', 'edit-comments', 'users' ), true ) ) {
			// The Media Library's columns are its list view's; the grid ignores them.
			$kind = 'screens';
			$slug = array( 'upload' => 'media', 'edit-comments' => 'comments', 'users' => 'users' )[ $screen->id ];
		} else {
			return;
		}

		$entry = ( (array) $this->settings()[ $kind ] )[ $slug ] ?? null;
		if ( ! is_array( $entry ) || empty( $entry['columns'] ) || ! $this->may_configure( $kind, $slug ) ) {
			return;
		}

		( new Columns( $screen, $entry, 'screens' === $kind ? $slug : $kind ) )->hook();
	}

	/**
	 * This module's entry in the menu's "modules" band.
	 *
	 * @param array $items Entries collected so far.
	 * @return array
	 */
	public function menu_item( $items ) {
		$items['admin-columns'] = array(
			'title'    => $this->name(),
			'slug'     => self::SLUG,
			'callback' => array( $this, 'render_page' ),
			'position' => 10,
		);

		return $items;
	}

	/**
	 * Load this module's assets on its own screen and nowhere else.
	 *
	 * @param string $hook Page hook suffix MenuManager just registered.
	 * @param array  $item The menu item it registered.
	 * @return void
	 */
	public function bind_assets( $hook, array $item ): void {
		if ( self::SLUG !== ( isset( $item['slug'] ) ? $item['slug'] : '' ) ) {
			return;
		}

		add_action(
			'load-' . $hook,
			function () {
				add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			}
		);
	}

	/** The mount point index.tsx looks for. */
	public function render_page(): void {
		echo '<div id="pxlbsadminify-root"></div>';
	}

	/**
	 * Enqueue the bundle with every list's columns, read in wp-admin where plugins register theirs.
	 */
	public function enqueue_assets(): void {
		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}

		ViteManifest::enqueue_styles( 'pxlbsadminify-admin-columns', $entry );

		$boot             = Boot::common();
		$boot['title']    = $this->name();
		$boot['moduleId'] = $this->id();
		$boot['catalog']  = Catalog::build( $this );
		$boot['canCall']  = current_user_can( 'unfiltered_html' );

		$src = ViteManifest::base_url() . $entry['js'];

		add_action(
			'admin_print_footer_scripts',
			function () use ( $src, $boot ) {
				Boot::print_entry( self::BOOT_GLOBAL, $boot, $src );
			}
		);
	}
}
