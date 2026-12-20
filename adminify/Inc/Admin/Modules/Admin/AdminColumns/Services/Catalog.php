<?php
/**
 * Admin Columns — what each list could show.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\AdminColumns;

/**
 * Every post type and taxonomy list in wp-admin, with its default and addable columns.
 * Built on the module's own wp-admin screen, so columns plugins register there are included.
 */
class Catalog {

	/**
	 * @param AdminColumns $module The module, for the licence check.
	 * @return array{postTypes: array, taxonomies: array}
	 */
	public static function build( AdminColumns $module ): array {
		$post_types = array();
		foreach ( get_post_types( array( 'show_ui' => true, 'public' => true ), 'objects' ) as $type ) {
			if ( 'attachment' === $type->name ) {
				continue;
			}

			$post_types[] = array(
				'slug'     => $type->name,
				'label'    => (string) $type->labels->name,
				'locked'   => ! $module->may_configure( 'post_types', $type->name ),
				'defaults' => self::defaults( 'edit-' . $type->name, $type->name ),
				'groups'   => self::groups( $type->name ),
			);
		}

		$taxonomies = array();
		foreach ( get_taxonomies( array( 'show_ui' => true, 'public' => true ), 'objects' ) as $taxonomy ) {
			$taxonomies[] = array(
				'slug'     => $taxonomy->name,
				'label'    => (string) $taxonomy->labels->name,
				'locked'   => ! $module->may_configure( 'taxonomies', $taxonomy->name ),
				'defaults' => self::defaults( 'edit-' . $taxonomy->name ),
				'groups'   => array(
					array(
						'group'   => 'custom',
						'label'   => __( 'Custom', 'adminify' ),
						'options' => self::labels( AdminColumns::TERM_CUSTOM ),
					),
				),
			);
		}

		// WordPress's other lists, and the list table each is drawn by.
		$tables  = array(
			'media'    => array( 'upload', 'WP_Media_List_Table' ),
			'comments' => array( 'edit-comments', 'WP_Comments_List_Table' ),
			'users'    => array( 'users', 'WP_Users_List_Table' ),
		);
		$screens = array();
		foreach ( AdminColumns::SCREENS as $slug => $label ) {
			$screens[] = array(
				'slug'     => $slug,
				'label'    => __( $label, 'adminify' ), // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- labels of AdminColumns::SCREENS.
				'locked'   => ! $module->may_configure( 'screens', $slug ),
				'defaults' => self::defaults( $tables[ $slug ][0], '', $tables[ $slug ][1] ),
				'groups'   => array(
					array(
						'group'   => 'custom',
						'label'   => __( 'Custom', 'adminify' ),
						'options' => self::labels( AdminColumns::SCREEN_CUSTOM[ $slug ] ),
					),
				),
			);
		}

		return array(
			'postTypes'  => $post_types,
			'taxonomies' => $taxonomies,
			'screens'    => $screens,
		);
	}

	/**
	 * The columns a list has before this module changes it, key => label.
	 *
	 * @param string $screen_id `edit-<post type>`, `edit-<taxonomy>`, or another list's screen.
	 * @param string $post_type The post type, for a post list.
	 * @param string $class     The list table class, for another list.
	 * @return array<string, string>
	 */
	private static function defaults( string $screen_id, string $post_type = '', string $class = '' ): array {
		require_once ABSPATH . 'wp-admin/includes/class-wp-list-table.php';

		$screen = convert_to_screen( $screen_id );

		// WooCommerce adds its columns from its own list-table classes.
		if ( $post_type && function_exists( 'WC' ) && defined( 'WC_PLUGIN_FILE' ) ) {
			$classes = array(
				'product'     => array( 'class-wc-admin-list-table-products.php', 'WC_Admin_List_Table_Products' ),
				'shop_order'  => array( 'class-wc-admin-list-table-orders.php', 'WC_Admin_List_Table_Orders' ),
				'shop_coupon' => array( 'class-wc-admin-list-table-coupons.php', 'WC_Admin_List_Table_Coupons' ),
			);
			if ( isset( $classes[ $post_type ] ) ) {
				$file = dirname( WC_PLUGIN_FILE ) . '/includes/admin/list-tables/' . $classes[ $post_type ][0];
				if ( is_readable( $file ) ) {
					include_once $file;
					if ( class_exists( $classes[ $post_type ][1] ) ) {
						new $classes[ $post_type ][1]();
					}
				}
			}
		}

		// The list table's constructor hooks its columns onto the screen.
		$table = _get_list_table( '' !== $class ? $class : ( $post_type ? 'WP_Posts_List_Table' : 'WP_Terms_List_Table' ), array( 'screen' => $screen ) );
		if ( ! $table ) {
			return array();
		}

		$columns = (array) get_column_headers( $screen );
		unset( $columns['cb'], $columns['adminify_move'] );

		return array_map( 'strval', $columns );
	}

	/**
	 * Columns a post list can add, beyond its defaults: `[{ group, label,
	 * options: { type: label } }]`.
	 *
	 * @param string $post_type Post type.
	 * @return array<int, array>
	 */
	private static function groups( string $post_type ): array {
		$groups = array();

		// Categories and Tags are default columns of Posts already (categories,
		// tags): offered again here they could show twice.
		$defaults   = 'post' === $post_type ? array( 'category', 'post_tag' ) : array();
		$taxonomies = array();
		foreach ( get_object_taxonomies( $post_type, 'objects' ) as $taxonomy ) {
			if ( $taxonomy->show_ui && ! in_array( $taxonomy->name, $defaults, true ) ) {
				$taxonomies[ 'taxonomy-' . $taxonomy->name ] = (string) $taxonomy->labels->name;
			}
		}
		$groups[] = array(
			'group'   => 'taxonomy',
			'label'   => __( 'Taxonomy', 'adminify' ),
			'options' => $taxonomies,
		);

		$groups[] = array(
			'group'   => 'custom',
			'label'   => __( 'Custom', 'adminify' ),
			'options' => self::labels( AdminColumns::CUSTOM ),
		);

		$fields = Fields::of( $post_type );
		if ( $fields ) {
			$groups[] = array(
				'group'   => 'field',
				'label'   => __( 'Custom fields', 'adminify' ),
				'options' => $fields,
			);
		}

		return $groups;
	}

	/**
	 * Labels of the module's own columns, translated.
	 *
	 * @param array<string, string> $columns Key => English label.
	 * @return array<string, string>
	 */
	private static function labels( array $columns ): array {
		$out = array();
		foreach ( $columns as $type => $label ) {
			$out[ $type ] = __( $label, 'adminify' ); // phpcs:ignore WordPress.WP.I18n.NonSingularStringLiteralText -- labels of AdminColumns::CUSTOM and TERM_CUSTOM.
		}

		return $out;
	}
}
