<?php
/**
 * Module catalog, enabled state and per-module settings storage.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules;

use PXLBSAdminify\Inc\Admin\Shared\Pro;

use PXLBSAdminify\Inc\Helpers\NavigationHelper;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Module catalog, enabled state and per-module bulk storage for the settings panel.
 * Metadata comes from ModuleRegistry; toggles are stored by ModuleState.
 */
class ModulesManager {

	/** A module's bulk data is stored as this prefix + its id. Not autoloaded. */
	const MODULE_OPTION_PREFIX = 'pxlbsadminify_module_';

	/** Used for whatever a module's `module.json` does not set under `links`. */
	const DEFAULT_LINKS = array(
		'video' => NavigationHelper::TUTORIALS_URL,
		'docs'  => NavigationHelper::DOCS_URL,
	);

	private static $instance = null;

	/** id => module, taken from the registry on first use. */
	private $index = null;

	public static function instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	// Catalog.

	/**
	 * The catalog grouped by category slug, every category seeded so an empty one still renders.
	 *
	 * @return array category slug => list of modules
	 */
	public function catalog() {
		return ModuleRegistry::by_category();
	}

	/**
	 * id => module with its category folded in, cached from ModuleRegistry::toggleable().
	 *
	 * @return array
	 */
	private function index() {
		if ( null === $this->index ) {
			$this->index = ModuleRegistry::toggleable();
		}
		return $this->index;
	}

	/**
	 * A single module's catalog entry.
	 *
	 * @param string $id Module id.
	 * @return array|null
	 */
	public function get( $id ) {
		$index = $this->index();
		return isset( $index[ $id ] ) ? $index[ $id ] : null;
	}

	/**
	 * Whether an id names a real module. Cheap enough to call before any save.
	 *
	 * @param string $id Module id.
	 * @return bool
	 */
	public function is_valid_key( $id ) {
		$index = $this->index();
		return is_string( $id ) && isset( $index[ $id ] );
	}

	/**
	 * Modules for one category, or every category when $category is null.
	 *
	 * @param string|null $category Category slug.
	 * @return array List of modules, or category slug => list of modules.
	 */
	public function get_by_category( $category = null ) {
		$catalog = $this->catalog();

		if ( null !== $category ) {
			if ( ! isset( $catalog[ $category ] ) ) {
				return array();
			}
			$catalog = array( $category => $catalog[ $category ] );
		}

		$grouped = array();
		foreach ( $catalog as $slug => $modules ) {
			$grouped[ $slug ] = array();
			foreach ( $modules as $module ) {
				$grouped[ $slug ][] = $this->present( $module, $slug );
			}
		}

		return null === $category ? $grouped : $grouped[ $category ];
	}

	/** How many modules each category holds — powers the rail's count badges. */
	public function counts() {
		$counts = array();
		foreach ( $this->catalog() as $slug => $modules ) {
			$counts[ $slug ] = count( $modules );
		}
		return $counts;
	}

	// Per-module bulk data.

	/**
	 * Option name for a module's bulk data, e.g. `pxlbsadminify_module_admin_demo`.
	 * The category is in the name so two categories can share a slug without sharing data.
	 *
	 * @param string $id Module id.
	 * @return string
	 */
	public function module_option( $id ) {
		// ModuleRegistry, not $this->get(): that one hides always-on modules,
		// and those store data like any other.
		$module   = ModuleRegistry::get( (string) $id );
		$category = $module && ! empty( $module['category'] ) ? $module['category'] : '';
		$slug     = $module && ! empty( $module['slug'] ) ? $module['slug'] : (string) $id;

		// The id already reads category/slug; the option spells the same pair with
		// underscores rather than repeating the category.
		$name = '' === $category ? $slug : $category . '_' . $slug;

		return self::MODULE_OPTION_PREFIX . str_replace( '-', '_', $name );
	}

	/**
	 * A module's bulk data (rule lists, snippets, trees), stored per module and never autoloaded.
	 * Toggles do not live here; they stay in the shared option the runtime boots from.
	 *
	 * @param string $id      Module id.
	 * @param mixed  $default Returned for an unknown module or an empty option.
	 * @return mixed
	 */
	public function module_data( $id, $default = array() ) {
		if ( ! $this->is_valid_key( $id ) ) {
			return $default;
		}
		return get_option( $this->module_option( $id ), $default );
	}

	/**
	 * Replace a module's bulk data.
	 *
	 * @param string $id   Module id.
	 * @param mixed  $data Data to store.
	 * @return bool|\WP_Error True on write, false when already identical.
	 */
	public function save_module_data( $id, $data ) {
		if ( ! $this->is_valid_key( $id ) ) {
			return new \WP_Error( 'rest_not_found', __( 'Unknown module.', 'adminify' ), array( 'status' => 404 ) );
		}

		$option = $this->module_option( $id );

		// add_option() first so the row is created with autoload off; update_option()
		// alone would default it to on for a key that does not exist yet.
		if ( false === get_option( $option, false ) && false !== $data ) {
			return add_option( $option, $data, '', false );
		}

		return update_option( $option, $data, false );
	}

	/**
	 * Remove a module's bulk data, so its settings read their defaults again.
	 *
	 * @param string $id Module id.
	 * @return bool True when something was deleted.
	 */
	public function delete_module_data( $id ) {
		return $this->is_valid_key( $id ) && delete_option( $this->module_option( $id ) );
	}

	// State.

	/** Resolve a module's toggle. ModuleState owns the storage. */
	private function is_enabled( $module ) {
		return ModuleState::instance()->is_enabled( $module['id'] );
	}

	/**
	 * Turn a catalog entry into the shape the panel consumes.
	 *
	 * @param array  $module   Catalog entry.
	 * @param string $category Owning category slug.
	 * @return array
	 */
	private function present( $module, $category ) {
		$module = ModuleRegistry::translate( $module );

		return array(
			'id'          => $module['id'],
			'name'        => $module['name'],
			'description' => $module['description'],
			'category'    => $category,
			'pro'         => ! empty( $module['pro'] ),
			// Built but not released yet (manifest "upcoming"): the panel marks it.
			'upcoming'    => ! empty( $module['upcoming'] ),
			'enabled'     => $this->is_enabled( $module ),
			// Lets the import preview read a module's state straight out of a file:
			// the same [modules][category][id] location all_settings() exports.
			'path'        => array( 'modules', $category, $module['slug'] ),
			// Empty for a module without a page of its own: the panel then opens
			// its settings drawer rather than navigating away.
			'pageUrl'     => $this->page_url( $module ),
			'links'       => $this->links( $module ),
			// null: the manifest names none, so the drawer shows the category.
			'related'     => isset( $module['related'] ) ? $this->related( $module ) : null,
		);
	}

	/**
	 * A manifest's `related` ids, minus unknown ids, always-on modules and the module itself.
	 *
	 * @param array $module Catalog entry.
	 * @return string[]
	 */
	private function related( $module ) {
		$known = ModuleRegistry::toggleable();

		$ids = array_filter(
			(array) $module['related'],
			static function ( $id ) use ( $known ) {
				return isset( $known[ $id ] );
			}
		);

		return array_values( array_diff( array_unique( $ids ), array( $module['id'] ) ) );
	}

	/**
	 * URL of a module's own screen: its `page` slug, or `page_url` for a screen WordPress renders.
	 *
	 * @param array $module Catalog entry.
	 * @return string
	 */
	private function page_url( $module ) {
		if ( ! empty( $module['page'] ) ) {
			return admin_url( 'admin.php?page=' . $module['page'] );
		}

		if ( ! empty( $module['page_url'] ) ) {
			return admin_url( (string) $module['page_url'] );
		}

		return '';
	}

	/**
	 * A module's video / docs URLs from module.json, falling back to the site-wide ones.
	 * Every key must be present: the panel always renders both buttons.
	 *
	 * @param array $module Catalog entry.
	 * @return array
	 */
	private function links( $module ) {
		$links = isset( $module['links'] ) ? array_filter( (array) $module['links'], 'is_string' ) : array();

		// module.json stores docs as a path under DOCS_ROOT.
		if ( isset( $links['docs'] ) && 0 === strpos( $links['docs'], '/' ) ) {
			$links['docs'] = NavigationHelper::DOCS_ROOT . $links['docs'];
		}

		return array_merge( self::DEFAULT_LINKS, $links );
	}

	/**
	 * Flip a module on or off; the id is checked first and an unchanged state skips the write.
	 *
	 * @param string $id      Module id.
	 * @param bool   $enabled Desired state.
	 * @return array|\WP_Error The saved module, or why it could not be saved.
	 */
	public function set_enabled( $id, $enabled ) {
		$module = $this->get( $id );

		if ( ! $module ) {
			return new \WP_Error( 'rest_not_found', __( 'Unknown module.', 'adminify' ), array( 'status' => 404 ) );
		}
		// Pro modules are refused only on a free site, so they can be switched once licensed.
		if ( ! empty( $module['pro'] ) && ! Pro::is_active() ) {
			return new \WP_Error( 'rest_forbidden', __( 'This module needs a Pro licence.', 'adminify' ), array( 'status' => 403 ) );
		}

		$enabled = (bool) $enabled;

		// set() is a no-op when the value already matches, so an idempotent
		// toggle costs no write and fires no hook.
		if ( ModuleState::instance()->set( $id, $enabled ) ) {
			/**
			 * Fires after a module is toggled.
			 *
			 * @param string $id      Module id.
			 * @param bool   $enabled New state.
			 */
			do_action( 'pxlbsadminify_module_toggled', $id, $enabled );
		}

		return $this->present( $module, $module['category'] );
	}

	/**
	 * Turn several modules on or off in one write ("Enable all").
	 * Modules that cannot be switched are skipped and reported instead of failing the rest.
	 *
	 * @param array<int, string> $ids     Module ids.
	 * @param bool               $enabled New state.
	 * @return array{modules: array<int, array>, skipped: array<int, string>}
	 */
	public function set_enabled_many( array $ids, $enabled ) {
		$enabled = (bool) $enabled;
		$valid   = array();
		$skipped = array();

		foreach ( array_unique( array_map( 'strval', $ids ) ) as $id ) {
			$module = $this->get( $id );

			if ( ! $module || ( ! empty( $module['pro'] ) && ! Pro::is_active() ) ) {
				$skipped[] = $id;
				continue;
			}

			$valid[ $id ] = $module;
		}

		foreach ( ModuleState::instance()->set_many( array_keys( $valid ), $enabled ) as $id ) {
			/** This fires from set_enabled() too — see there. */
			do_action( 'pxlbsadminify_module_toggled', $id, $enabled );
		}

		$modules = array();
		foreach ( $valid as $module ) {
			$modules[] = $this->present( $module, $module['category'] );
		}

		return array(
			'modules' => $modules,
			'skipped' => $skipped,
		);
	}

	// Frontend.

	/**
	 * Everything the panel needs to paint the module browser on first render,
	 * so it does not have to fetch the catalog before showing anything.
	 *
	 * @return array
	 */
	public function localized_data() {
		$counts     = $this->counts();
		$categories = array();

		foreach ( ModuleCatalog::categories() as $slug => $label ) {
			$categories[] = array(
				'slug'  => $slug,
				'label' => $label,
				'count' => isset( $counts[ $slug ] ) ? $counts[ $slug ] : 0,
			);
		}

		return array(
			'categories' => $categories,
			// Same shape as GET /modules; seeds the panel's query cache so it paints without a request.
			'modules'    => $this->get_by_category(),
		);
	}
}
