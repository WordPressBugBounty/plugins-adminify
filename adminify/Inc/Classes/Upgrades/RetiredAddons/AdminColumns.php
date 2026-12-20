<?php
/**
 * The Admin Columns Editor add-on, as AddonAbsorber retires it.
 *
 * @package PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// Aliased: this file declares an AdminColumns of its own, the add-on half.
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\AdminColumns as AdminColumnsModule;

/**
 * Admin Columns Editor add-on → the Admin Columns module, copying its per-list column options.
 * Every list is copied, licensed or not: the module checks the licence when it reads.
 */
class AdminColumns {

	/** Plugin file, relative to the plugins folder. */
	const FILE = 'adminify-admin-columns/adminify-admin-columns.php';

	/** The module that replaces it. */
	const MODULE_ID = 'admin/admin-columns';

	/** Empty: convert() returns the module's settings by key. */
	const SETTING = '';

	/** The add-on's custom columns, its key => the module's. */
	const CUSTOM = array(
		'word_cound' => 'word_count',
		'word_count' => 'word_count',
		'permalink'  => 'permalink',
		'status'     => 'status',
	);

	/** Shown in the notice. */
	public static function name(): string {
		return __( 'Admin Columns Editor', 'adminify' );
	}

	/** Where its work is done now. */
	public static function new_home(): string {
		return __( 'Modules › Admin Columns', 'adminify' );
	}

	/**
	 * The add-on's lists as the module's settings. Empty when it saved none.
	 *
	 * @return array{post_types?: array, taxonomies?: array}
	 */
	public static function convert(): array {
		$out = array();

		foreach ( self::options( '_adminify_admin_columns_meta_' ) as $slug => $rows ) {
			$out['post_types'][ $slug ] = self::entry( $rows, self::known( get_option( '_adminify_admin_columns_' . $slug, array() ) ), false );
		}

		foreach ( self::options( '_adminify_admin_taxonomy_columns_meta_' ) as $slug => $rows ) {
			$out['taxonomies'][ $slug ] = self::entry( $rows, self::known( get_option( '_adminify_admin_taxonomy_columns_' . $slug, array() ) ), true );
		}

		return $out;
	}

	/**
	 * Options named `<prefix><slug>` that hold a list of shown columns, slug => rows.
	 * Decided by shape, not name, since some names collide (`meta_x` vs `x`).
	 *
	 * @param string $prefix Option name prefix.
	 * @return array<string, array>
	 */
	private static function options( string $prefix ): array {
		global $wpdb;

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- one-time read of another plugin's options by prefix.
		$names = $wpdb->get_col( $wpdb->prepare( "SELECT option_name FROM {$wpdb->options} WHERE option_name LIKE %s", $wpdb->esc_like( $prefix ) . '%' ) );

		$lists = array();
		foreach ( (array) $names as $name ) {
			$slug  = sanitize_key( substr( (string) $name, strlen( $prefix ) ) );
			$value = get_option( $name );

			if ( '' === $slug || ! is_array( $value ) || ! $value || array_values( $value ) !== $value ) {
				continue;
			}

			$first = reset( $value );
			if ( is_array( $first ) && isset( $first['name'] ) ) {
				$lists[ $slug ] = $value;
			}
		}

		return $lists;
	}

	/**
	 * A list's default column keys from its snapshot — grouped (posts) or flat
	 * (taxonomies).
	 *
	 * @param mixed $snapshot Stored snapshot.
	 * @return array<int, string>
	 */
	private static function known( $snapshot ): array {
		if ( ! is_array( $snapshot ) ) {
			return array();
		}

		foreach ( $snapshot as $group ) {
			if ( is_array( $group ) && isset( $group['options'] ) && is_array( $group['options'] ) ) {
				return array_map( 'strval', array_keys( $group['options'] ) );
			}
		}

		return array_map( 'strval', array_keys( $snapshot ) );
	}

	/**
	 * One list's rows as the module's entry.
	 *
	 * @param array              $rows     The add-on's shown columns.
	 * @param array<int, string> $known    Its default column keys.
	 * @param bool               $taxonomy Whether it is a taxonomy's.
	 * @return array
	 */
	private static function entry( array $rows, array $known, bool $taxonomy ): array {
		$columns = array();

		foreach ( $rows as $row ) {
			$name = is_array( $row ) ? sanitize_key( (string) ( $row['name'] ?? '' ) ) : '';
			if ( '' === $name ) {
				continue;
			}

			$width = isset( $row['width'] ) && is_array( $row['width'] ) ? $row['width'] : array();

			if ( 'function' === $name || 'shortcode' === $name ) {
				$group = $name;
			} elseif ( isset( self::CUSTOM[ $name ] ) ) {
				$group = 'custom';
				$name  = self::CUSTOM[ $name ];
			} elseif ( 0 === strpos( $name, 'taxonomy-' ) ) {
				$group = 'taxonomy';
			} elseif ( ! $known || in_array( $name, $known, true ) ) {
				$group = 'default';
			} else {
				// Neither a default nor one of the add-on's own: an ACF or Pods field.
				$group = 'field';
			}

			$columns[] = array(
				'key'       => in_array( $group, array( 'function', 'shortcode' ), true ) ? '' : $name,
				'type'      => $name,
				'group'     => $group,
				'label'     => (string) ( $row['label'] ?? '' ),
				'width'     => (string) ( $width['value'] ?? '' ),
				'unit'      => (string) ( $width['unit'] ?? '%' ),
				'function'  => (string) ( $row['function_name'] ?? '' ),
				'shortcode' => (string) ( $row['shortcode_name'] ?? '' ),
			);
		}

		// Trusted: these are values an admin already saved, moving house.
		return AdminColumnsModule::clean_entry(
			array(
				'columns' => $columns,
				'known'   => $known,
			),
			array(),
			$taxonomy,
			true
		);
	}
}
