<?php
/**
 * Lists a settings field offers to choose from.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Post types, taxonomies and roles as [['slug' => …, 'label' => …], …], built only when asked.
 * A module names the lists it needs in settings_options() and gets them with its settings.
 */
class SettingsOptions {

	/*
	 * Names settings_options() may return; use the constants, as a mistyped string is silently skipped.
	 */
	const POST_TYPES = 'postTypes';
	const TAXONOMIES = 'taxonomies';
	const ROLES      = 'roles';
	/** Key holding a module's own values — see collect(). */
	const CUSTOM = 'custom';

	/**
	 * The lists behind the requested keys, plus the module's own `custom` values by name.
	 * An unknown key is skipped, so a newer add-on loses one field rather than the screen.
	 *
	 * @param array<int|string, mixed> $keys e.g. [self::POST_TYPES, self::CUSTOM => ['name' => 'text']].
	 * @return array<string, mixed>
	 */
	public static function collect( array $keys ): array {
		$options = array();
		$custom  = isset( $keys[ self::CUSTOM ] ) && is_array( $keys[ self::CUSTOM ] ) ? $keys[ self::CUSTOM ] : array();

		foreach ( $keys as $name => $key ) {
			if ( self::CUSTOM === $name ) {
				continue;
			}

			$key    = (string) $key;
			$method = self::provider( $key );

			if ( ! $method ) {
				continue;
			}

			// Not cached: post types and taxonomies register throughout `init`, so an early answer
			// goes stale.
			$options[ $key ] = self::$method();
		}

		return $options + $custom;
	}

	/**
	 * Just the slugs of a list, for dropping stored slugs the list no longer offers.
	 * Call it late: a module booting on `init` has not yet seen post types registered later.
	 *
	 * @param string $key Provider key, e.g. 'postTypes'.
	 * @return array<int, string>
	 */
	public static function slugs( string $key ): array {
		$options = self::collect( array( $key ) );

		return isset( $options[ $key ] ) ? array_column( $options[ $key ], 'slug' ) : array();
	}

	/**
	 * Sanitized slugs, kept only if the list behind $key offers them; with no key, only empties drop.
	 *
	 * @param mixed       $value Slug or slugs.
	 * @param string|null $key   Provider key, e.g. 'postTypes'.
	 * @return array<int, string>
	 */
	public static function clean_slugs( $value, ?string $key = null ): array {
		$slugs = array_map( 'sanitize_key', (array) $value );

		return null === $key ? array_values( array_filter( $slugs ) ) : array_values( array_intersect( $slugs, self::slugs( $key ) ) );
	}

	/**
	 * Method name behind a key, or '' when there is none.
	 *
	 * @param string $key Provider key.
	 * @return string
	 */
	private static function provider( string $key ): string {
		$providers = array(
			self::POST_TYPES => 'post_types',
			self::TAXONOMIES => 'taxonomies',
			self::ROLES      => 'roles',
		);

		return isset( $providers[ $key ] ) ? $providers[ $key ] : '';
	}

	/**
	 * Post types with an admin UI, minus attachments and block/template types.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function post_types(): array {
		$skip  = array( 'attachment', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation' );
		$types = array();

		foreach ( get_post_types( array( 'show_ui' => true ), 'objects' ) as $type ) {
			if ( in_array( $type->name, $skip, true ) ) {
				continue;
			}

			$types[] = array(
				'slug'  => (string) $type->name,
				'label' => (string) ( $type->labels->name ?? $type->name ),
			);
		}

		return $types;
	}

	/**
	 * Taxonomies with an admin UI.
	 *
	 * @return array<int, array<string, string>>
	 */
	private static function taxonomies(): array {
		$taxonomies = array();

		foreach ( get_taxonomies( array( 'show_ui' => true ), 'objects' ) as $taxonomy ) {
			$taxonomies[] = array(
				'slug'  => (string) $taxonomy->name,
				'label' => (string) ( $taxonomy->labels->name ?? $taxonomy->name ),
			);
		}

		return $taxonomies;
	}

	/**
	 * Editable roles.
	 *
	 * @return array<int, array<string, string>>
	 */
	public static function roles(): array {
		if ( ! function_exists( 'get_editable_roles' ) ) {
			require_once ABSPATH . 'wp-admin/includes/user.php';
		}

		$roles = array();

		foreach ( get_editable_roles() as $slug => $role ) {
			$roles[] = array(
				'slug'  => (string) $slug,
				'label' => (string) ( isset( $role['name'] ) ? translate_user_role( $role['name'] ) : $slug ),
			);
		}

		return $roles;
	}
}
