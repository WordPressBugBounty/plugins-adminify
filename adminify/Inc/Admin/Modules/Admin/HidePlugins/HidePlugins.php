<?php
/**
 * Hide Plugins module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\HidePlugins
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\HidePlugins;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Hides chosen plugins from the Plugins screen (rows, counts, update notices) except for keepers.
 * For tidiness, not security: anyone who can manage plugins can still read the filesystem.
 */
class HidePlugins extends BaseModule {

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			// Plugin files — 'folder/file.php' — kept off the screen.
			'plugins' => array(),
			// Who still sees everything: role slugs and `user:<login>`. Empty means nobody does.
			'keepers' => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$plugins = array();

		foreach ( get_plugins() as $file => $plugin ) {
			$plugins[] = array(
				'slug'  => (string) $file,
				'label' => (string) $plugin['Name'],
			);
		}

		return array(
			SettingsOptions::ROLES,
			SettingsOptions::CUSTOM => array(
				'plugins' => $plugins,
				'users'   => $this->keeper_options(),
			),
		);
	}

	/**
	 * Users that could be keepers, as `user:<login>`: whoever may manage plugins,
	 * plus the network's administrators, who need no role on a sub-site to.
	 *
	 * @return array<int, array<string, string>>
	 */
	private function keeper_options(): array {
		$logins = array();

		foreach ( get_users( array( 'capability' => 'activate_plugins', 'number' => 100 ) ) as $user ) {
			$logins[ (string) $user->user_login ] = sprintf( '%s (%s)', $user->display_name, $user->user_login );
		}

		if ( is_multisite() ) {
			foreach ( get_super_admins() as $login ) {
				$logins[ (string) $login ] = $logins[ (string) $login ] ?? (string) $login;
			}
		}

		$options = array();

		foreach ( $logins as $login => $label ) {
			$options[] = array(
				'slug'  => 'user:' . $login,
				'label' => (string) $label,
			);
		}

		return $options;
	}

	/**
	 * {@inheritDoc}
	 */
	public function clean_setting( string $key, $value ) {
		if ( 'plugins' === $key ) {
			return array_values( array_unique( array_map( 'plugin_basename', array_map( 'strval', (array) $value ) ) ) );
		}

		if ( 'keepers' === $key ) {
			$roles = array_keys( wp_roles()->roles );
			$clean = array();
			foreach ( array_map( 'strval', (array) $value ) as $keeper ) {
				// A role by its slug; anything else is a user, a bare login being the old format.
				$clean[] = in_array( $keeper, $roles, true ) ? $keeper : 'user:' . sanitize_user( preg_replace( '/^user:/', '', $keeper ) );
			}
			return array_values( array_unique( array_diff( $clean, array( 'user:' ) ) ) );
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		if ( ! is_admin() ) {
			return;
		}

		add_filter( 'all_plugins', array( $this, 'rows' ) );
		add_action( 'load-plugins.php', array( $this, 'guard' ) );
	}

	/**
	 * The rows this account may see. The counts above them are worked out
	 * from what this filter gives back, so they follow on their own.
	 *
	 * @param array<string, array<string, mixed>> $plugins Every installed plugin.
	 * @return array<string, array<string, mixed>>
	 */
	public function rows( $plugins ): array {
		$hidden = $this->hidden();

		return $hidden ? array_diff_key( (array) $plugins, array_flip( $hidden ) ) : (array) $plugins;
	}

	/**
	 * Nor can a hidden plugin be acted on from a link somebody typed.
	 *
	 * @return void
	 */
	public function guard(): void {
		$hidden = $this->hidden();

		if ( ! $hidden ) {
			return;
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- reading what was asked for, not acting on it.
		$asked = isset( $_REQUEST['plugin'] ) ? array( sanitize_text_field( wp_unslash( $_REQUEST['plugin'] ) ) ) : array();
		$asked = array_merge( $asked, isset( $_REQUEST['checked'] ) ? array_map( 'sanitize_text_field', (array) wp_unslash( $_REQUEST['checked'] ) ) : array() );
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		foreach ( $asked as $file ) {
			if ( in_array( plugin_basename( (string) $file ), $hidden, true ) ) {
				wp_die(
					esc_html__( 'That plugin is not available here.', 'adminify' ),
					esc_html__( 'Plugin unavailable', 'adminify' ),
					array( 'response' => 403 )
				);
			}
		}
	}

	/**
	 * @return string[] What this account may not see; none when it is a keeper.
	 */
	public function hidden(): array {
		$settings = $this->settings();
		$keepers  = (array) $settings['keepers'];
		$user     = wp_get_current_user();
		// Its login (a bare login is the old format) or any of its roles.
		$names = array_merge( array( 'user:' . $user->user_login, $user->user_login ), (array) $user->roles );

		if ( $user->exists() && array_intersect( $names, $keepers ) ) {
			return array();
		}

		return array_map( 'strval', (array) $settings['plugins'] );
	}
}
