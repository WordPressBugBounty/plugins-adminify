<?php
/**
 * Plugin & Theme Rollback module.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Utilities\Rollback
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Utilities\Rollback;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use Plugin_Upgrader;
use Theme_Upgrader;

/**
 * A row action to put a WordPress.org plugin or theme back to an earlier release.
 */
class Rollback extends BaseModule {

	const ACTION = 'pxlbsadminify_rollback';

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			'versions'   => 8,
			'themes'     => true,
			'capability' => 'update_plugins',
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		add_filter( 'plugin_action_links', array( $this, 'plugin_link' ), 20, 2 );
		add_action( 'admin_action_' . self::ACTION, array( $this, 'run' ) );

		if ( ! empty( $this->settings()['themes'] ) ) {
			add_filter( 'theme_action_links', array( $this, 'theme_link' ), 20, 2 );
		}
	}

	/**
	 * @param string[] $links The row's links.
	 * @param string   $file  The plugin's file, e.g. adminify/adminify.php.
	 * @return string[]
	 */
	public function plugin_link( $links, $file ) {
		if ( ! $this->may_roll_back() ) {
			return $links;
		}

		$links['pxlbsadminify-rollback'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $this->link( 'plugin', (string) $file ) ),
			esc_html__( 'Rollback', 'adminify' )
		);

		return $links;
	}

	/**
	 * @param string[] $links The row's links.
	 * @param mixed    $theme The theme.
	 * @return string[]
	 */
	public function theme_link( $links, $theme ) {
		if ( ! $this->may_roll_back() || ! is_object( $theme ) || ! method_exists( $theme, 'get_stylesheet' ) ) {
			return $links;
		}

		$links['pxlbsadminify-rollback'] = sprintf(
			'<a href="%s">%s</a>',
			esc_url( $this->link( 'theme', (string) $theme->get_stylesheet() ) ),
			esc_html__( 'Rollback', 'adminify' )
		);

		return $links;
	}

	/**
	 * Show the versions, or install the one that was picked.
	 */
	public function run(): void {
		if ( ! $this->may_roll_back() ) {
			wp_die( esc_html__( 'You cannot roll back on this site.', 'adminify' ), '', array( 'response' => 403 ) );
		}

		// phpcs:disable WordPress.Security.NonceVerification.Recommended -- checked immediately below.
		$kind   = isset( $_GET['kind'] ) ? sanitize_key( wp_unslash( $_GET['kind'] ) ) : '';
		$slug   = isset( $_GET['target'] ) ? sanitize_text_field( wp_unslash( $_GET['target'] ) ) : '';
		$to     = isset( $_GET['version'] ) ? sanitize_text_field( wp_unslash( $_GET['version'] ) ) : '';
		$nonce  = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		// phpcs:enable WordPress.Security.NonceVerification.Recommended

		if ( ! wp_verify_nonce( $nonce, self::ACTION . $kind . $slug ) ) {
			wp_die( esc_html__( 'That link has expired.', 'adminify' ), '', array( 'response' => 403 ) );
		}

		if ( ! in_array( $kind, array( 'plugin', 'theme' ), true ) || '' === $slug ) {
			wp_die( esc_html__( 'Nothing to roll back.', 'adminify' ), '', array( 'response' => 400 ) );
		}

		if ( '' === $to ) {
			$this->choose( $kind, $slug );
		}

		$this->install( $kind, $slug, $to );
	}

	/**
	 * The screen that lists the versions.
	 */
	private function choose( string $kind, string $slug ): void {
		$folder   = 'plugin' === $kind ? dirname( $slug ) : $slug;
		$versions = $this->versions( $kind, $folder );
		$back     = admin_url( 'plugin' === $kind ? 'plugins.php' : 'themes.php' );

		$this->open_page();

		printf(
			'<p>%s</p>',
			esc_html(
				sprintf(
					/* translators: 1: a plugin or theme name, 2: the version installed. */
					__( '%1$s is on version %2$s.', 'adminify' ),
					$this->label( $kind, $slug ),
					$this->installed_version( $kind, $folder )
				)
			)
		);

		if ( ! $versions ) {
			echo '<div class="notice notice-warning"><p>'
				. esc_html__( 'No earlier versions are listed on WordPress.org for this one. A plugin or theme that updates itself cannot be rolled back here.', 'adminify' )
				. '</p></div>';

			printf( '<p><a href="%1$s">%2$s</a></p>', esc_url( $back ), esc_html__( 'Go back', 'adminify' ) );

			$this->close_page();
		}

		echo '<p>' . esc_html__( 'Choose the version to go back to. Take a backup first, a rollback replaces files and cannot undo a database change the newer version already made.', 'adminify' ) . '</p>';
		echo '<ul class="ul-disc">';

		foreach ( $versions as $version ) {
			printf(
				'<li><a href="%1$s">%2$s</a></li>',
				esc_url( $this->link( $kind, $slug, $version ) ),
				esc_html( $version )
			);
		}

		echo '</ul>';

		printf( '<p><a href="%1$s">%2$s</a></p>', esc_url( $back ), esc_html__( 'Go back', 'adminify' ) );

		$this->close_page();
	}

	/**
	 * Not name(): BaseModule has one already, and it is the module's own.
	 */
	private function label( string $kind, string $slug ): string {
		if ( 'theme' === $kind ) {
			$theme = wp_get_theme( $slug );

			return $theme->exists() ? (string) $theme->get( 'Name' ) : $slug;
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$all = get_plugins();

		return isset( $all[ $slug ] ) ? (string) $all[ $slug ]['Name'] : $slug;
	}

	/**
	 * Replace the installed files with the chosen version's.
	 *
	 * @return true|\WP_Error
	 */
	public function roll_back( string $kind, string $slug, string $version ) {
		$folder = 'plugin' === $kind ? dirname( $slug ) : $slug;

		if ( ! in_array( $version, $this->versions( $kind, $folder ), true ) ) {
			return new \WP_Error(
				'pxlbsadminify_rollback_unlisted',
				__( 'That version is not one WordPress.org lists.', 'adminify' )
			);
		}

		$package = sprintf(
			'https://downloads.wordpress.org/%1$s/%2$s.%3$s.zip',
			$kind,
			$folder,
			$version
		);

		require_once ABSPATH . 'wp-admin/includes/class-wp-upgrader.php';
		require_once ABSPATH . 'wp-admin/includes/file.php';
		require_once ABSPATH . 'wp-admin/includes/misc.php';
		require_once ABSPATH . 'wp-admin/includes/plugin.php';

		$skin       = new \Automatic_Upgrader_Skin();
		$upgrader   = 'plugin' === $kind ? new Plugin_Upgrader( $skin ) : new Theme_Upgrader( $skin );
		$was_active = 'plugin' === $kind && is_plugin_active( $slug );

		add_filter( 'upgrader_package_options', array( $this, 'allow_overwrite' ) );
		$result = $upgrader->install( $package );
		remove_filter( 'upgrader_package_options', array( $this, 'allow_overwrite' ) );

		if ( is_wp_error( $result ) ) {
			return $result;
		}

		if ( true !== $result ) {
			return new \WP_Error(
				'pxlbsadminify_rollback_failed',
				$this->skin_error( $skin ) ?: __( 'The rollback did not finish.', 'adminify' )
			);
		}

		if ( $was_active ) {
			// clear_destination replaced the whole folder, so an older release
			// whose main file is named differently would be left inactive.
			$now_called = (string) $upgrader->plugin_info();

			if ( '' !== $now_called && $now_called !== $slug ) {
				deactivate_plugins( $slug, true );
				activate_plugin( $now_called );
			}
		}

		// The version installed has changed, so the list of older ones has too.
		delete_transient( $this->cache_key( $kind, $folder ) );

		return true;
	}

	/**
	 * Install the chosen version, then say what happened.
	 */
	private function install( string $kind, string $slug, string $version ): void {
		$result = $this->roll_back( $kind, $slug, $version );

		$this->open_page();

		if ( is_wp_error( $result ) ) {
			echo '<div class="notice notice-error"><p>' . esc_html( $result->get_error_message() ) . '</p></div>';
		} else {
			printf(
				'<div class="notice notice-success"><p>%s</p></div>',
				esc_html(
					sprintf(
						/* translators: %s: a version number. */
						__( 'Rolled back to %s.', 'adminify' ),
						$version
					)
				)
			);

			printf(
				'<p><a href="%1$s">%2$s</a></p>',
				esc_url( admin_url( 'plugin' === $kind ? 'plugins.php' : 'themes.php' ) ),
				esc_html( 'plugin' === $kind ? __( 'Back to Plugins', 'adminify' ) : __( 'Back to Themes', 'adminify' ) )
			);
		}

		$this->close_page();
	}

	/**
	 * The upgrader's own last word, when it failed without a WP_Error.
	 *
	 * @param \Automatic_Upgrader_Skin $skin The skin the upgrader wrote to.
	 */
	private function skin_error( $skin ): string {
		$messages = method_exists( $skin, 'get_upgrade_messages' ) ? (array) $skin->get_upgrade_messages() : array();

		return $messages ? (string) end( $messages ) : '';
	}

	/**
	 * admin.php fires our action after its own screens, so nothing has set a
	 * title or a parent yet.
	 */
	private function open_page(): void {
		$GLOBALS['title']       = __( 'Rollback', 'adminify' );
		$GLOBALS['parent_file'] = 'plugins.php';

		require_once ABSPATH . 'wp-admin/admin-header.php';

		echo '<div class="wrap"><h1>' . esc_html__( 'Rollback', 'adminify' ) . '</h1>';
	}

	private function close_page(): void {
		echo '</div>';

		require_once ABSPATH . 'wp-admin/admin-footer.php';
		exit;
	}

	/**
	 * @param array<string, mixed> $options The upgrader's options.
	 * @return array<string, mixed>
	 */
	public function allow_overwrite( $options ) {
		$options['clear_destination']           = true;
		$options['abort_if_destination_exists'] = false;

		return $options;
	}

	/**
	 * The releases WordPress.org lists that are older than the one installed,
	 * newest first.
	 *
	 * @return string[]
	 */
	public function versions( string $kind, string $folder ): array {
		$cache_key = $this->cache_key( $kind, $folder );
		$cached    = get_transient( $cache_key );

		if ( is_array( $cached ) ) {
			return $cached;
		}

		$url = 'plugin' === $kind
			? 'https://api.wordpress.org/plugins/info/1.2/?action=plugin_information&request[slug]=' . rawurlencode( $folder )
			: 'https://api.wordpress.org/themes/info/1.2/?action=theme_information&request[slug]=' . rawurlencode( $folder ) . '&request[fields][versions]=1';

		$response = wp_remote_get( $url, array( 'timeout' => 15 ) );

		if ( is_wp_error( $response ) ) {
			return array();
		}

		$body      = json_decode( (string) wp_remote_retrieve_body( $response ), true );
		$listed    = array_keys( (array) ( $body['versions'] ?? array() ) );
		$installed = $this->installed_version( $kind, $folder );

		$releases = array_values(
			array_filter(
				$listed,
				static function ( $version ) use ( $installed ) {
					// "trunk" is not a release, and a newer one is an update.
					return 'trunk' !== $version
						&& ( '' === $installed || version_compare( $version, $installed, '<' ) );
				}
			)
		);

		usort( $releases, 'version_compare' );

		$releases = array_slice(
			array_reverse( $releases ),
			0,
			max( 1, (int) $this->settings()['versions'] )
		);

		set_transient( $cache_key, $releases, HOUR_IN_SECONDS );

		return $releases;
	}

	/**
	 * The version on disk, which is what "earlier" is measured from.
	 */
	private function installed_version( string $kind, string $folder ): string {
		if ( 'theme' === $kind ) {
			$theme = wp_get_theme( $folder );

			return $theme->exists() ? (string) $theme->get( 'Version' ) : '';
		}

		if ( ! function_exists( 'get_plugins' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		foreach ( get_plugins() as $file => $data ) {
			if ( dirname( $file ) === $folder ) {
				return (string) $data['Version'];
			}
		}

		return '';
	}

	private function cache_key( string $kind, string $folder ): string {
		return 'pxlbsadminify_rollback_' . $kind . '_' . $folder;
	}

	public function may_roll_back(): bool {
		return current_user_can( (string) $this->settings()['capability'] );
	}

	public function link( string $kind, string $slug, string $version = '' ): string {
		$args = array(
			'action' => self::ACTION,
			'kind'   => $kind,
			'target' => rawurlencode( $slug ),
		);

		if ( '' !== $version ) {
			$args['version'] = rawurlencode( $version );
		}

		return wp_nonce_url(
			add_query_arg( $args, admin_url( 'admin.php' ) ),
			self::ACTION . $kind . $slug
		);
	}
}
