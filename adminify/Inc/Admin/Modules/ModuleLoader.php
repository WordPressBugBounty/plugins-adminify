<?php
/**
 * Boots the modules that are switched on.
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
 * Boots the modules that are switched on, from one autoloaded option and no queries.
 * A module that is off is never loaded from disk.
 */
class ModuleLoader {

	private static $instance = null;

	/**
	 * Booted modules, keyed by id. Only ever holds what is switched on.
	 *
	 * @var array<string, BaseModule>
	 */
	private $booted = array();

	/** Whether boot() has already run this request. */
	private $has_booted = false;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		add_action( 'rest_api_init', array( $this, 'register_routes' ) );
		// Fire the lifecycle callbacks when the panel flips a switch.
		add_action( 'pxlbsadminify_module_toggled', array( $this, 'on_toggle' ), 10, 2 );

		// The admin builds on init @1, after plugins_loaded has fired, so boot right away.
		if ( did_action( 'plugins_loaded' ) ) {
			$this->boot();
			return;
		}

		add_action( 'plugins_loaded', array( $this, 'boot' ), 20 );
	}

	/** Instantiate and boot every active module. */
	public function boot(): void {
		if ( $this->has_booted ) {
			return;
		}
		$this->has_booted = true;

		$state = ModuleState::instance();

		$enabled = array();
		foreach ( ModuleRegistry::all() as $id => $meta ) {
			if ( ! empty( $meta['always_on'] ) || $state->is_enabled( (string) $id ) ) {
				$enabled[ (string) $id ] = $meta;
			}
		}

		// Module settings are not autoloaded, so prime them all in one query, missing ones included.
		if ( function_exists( 'wp_prime_option_caches' ) ) {
			$manager = ModulesManager::instance();
			wp_prime_option_caches( array_map( array( $manager, 'module_option' ), array_keys( $enabled ) ) );
		}

		foreach ( $enabled as $id => $meta ) {

			$module = $this->make( $meta );
			if ( ! $module ) {
				continue;
			}

			$this->booted[ (string) $id ] = $module;

			// One module (or its Pro half) that throws while booting must not take the site down with it.
			try {
				$module->boot();

				/**
				 * Fires once a module has booted; the Pro package attaches its halves here.
				 *
				 * @param string     $id     Module id, e.g. productivity/post-duplicator.
				 * @param BaseModule $module The booted module.
				 */
				do_action( 'pxlbsadminify_module_booted', (string) $id, $module );
			} catch ( \Throwable $e ) {
				error_log( sprintf( 'Adminify module %s failed to boot: %s', $id, $e->getMessage() ) ); // phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- otherwise the failure is silent.
				unset( $this->booted[ (string) $id ] );
			}
		}

		/**
		 * Fires once every active module has booted.
		 *
		 * @param array $booted id => BaseModule.
		 */
		do_action( 'pxlbsadminify_modules_booted', $this->booted );
	}

	/** Let active modules register their own REST routes. */
	public function register_routes(): void {
		// rest_api_init can fire before plugins_loaded @20 on an internal
		// dispatch, so make sure the modules exist before asking them.
		$this->boot();

		foreach ( $this->booted as $module ) {
			$module->register_routes();
		}
	}

	/**
	 * Run the lifecycle callback for a module the panel just toggled, booted this request or not.
	 *
	 * @param string $id      Module id.
	 * @param bool   $enabled New state.
	 */
	public function on_toggle( $id, $enabled ): void {
		$id   = (string) $id;
		$meta = ModuleRegistry::get( $id );
		if ( ! $meta ) {
			return;
		}

		$module = isset( $this->booted[ $id ] ) ? $this->booted[ $id ] : $this->make( $meta );
		if ( ! $module ) {
			return;
		}

		if ( $enabled ) {
			$module->on_enable();
			return;
		}

		$module->on_disable();
	}

	/** A booted module, or null when it is off. */
	public function get( string $id ) {
		return isset( $this->booted[ $id ] ) ? $this->booted[ $id ] : null;
	}

	/**
	 * A module's settings contract (key => default), whether it is on or off.
	 * An off module is built but not booted, so its Pro-only keys appear only while it is on.
	 *
	 * @param string $id Module id.
	 * @return array<string, mixed>
	 */
	public function settings_schema( string $id ): array {
		$module = $this->resolve( $id );

		return $module ? $module->settings_schema() : array();
	}

	/**
	 * A module by id, built but not booted when it is off, for imports and migration.
	 *
	 * @param string $id Module id.
	 * @return BaseModule|null
	 */
	public function resolve( string $id ) {
		$module = $this->get( $id );

		if ( ! $module ) {
			$meta   = ModuleRegistry::get( $id );
			$module = $meta ? $this->make( $meta ) : null;
		}

		return $module;
	}

	/**
	 * Everything currently booted.
	 *
	 * @return array<string, BaseModule>
	 */
	public function booted(): array {
		return $this->booted;
	}

	/**
	 * Build a module from its registry entry; a missing class is skipped so the admin stays up.
	 *
	 * @param array<string, mixed> $meta Registry entry.
	 * @return BaseModule|null
	 */
	private function make( array $meta ) {
		$class = $this->resolve_class( $meta );

		if ( '' === $class || ! class_exists( $class ) ) {
			return null;
		}

		$module = new $class( $meta );

		return $module instanceof BaseModule ? $module : null;
	}

	/**
	 * The module's class name; referencing it is what autoloads the file, only for enabled modules.
	 *
	 * @param array<string, mixed> $meta Registry entry.
	 * @return string Fully-qualified class name, or '' when none was declared.
	 */
	private function resolve_class( array $meta ): string {
		return ! empty( $meta['class'] ) ? (string) $meta['class'] : '';
	}
}
