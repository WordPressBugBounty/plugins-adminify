<?php
/**
 * Retires add-ons whose work Adminify now does itself.
 *
 * @package PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Classes\Upgrades\RetiredAddons;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\ModuleRegistry;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;

/**
 * Turns retired add-ons into modules: copies their data once, switches the module on and deactivates the add-on.
 * Their options stay for a rollback; runs on admin_init, after the v4 migration on init.
 */
class AddonAbsorber {

	/** Add-on slug => the version of Adminify that took its data. */
	const OPTION = 'pxlbsadminify_absorbed_addons';

	/** The add-ons that became modules. */
	const ADDONS = array(
		HeaderFooterScripts::class,
		SidebarGenerator::class,
		QuickMenu::class,
		AdminColumns::class,
		GooglePagespeed::class,
	);

	/** @var self|null */
	private static $instance = null;

	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct() {
		// Not on admin-ajax.php: heartbeat alone would run this every 15 seconds.
		// An add-on activated over AJAX still arrives through activated_plugin.
		if ( ! wp_doing_ajax() ) {
			add_action( 'admin_init', array( $this, 'run' ) );
		}
		add_action( 'activated_plugin', array( $this, 'run' ) );
		add_action( 'admin_notices', array( $this, 'notices' ) );
		add_action( 'network_admin_notices', array( $this, 'notices' ) );
	}

	/**
	 * Take over every listed add-on present on the site, for users who can switch plugins off or WP-CLI.
	 *
	 * @return void
	 */
	public function run() {
		$cli = defined( 'WP_CLI' ) && WP_CLI;
		if ( ! $cli && ! current_user_can( 'activate_plugins' ) ) {
			return;
		}

		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$done = (array) get_option( self::OPTION, array() );

		foreach ( self::ADDONS as $addon ) {
			// Module not in this build (unreleased): leave the add-on and its data alone, and not done.
			if ( ! ModuleRegistry::get( $addon::MODULE_ID ) ) {
				continue;
			}

			$slug      = dirname( $addon::FILE );
			$installed = file_exists( WP_PLUGIN_DIR . '/' . $addon::FILE );

			// Retired and gone: nothing left to do.
			if ( isset( $done[ $slug ] ) && ! $installed ) {
				continue;
			}

			$active  = is_plugin_active( $addon::FILE );
			$network = $active && is_plugin_active_for_network( $addon::FILE );

			// A network-active add-on is the network admin's to switch off.
			// Left whole until they visit, so it never runs beside its module.
			if ( $network && ! $cli && ! current_user_can( 'manage_network_plugins' ) ) {
				continue;
			}

			if ( ! isset( $done[ $slug ] ) ) {
				$this->absorb( $addon, $active );
				$done[ $slug ] = PXLBSADMINIFY_VER;
				// Autoloaded: read on every admin request, and a few bytes.
				update_option( self::OPTION, $done, true );
			}

			if ( $active ) {
				deactivate_plugins( $addon::FILE, true, $network );
			}

			if ( $installed ) {
				$this->delete( $addon::FILE );
			}
		}
	}

	/**
	 * Copy an add-on's data into its module and switch it on if the add-on was active; same-id
	 * snippets are kept.
	 *
	 * @param string $addon  Add-on class.
	 * @param bool   $active Whether the add-on is active.
	 * @return void
	 */
	private function absorb( string $addon, bool $active ) {
		$incoming = $addon::convert();
		if ( ! $incoming ) {
			return;
		}

		$manager = ModulesManager::instance();
		$data    = (array) $manager->module_data( $addon::MODULE_ID, array() );

		// Settings by key: entries the module already holds are kept as they are.
		if ( '' === $addon::SETTING ) {
			foreach ( $incoming as $key => $value ) {
				if ( is_array( $value ) ) {
					$data[ $key ] = (array) ( $data[ $key ] ?? array() ) + $value;
				} elseif ( empty( $data[ $key ] ) ) {
					$data[ $key ] = $value;
				}
			}
			$manager->save_module_data( $addon::MODULE_ID, $data );

			if ( $active ) {
				$manager->set_enabled( $addon::MODULE_ID, true );
			}
			return;
		}

		$current = isset( $data[ $addon::SETTING ] ) ? (array) $data[ $addon::SETTING ] : array();
		$ids     = array_column( $current, 'id' );

		foreach ( $incoming as $item ) {
			// Rows without an id cannot be matched, so they are added.
			if ( ! isset( $item['id'] ) || ! in_array( $item['id'], $ids, true ) ) {
				$current[] = $item;
			}
		}

		$data[ $addon::SETTING ] = $current;
		$manager->save_module_data( $addon::MODULE_ID, $data );

		if ( $active ) {
			$manager->set_enabled( $addon::MODULE_ID, true );
		}
	}

	/**
	 * Delete a retired add-on's folder when the user may and no FTP credentials are needed.
	 * Not delete_plugins(): its uninstall routine would drop the data kept for a rollback.
	 *
	 * @param string $file Plugin file.
	 * @return void
	 */
	private function delete( string $file ) {
		if ( ! current_user_can( 'delete_plugins' ) ) {
			return;
		}

		require_once ABSPATH . 'wp-admin/includes/file.php';

		if ( 'direct' !== get_filesystem_method( array(), WP_PLUGIN_DIR ) || ! WP_Filesystem() ) {
			return;
		}

		global $wp_filesystem;

		$dir = trailingslashit( $wp_filesystem->wp_plugins_dir() ) . dirname( $file );

		// A git checkout is a developer's copy, not an install: never delete it.
		if ( $wp_filesystem->exists( $dir . '/.git' ) ) {
			return;
		}

		if ( $wp_filesystem->is_dir( $dir ) && $wp_filesystem->delete( $dir, true ) ) {
			wp_clean_plugins_cache();
		}
	}

	/**
	 * For each retired add-on still installed — its files could not be
	 * deleted here — say where its work went, and offer to delete it.
	 *
	 * @return void
	 */
	public function notices() {
		if ( ! current_user_can( 'delete_plugins' ) ) {
			return;
		}

		$done = (array) get_option( self::OPTION, array() );

		foreach ( self::ADDONS as $addon ) {
			if ( ! isset( $done[ dirname( $addon::FILE ) ] ) || ! file_exists( WP_PLUGIN_DIR . '/' . $addon::FILE ) ) {
				continue;
			}

			$url = add_query_arg(
				array(
					'action'        => 'delete-selected',
					'checked[]'     => $addon::FILE,
					'plugin_status' => 'all',
					'_wpnonce'      => wp_create_nonce( 'bulk-plugins' ),
				),
				self_admin_url( 'plugins.php' )
			);

			printf(
				'<div class="notice notice-info"><p>%s <a href="%s">%s</a></p></div>',
				esc_html(
					sprintf(
						/* translators: 1: add-on name, 2: where its work is now. */
						__( '%1$s is now part of Adminify, under %2$s. Its settings moved there and the add-on was switched off, so it can be deleted.', 'adminify' ),
						$addon::name(),
						$addon::new_home()
					)
				),
				esc_url( $url ),
				esc_html__( 'Delete it', 'adminify' )
			);
		}
	}
}
