<?php
/**
 * Static module registry.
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
 * The one list of every module, read from each `<category>/<Folder>/module.json`; data only.
 * Cached in an autoloaded option and re-swept only when the plugin's files change.
 */
class ModuleRegistry {

	/** The discovered modules, kept between requests. Autoloaded. */
	const CACHE_OPTION = 'pxlbsadminify_module_manifests';

	/**
	 * Definitions, cached for the request.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static $definitions = null;

	/**
	 * Definitions after the registry filter, plus the callbacks hooked when it ran.
	 * The filter re-runs when those change, so a late add-on is never missed.
	 *
	 * @var array<string, array<string, mixed>>|null
	 */
	private static $filtered = null;

	/** @var array */
	private static $hooked = array();

	/**
	 * Every module, from the stored copy while the plugin version and this file's mtime match.
	 * WP_DEBUG skips the copy so manifest edits show on the next request.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function definitions(): array {
		if ( null !== self::$definitions ) {
			return self::$definitions;
		}

		$debug   = defined( 'WP_DEBUG' ) && WP_DEBUG;
		$key     = ( defined( 'PXLBSADMINIFY_VER' ) ? PXLBSADMINIFY_VER : '' ) . ':' . filemtime( __FILE__ );
		$cache   = $debug ? null : get_option( self::CACHE_OPTION );
		$modules = null;

		if ( is_array( $cache ) && isset( $cache['key'], $cache['modules'] ) && $key === $cache['key'] && is_array( $cache['modules'] ) ) {
			$modules = $cache['modules'];
			foreach ( $modules as $id => $entry ) {
				$modules[ $id ]['dir'] = __DIR__ . '/' . $entry['dir'];
			}
		}

		if ( null === $modules ) {
			$modules = self::discover();

			// An empty sweep is a failed one — try again next request.
			if ( ! $debug && $modules ) {
				$stored = $modules;
				foreach ( $stored as $id => $entry ) {
					$stored[ $id ]['dir'] = substr( $entry['dir'], strlen( __DIR__ ) + 1 );
				}
				update_option(
					self::CACHE_OPTION,
					array(
						'key'     => $key,
						'modules' => $stored,
					),
					true
				);
			}
		}

		// Map each module's namespace to its folder; nothing loads until a class is used.
		foreach ( $modules as $entry ) {
			$namespace = substr( $entry['class'], 0, (int) strrpos( $entry['class'], '\\' ) );
			if ( '' !== $namespace ) {
				ModuleAutoloader::add( $namespace, $entry['dir'] );
			}
		}

		self::$definitions = $modules;
		return $modules;
	}

	/**
	 * Read every module.json from the category folders without loading any module class.
	 * Order: ModuleCatalog categories, then manifest `position`, then folder name.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function discover(): array {
		$modules = array();
		$classes = array();

		foreach ( array_keys( ModuleCatalog::categories() ) as $category ) {
			// The folder is StudlyCase (LoginAccess), the category stays the
			// slug it is stored and served under (login-access).
			$manifests = glob( __DIR__ . '/' . ModuleCatalog::folder( $category ) . '/*/module.json' );
			if ( ! $manifests ) {
				continue;
			}

			sort( $manifests );

			// Read them all first, so the category can be ordered by each
			// manifest's `position` before anything is registered.
			$entries = array();
			foreach ( $manifests as $manifest ) {
				$entry = self::read_manifest( $manifest );
				if ( $entry ) {
					$entries[ $manifest ] = $entry;
				}
			}
			uasort(
				$entries,
				static function ( $a, $b ) {
					$by_position = ( $a['position'] ?? PHP_INT_MAX ) <=> ( $b['position'] ?? PHP_INT_MAX );
					return 0 !== $by_position ? $by_position : strcmp( $a['dir'], $b['dir'] );
				}
			);

			foreach ( $entries as $manifest => $entry ) {
				$entry['category'] = $category;
				// The id is category/slug, so the same slug in two categories makes two modules.
				$entry['id'] = $category . '/' . $entry['slug'];

				if ( isset( $modules[ $entry['id'] ] ) ) {
					self::conflict(
						sprintf(
							/* translators: 1: module id, 2: manifest path */
							__( 'Two modules claim the id %1$s. %2$s was skipped.', 'adminify' ),
							$entry['id'],
							$manifest
						)
					);
					continue;
				}

				// A shared class would make the second module silently run the first one's code.
				if ( isset( $classes[ $entry['class'] ] ) ) {
					self::conflict(
						sprintf(
							/* translators: 1: class name, 2: module id, 3: module id */
							__( 'Modules %2$s and %3$s both declare the class %1$s. %3$s was skipped.', 'adminify' ),
							$entry['class'],
							$classes[ $entry['class'] ],
							$entry['id']
						)
					);
					continue;
				}

				$classes[ $entry['class'] ] = $entry['id'];
				$modules[ $entry['id'] ]    = $entry;
			}
		}

		return $modules;
	}

	/**
	 * Report a manifest that could not be registered: logged under WP_DEBUG_LOG, shown under WP_DEBUG.
	 *
	 * @param string $message What is wrong.
	 */
	private static function conflict( string $message ): void {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			error_log( '[adminify] module conflict: ' . $message ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- debug logging, only with WP_DEBUG_LOG on.
		}

		if ( ! defined( 'WP_DEBUG' ) || ! WP_DEBUG || ! function_exists( 'add_action' ) ) {
			return;
		}

		add_action(
			'admin_notices',
			static function () use ( $message ) {
				printf(
					'<div class="notice notice-error"><p><strong>Adminify:</strong> %s</p></div>',
					esc_html( $message )
				);
			}
		);
	}

	/**
	 * Turn one module.json into a registry entry; one without `slug` and `class` is skipped.
	 *
	 * @param string $manifest Absolute path to module.json.
	 * @return array<string, mixed>|null
	 */
	private static function read_manifest( string $manifest ) {
		$meta = json_decode( (string) file_get_contents( $manifest ), true );

		if ( ! is_array( $meta ) || empty( $meta['slug'] ) || empty( $meta['class'] ) ) {
			return null;
		}

		$dir = dirname( $manifest );

		$entry = array(
			// The id is category/slug and is stamped on in discover(), which is
			// the only place that knows the category.
			'slug'    => (string) $meta['slug'],
			// Untranslated, like `description` below — see translate().
			'name'    => (string) $meta['name'],
			'class'   => (string) $meta['class'],
			// Where the module lives. The class is required from here on demand,
			// and a module can load its own assets relative to it.
			'dir'     => $dir,
			'version' => isset( $meta['version'] ) ? (string) $meta['version'] : '1.0.0',
		);

		if ( isset( $meta['description'] ) ) {
			$entry['description'] = (string) $meta['description'];
		}

		if ( isset( $meta['links'] ) ) {
			$entry['links'] = (array) $meta['links'];
		}

		// `page` names the module's own admin page; without it the card's gear opens the drawer.
		if ( ! empty( $meta['page'] ) ) {
			$entry['page'] = (string) $meta['page'];
		}

		// Some screens are not an admin.php?page= slug — a post type's list
		// table, for one. Such a module names the admin-relative URL instead.
		if ( ! empty( $meta['page_url'] ) ) {
			$entry['page_url'] = (string) $meta['page_url'];
		}

		// Where the card sits in its category: lower first. Optional — modules
		// without one follow, alphabetically. See discover().
		if ( isset( $meta['position'] ) && is_numeric( $meta['position'] ) ) {
			$entry['position'] = (int) $meta['position'];
		}

		foreach ( array( 'pro', 'always_on', 'upcoming' ) as $flag ) {
			if ( ! empty( $meta[ $flag ] ) ) {
				$entry[ $flag ] = true;
			}
		}
		if ( ! empty( $meta['legacy_path'] ) && is_array( $meta['legacy_path'] ) ) {
			$entry['legacy_path'] = array_values( $meta['legacy_path'] );
		}

		// Related modules by id; an empty list is kept, as it means "none".
		if ( isset( $meta['related'] ) && is_array( $meta['related'] ) ) {
			$entry['related'] = array_values(
				array_filter(
					array_map(
						static function ( $ref ) {
							return is_string( $ref ) ? strtolower( (string) preg_replace( '#[^A-Za-z0-9/_-]#', '', $ref ) ) : '';
						},
						$meta['related']
					)
				)
			);
		}

		return $entry;
	}

	/**
	 * An entry with its display strings translated, the way core translates block.json.
	 * Done on request so front-end requests make no gettext calls; add-on entries pass unchanged.
	 *
	 * @param array<string, mixed> $entry Registry entry.
	 * @return array<string, mixed>
	 */
	public static function translate( array $entry ): array {
		// An object, as core reads one: an array schema means "a list of".
		return translate_settings_using_i18n_schema(
			(object) array(
				'name'        => 'Module name',
				'description' => 'Module description',
			),
			$entry,
			'adminify'
		);
	}

	/**
	 * Every module, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function all(): array {
		global $wp_filter;

		$hooked = isset( $wp_filter['pxlbsadminify_module_registry'] ) ? $wp_filter['pxlbsadminify_module_registry']->callbacks : array();

		if ( null === self::$filtered || $hooked !== self::$hooked ) {
			self::$hooked = $hooked;

			/**
			 * Filter the module registry — this is where an add-on registers itself.
			 *
			 * @param array $modules id => entry.
			 */
			self::$filtered = apply_filters( 'pxlbsadminify_module_registry', self::definitions() );
		}

		return self::$filtered;
	}

	/**
	 * A single entry.
	 *
	 * @param string $id Module id.
	 * @return array<string, mixed>|null
	 */
	public static function get( string $id ) {
		$modules = self::all();
		return isset( $modules[ $id ] ) ? $modules[ $id ] : null;
	}

	/**
	 * Entries the settings panel lists — everything except the always-on ones.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function toggleable(): array {
		return array_filter(
			self::all(),
			static function ( $module ) {
				return empty( $module['always_on'] );
			}
		);
	}

	/**
	 * Toggleable entries grouped by category, in ModuleCatalog's category order.
	 *
	 * @return array<string, array<int, array<string, mixed>>>
	 */
	public static function by_category(): array {
		$grouped = array();
		// Seed every category so the rail renders a zero count rather than nothing.
		foreach ( array_keys( ModuleCatalog::categories() ) as $slug ) {
			$grouped[ $slug ] = array();
		}

		foreach ( self::toggleable() as $module ) {
			$category = isset( $module['category'] ) ? $module['category'] : 'general';
			if ( ! isset( $grouped[ $category ] ) ) {
				$grouped[ $category ] = array();
			}
			$grouped[ $category ][] = $module;
		}

		return $grouped;
	}
}
