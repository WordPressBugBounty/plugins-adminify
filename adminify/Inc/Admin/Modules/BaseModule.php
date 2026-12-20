<?php
/**
 * Abstract module base.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules;

use PXLBSAdminify\Inc\Admin\Shared\Pro;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base class every module extends; metadata comes from ModuleRegistry, behaviour from boot().
 * Keep constructors empty: the file loads only when the module is on, and hooks belong in boot().
 */
abstract class BaseModule {

	/** Post types a module's post-type field offers without a licence. */
	const FREE_POST_TYPES = array( 'post', 'page' );

	/**
	 * Registry entry for this module.
	 *
	 * @var array<string, mixed>
	 */
	protected $meta;

	/**
	 * settings(), built once. Null until first read or after a change.
	 *
	 * @var array<string, mixed>|null
	 */
	private $settings_cache = null;

	/** Whether settings() has hooked the option's write actions. */
	private $watching_settings = false;

	/**
	 * @param array<string, mixed> $meta Registry entry.
	 */
	public function __construct( array $meta = array() ) {
		$this->meta = $meta;
	}

	/** Unique module id, as used in storage and the REST API. */
	public function id(): string {
		return (string) ( $this->meta['id'] ?? '' );
	}

	/** Owning category slug. */
	public function category(): string {
		return (string) ( $this->meta['category'] ?? '' );
	}

	/** Human-readable name. */
	public function name(): string {
		return (string) ( ModuleRegistry::translate( $this->meta )['name'] ?? $this->id() );
	}

	/** Description shown in the module browser. */
	public function description(): string {
		return (string) ( ModuleRegistry::translate( $this->meta )['description'] ?? '' );
	}

	/** Whether the module needs a Pro licence. */
	public function is_pro(): bool {
		return ! empty( $this->meta['pro'] );
	}

	/**
	 * Whether this site has an active Pro licence (is_pro() asks if the module itself is Pro-only).
	 * Uses Shared\Pro, the same source as the panel's `isPro`, so the UI lock and PHP gate agree.
	 */
	protected function has_pro_licence(): bool {
		return Pro::is_active();
	}

	/**
	 * Post types picked in settings, limited to FREE_POST_TYPES without a licence (storage keeps all).
	 *
	 * @param string $key             Settings key holding the slugs.
	 * @param bool   $registered_only Drop slugs no longer registered — off for a
	 *                                module that boots before plugins register theirs.
	 * @return array<int, string>
	 */
	protected function chosen_post_types( string $key = 'post_types', bool $registered_only = false ): array {
		$settings = $this->settings();
		$chosen   = ! empty( $settings[ $key ] ) ? (array) $settings[ $key ] : array();

		if ( $registered_only ) {
			$chosen = array_intersect( $chosen, SettingsOptions::slugs( SettingsOptions::POST_TYPES ) );
		}

		if ( ! $this->has_pro_licence() ) {
			$chosen = array_intersect( $chosen, static::FREE_POST_TYPES );
		}

		return array_values( $chosen );
	}

	/** Version from module.json. */
	public function version(): string {
		return (string) ( $this->meta['version'] ?? '1.0.0' );
	}

	/**
	 * Absolute path to this module's folder, set by ModuleRegistry from the manifest's location.
	 */
	public function dir(): string {
		return (string) ( $this->meta['dir'] ?? '' );
	}

	/**
	 * This module's settings as key => default; the generic settings routes store only these keys.
	 * Each default's type is the field's type, so a bool default is always stored as a bool.
	 *
	 * @return array<string, mixed>
	 */
	public function settings_defaults(): array {
		return array();
	}

	/**
	 * Option lists this module's fields need, by SettingsOptions key; own values go under CUSTOM.
	 * They are sent only when the module's panel is opened, so unused lists cost nothing.
	 *
	 * @return array<int|string, mixed>
	 */
	public function settings_options(): array {
		return array();
	}

	/**
	 * Clean one incoming setting before every save (endpoint, .json import, v4 migration).
	 * Return null to cast it to its default's shape; HTML, code or nested fields return their own value.
	 *
	 * @param string $key   Setting key, already declared in the schema.
	 * @param mixed  $value Incoming value.
	 * @return mixed|null Cleaned value, or null for the default cleaning.
	 */
	public function clean_setting( string $key, $value ) {
		return null;
	}

	/**
	 * The fields this module stores, with Pro's keys added through the filter below.
	 * Final so the free build never names a Pro field; declare fields in settings_defaults().
	 *
	 * @return array<string, mixed>
	 */
	final public function settings_schema(): array {
		/**
		 * Filter a module's stored fields.
		 *
		 * @param array       $defaults key => default value.
		 * @param string      $id       Module id, e.g. productivity/post-duplicator.
		 * @param BaseModule  $module   The module itself.
		 */
		return (array) apply_filters(
			'pxlbsadminify_module_settings_defaults',
			$this->settings_defaults(),
			$this->id(),
			$this
		);
	}

	/**
	 * The option lists this module's fields need, Pro's included (same split as settings_schema()).
	 *
	 * @return array<int, string>
	 */
	final public function settings_option_keys(): array {
		/**
		 * Filter which option lists travel with a module's settings.
		 *
		 * @param array      $keys   Provider keys, e.g. [SettingsOptions::POST_TYPES].
		 * @param string     $id     Module id.
		 * @param BaseModule $module The module itself.
		 */
		return (array) apply_filters(
			'pxlbsadminify_module_settings_options',
			$this->settings_options(),
			$this->id(),
			$this
		);
	}

	/**
	 * Stored settings over the defaults; only declared keys survive.
	 *
	 * @return array<string, mixed>
	 */
	public function settings(): array {
		// Read on hot paths, so cached until the option or declared fields change.
		if ( null !== $this->settings_cache ) {
			return $this->settings_cache;
		}

		$defaults = $this->settings_schema();

		$this->settings_cache = $defaults
			? array_merge( $defaults, array_intersect_key( (array) ModulesManager::instance()->module_data( $this->id(), array() ), $defaults ) )
			: array();

		$this->watch_settings();

		return $this->settings_cache;
	}

	/**
	 * Drop the cached settings(). Called when the stored option changes, and
	 * by a Pro half that declares more fields (ProModule::add_settings()).
	 *
	 * @return void
	 */
	public function forget_settings(): void {
		$this->settings_cache = null;
	}

	/**
	 * Forget the cached settings whenever this module's option is written,
	 * however it is written — the panel, an import, the add-on takeover.
	 *
	 * @return void
	 */
	private function watch_settings(): void {
		if ( $this->watching_settings ) {
			return;
		}
		$this->watching_settings = true;

		$option = ModulesManager::instance()->module_option( $this->id() );
		foreach ( array( 'add_option_', 'update_option_', 'delete_option_' ) as $hook ) {
			add_action( $hook . $option, array( $this, 'forget_settings' ) );
		}
	}

	/** Register hooks and services. Called once, only when the module is on. */
	abstract public function boot(): void;

	/** Register REST routes. Called on rest_api_init when the module is on. */
	public function register_routes(): void {
	}

	/** Called once, the moment the module is switched on. */
	public function on_enable(): void {
	}

	/** Called once, the moment the module is switched off. */
	public function on_disable(): void {
	}
}
