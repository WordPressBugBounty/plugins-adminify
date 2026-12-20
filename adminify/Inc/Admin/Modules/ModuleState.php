<?php
/**
 * Module on/off state.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules;

use PXLBSAdminify\Inc\Admin\API\Services\Transfer\LegacyMigration;
use PXLBSAdminify\Inc\Admin\Shared\Pro;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Reads and writes which modules are on, as category => slug => 1|0, in one autoloaded option.
 * It is read on every request, front end included, so nothing else is stored in it.
 */
class ModuleState {

	/** Toggles only. Autoloaded: read on every request by the loader. */
	const OPTION = 'pxlbsadminify_modules';

	private static $instance = null;

	/** Request-level cache of the option. Null until first read. */
	private $state = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * The whole tree: category => id => 1|0.
	 *
	 * @return array<string, array<string, int>>
	 */
	public function all(): array {
		if ( null === $this->state ) {
			$state = get_option( self::OPTION, null );

			// First read after the upgrade: build the tree from the old scattered
			// paths once, then never look at them again.
			if ( null === $state ) {
				$state = $this->migrate();
			}

			// A category that is not a list (corrupt option) is dropped, not indexed into.
			$this->state = is_array( $state ) ? array_filter( $state, 'is_array' ) : array();
		}

		return $this->state;
	}

	/**
	 * Whether a module is on.
	 *
	 * @param string $id Module id.
	 */
	public function is_enabled( string $id ): bool {
		$module = ModuleRegistry::get( $id );
		if ( ! $module ) {
			return false;
		}

		// Always-on modules have no stored flag to consult.
		if ( ! empty( $module['always_on'] ) ) {
			return true;
		}

		// A Pro module never boots without a licence, whatever flag is stored.
		if ( ! empty( $module['pro'] ) && ! Pro::is_active() ) {
			return false;
		}

		$state    = $this->all();
		$category = (string) $module['category'];

		// Stored by bare slug inside its category — the id carries the category
		// too, and repeating it in the key would orphan every saved toggle.
		return ! empty( $state[ $category ][ (string) $module['slug'] ] );
	}

	/**
	 * Turn a module on or off. No write when the value already matches.
	 *
	 * @param string $id      Module id.
	 * @param bool   $enabled Desired state.
	 * @return bool Whether anything was written.
	 */
	public function set( string $id, bool $enabled ): bool {
		$module = ModuleRegistry::get( $id );
		if ( ! $module || ! empty( $module['always_on'] ) ) {
			return false;
		}

		if ( $this->is_enabled( $id ) === $enabled ) {
			return false;
		}

		$this->save(
			array(
				(string) $module['category'] => array( (string) $module['slug'] => $enabled ? 1 : 0 ),
			)
		);

		return true;
	}

	/**
	 * Turn several modules on or off with one read and one write, so parallel calls cannot clash.
	 *
	 * @param array<int, string> $ids     Module ids.
	 * @param bool               $enabled Desired state.
	 * @return array<int, string> The ids whose state changed.
	 */
	public function set_many( array $ids, bool $enabled ): array {
		$changes = array();
		$changed = array();

		foreach ( $ids as $id ) {
			$module = ModuleRegistry::get( (string) $id );
			if ( ! $module || ! empty( $module['always_on'] ) || $this->is_enabled( (string) $id ) === $enabled ) {
				continue;
			}

			$changes[ (string) $module['category'] ][ (string) $module['slug'] ] = $enabled ? 1 : 0;
			$changed[] = (string) $id;
		}

		if ( $changed ) {
			$this->save( $changes );
		}

		return $changed;
	}

	/**
	 * Apply a tree of toggles from a panel patch or an import, merged rather than replaced.
	 * Unknown ids are dropped so a stale export cannot bring back a removed module.
	 *
	 * @param mixed $tree category => id => truthy.
	 * @return array<string, array<string, int>> The tree as stored.
	 */
	public function apply( $tree ): array {
		$changes = array();

		foreach ( (array) $tree as $category => $modules ) {
			foreach ( (array) $modules as $slug => $value ) {
				// The tree is keyed by category and bare slug, as stored and as
				// exported, so the id is rebuilt from the pair.
				$module = ModuleRegistry::get( $category . '/' . $slug );
				if ( ! $module || ! empty( $module['always_on'] ) ) {
					continue;
				}
				// A Pro module is switched on only with a licence — the same
				// refusal set() callers get from ModulesManager::set_enabled().
				if ( ! empty( $value ) && ! empty( $module['pro'] ) && ! Pro::is_active() ) {
					continue;
				}
				// Trust the registry's category over the posted one.
				$changes[ (string) $module['category'] ][ (string) $module['slug'] ] = empty( $value ) ? 0 : 1;
			}
		}

		$this->save( $changes );

		return $this->state;
	}

	/**
	 * Save only the changed toggles, merged onto the option as it is now, so writers never clash.
	 *
	 * @param array<string, array<string, int|null>> $changes category => slug => 1|0, or null to remove.
	 */
	private function save( array $changes ): void {
		$stored = get_option( self::OPTION, false );
		$exists = false !== $stored;
		$tree   = is_array( $stored ) ? array_filter( $stored, 'is_array' ) : array();

		foreach ( $changes as $category => $slugs ) {
			foreach ( (array) $slugs as $slug => $value ) {
				if ( null === $value ) {
					unset( $tree[ (string) $category ][ (string) $slug ] );
					continue;
				}

				$tree[ (string) $category ][ (string) $slug ] = $value;
			}
		}

		if ( $exists ) {
			update_option( self::OPTION, $tree, true );
		} else {
			add_option( self::OPTION, $tree, '', true );
		}

		$this->state = $tree;
	}

	/**
	 * Build the tree once from v4's toggles (LegacyMigration::module_toggles()).
	 *
	 * @return array<string, array<string, int>>
	 */
	private function migrate(): array {
		$state = LegacyMigration::module_toggles();
		$this->save( $state );

		return $state;
	}
}
