<?php
/**
 * Widgets about the site itself: its server, its room, who did what.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Settings\Init as Settings;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\UiBuilder;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\BuiltIn;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\Registry;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * The library's "Site & server" widgets: system info, storage, server status, activity.
 * Server details are for manage_options only; nothing runs a shell command or anything slow mid-page.
 */
final class Health {

	const CATEGORY = 'site-server';

	/** User meta: when a user last signed in, and out (Unix times). */
	const LAST_LOGIN  = 'pxlbsadminify_last_login';
	const LAST_LOGOUT = 'pxlbsadminify_last_logout';

	/** The v4 last-login key; LegacyMigration copies it to LAST_LOGIN once. */
	const LEGACY_LAST_LOGIN = '_adminify_last_login';

	/** The widgets' stylesheet. */
	const STYLE = 'pxlbsadminify-site-widgets';

	/**
	 * Record sign-in and sign-out times. Each module that reads them calls this.
	 *
	 * @return void
	 */
	public static function track(): void {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		add_action( 'wp_login', array( self::class, 'signed_in' ), 10, 2 );
		add_action( 'wp_logout', array( self::class, 'signed_out' ) );
	}

	/**
	 * The widgets' side: their category, allowed HTML, storage measuring and stylesheet.
	 *
	 * @return void
	 */
	public static function hooks(): void {
		static $done = false;
		if ( $done ) {
			return;
		}
		$done = true;

		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/widget_categories', array( self::class, 'category' ) );
		add_filter( 'pxlbsadminify_module/admin/admin_ui_builder/widget_allowed_html', array( self::class, 'allowed_html' ), 10, 2 );
		add_action( 'admin_enqueue_scripts', array( self::class, 'style' ) );
		add_action( 'pxlbsadminify_module/admin/admin_ui_builder/widget_assets', array( self::class, 'enqueue' ) );
		Storage::hooks();
	}

	/**
	 * @param string   $login Their login.
	 * @param \WP_User $user  Who.
	 * @return void
	 */
	public static function signed_in( $login = '', $user = null ): void {
		// Defaults: some login plugins still fire wp_login with fewer args.
		if ( $user instanceof \WP_User ) {
			update_user_meta( $user->ID, self::LAST_LOGIN, time() );
		}
	}

	/**
	 * @param int $user_id Who.
	 * @return void
	 */
	public static function signed_out( $user_id = 0 ): void {
		if ( $user_id ) {
			update_user_meta( (int) $user_id, self::LAST_LOGOUT, time() );
		}
	}

	/**
	 * @param array<string, string> $categories Id => label.
	 * @return array<string, string>
	 */
	public static function category( $categories ): array {
		$categories                   = (array) $categories;
		$categories[ self::CATEGORY ] = __( 'Site & Server', 'adminify' );

		return $categories;
	}

	/**
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		$widgets = array(
			'system-info'       => array( __( 'System Info', 'adminify' ), __( 'WordPress, PHP and database versions, and how much memory is used.', 'adminify' ), 'server', 6, 'manage_options' ),
			'storage'           => array( __( 'Storage & Memory', 'adminify' ), __( 'How much room the uploads, plugins, themes and database take.', 'adminify' ), 'hard-drive', 6, 'manage_options' ),
			'server-status'     => array( __( 'Server Status', 'adminify' ), __( 'CPU load, RAM, disk and PHP memory at a glance, and how long the server has been up.', 'adminify' ), 'gauge', 12, 'manage_options' ),
			'activity-log'      => array( __( 'Activity Log', 'adminify' ), __( 'What was done on the site lately, and by whom.', 'adminify' ), 'history', 6, 'manage_options' ),
			'user-activity'     => array( __( 'User Activity', 'adminify' ), __( 'Who is signed in, and when users last signed in and out.', 'adminify' ), 'users', 6, 'list_users' ),
		);

		foreach ( $widgets as $slug => list( $title, $description, $icon, $span, $capability ) ) {
			$fields = array(
				'title' => array(
					'type'        => 'text',
					'label'       => __( 'Title', 'adminify' ),
					'default'     => $title,
					'placeholder' => $title,
				),
			);
			if ( in_array( $slug, array( 'activity-log', 'user-activity' ), true ) ) {
				$fields['limit'] = array(
					'type'    => 'number',
					'label'   => __( 'How many', 'adminify' ),
					'default' => 5,
					'min'     => 1,
					'max'     => 20,
				);
			}

			$registry->register(
				'adminify/' . $slug,
				array(
					'title'        => $title,
					'description'  => $description,
					'category'     => self::CATEGORY,
					'icon'         => $icon,
					'pro'          => 'user-activity' === $slug,
					'capability'   => $capability,
					'default_span' => $span,
					'fields'       => $fields,
					'render'       => 'user-activity' === $slug ? BuiltIn::pro( 'adminify/user-activity' ) : array( self::class, str_replace( '-', '_', $slug ) ),
				)
			);
		}
	}

	/**
	 * Versions, and memory with bars.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function system_info( array $settings, array $ctx ): string {
		global $wpdb;

		$server_limit = self::bytes( (string) ini_get( 'memory_limit' ) );
		// In wp-admin WordPress raises its own limit to WP_MAX_MEMORY_LIMIT.
		$wp_limit = self::bytes(
			is_admin() && defined( 'WP_MAX_MEMORY_LIMIT' ) ? (string) WP_MAX_MEMORY_LIMIT : ( defined( 'WP_MEMORY_LIMIT' ) ? (string) WP_MEMORY_LIMIT : '40M' )
		);
		// WordPress cannot use more than the server allows.
		if ( $server_limit > 0 ) {
			$wp_limit = $wp_limit > 0 ? min( $wp_limit, $server_limit ) : $server_limit;
		}
		$used     = memory_get_peak_usage( true );
		$database = (string) $wpdb->db_server_info();

		$rows     = BuiltIn::row( __( 'WordPress', 'adminify' ), get_bloginfo( 'version' ) );
		$rows    .= BuiltIn::row( __( 'PHP', 'adminify' ), PHP_VERSION . ' · ' . ( PHP_INT_SIZE * 8 ) . '-bit' );
		$rows    .= BuiltIn::row(
			false !== stripos( $database, 'mariadb' ) ? 'MariaDB' : 'MySQL',
			preg_match( '/\d+(?:\.\d+)+/', (string) $wpdb->db_version(), $version ) ? $version[0] : __( 'Unknown', 'adminify' )
		);
		$rows    .= self::meter( __( 'Server memory', 'adminify' ), $used, $server_limit );
		$rows    .= self::meter( __( 'WordPress memory', 'adminify' ), $used, $wp_limit );
		$rows    .= BuiltIn::row( __( 'Max upload', 'adminify' ), size_format( wp_max_upload_size() ) );
		$software = isset( $_SERVER['SERVER_SOFTWARE'] ) ? sanitize_text_field( wp_unslash( $_SERVER['SERVER_SOFTWARE'] ) ) : '';
		$rows    .= BuiltIn::row( __( 'Server', 'adminify' ), '' !== $software ? $software : __( 'Unknown', 'adminify' ) );

		$more = sprintf(
			'<a class="pxlbsadminify-site__more" href="%1$s">%2$s</a>',
			esc_url( admin_url( 'site-health.php?tab=debug' ) ),
			esc_html__( 'Full details in Site Health', 'adminify' )
		);

		return BuiltIn::card( 'system-info', $settings, $ctx, '<dl class="pxlbsadminify-site__rows">' . $rows . '</dl>' . $more );
	}

	/**
	 * The site's folders and database: what takes the room.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function storage( array $settings, array $ctx ): string {
		$sizes    = Storage::sizes();
		$database = Storage::database();

		if ( ! $sizes ) {
			return BuiltIn::card(
				'storage',
				$settings,
				$ctx,
				BuiltIn::row( __( 'Database', 'adminify' ), size_format( $database ) ) . BuiltIn::note( __( 'Measuring the folders, reload in a minute.', 'adminify' ) )
			);
		}

		$parts             = array();
		$partial           = false;
		$labels            = array(
			'uploads'     => __( 'Uploads', 'adminify' ),
			'plugins'     => __( 'Plugins', 'adminify' ),
			'themes'      => __( 'Themes', 'adminify' ),
			'wp-admin'    => 'wp-admin',
			'wp-includes' => 'wp-includes',
		);
		$parts['database'] = array( __( 'Database', 'adminify' ), $database );
		foreach ( (array) $sizes['folders'] as $name => list( $bytes, $whole ) ) {
			$parts[ $name ] = array( $labels[ $name ] ?? $name, (int) $bytes );
			$partial        = $partial || ! $whole;
		}

		$total = array_sum( array_column( $parts, 1 ) );
		$top   = max( 1, max( array_column( $parts, 1 ) ) );
		$bars  = '';
		foreach ( $parts as $name => list( $label, $bytes ) ) {
			$bars .= sprintf(
				'<li data-part="%1$s"><span>%2$s</span><b>%3$s</b><span class="pxlbsadminify-site__track"><span class="pxlbsadminify-site__bar" style="width:%4$s%%"></span></span></li>',
				esc_attr( $name ),
				esc_html( $label ),
				esc_html( size_format( $bytes, 1 ) ),
				round( $bytes / $top * 100, 1 )
			);
		}

		$head = sprintf(
			'<div class="pxlbsadminify-site__total"><strong>%1$s%2$s</strong><span>%3$s</span></div>',
			$partial ? '≥ ' : '',
			esc_html( size_format( $total, 1 ) ),
			esc_html(
				sprintf(
					/* translators: %s: how long ago, e.g. "2 hours". */
					__( 'in all · measured %s ago', 'adminify' ),
					human_time_diff( (int) $sizes['measured'] )
				)
			)
		);

		return BuiltIn::card( 'storage', $settings, $ctx, $head . '<ol class="pxlbsadminify-site__bars">' . $bars . '</ol>' );
	}

	/**
	 * CPU load, RAM, disk and PHP memory as rings; uptime.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function server_status( array $settings, array $ctx ): string {
		$rings = array();

		$load  = function_exists( 'sys_getloadavg' ) ? sys_getloadavg() : false;
		$cores = self::cores();
		// A load is a share of the cores: a ring only where their number is known.
		if ( is_array( $load ) && $cores ) {
			$rings[] = array(
				__( 'CPU load', 'adminify' ),
				min( 100, $load[0] / $cores * 100 ),
				/* translators: 1: load average, 2: number of CPU cores. */
				sprintf( __( '%1$s on %2$d cores', 'adminify' ), number_format_i18n( $load[0], 2 ), $cores ),
			);
		}

		$memory = self::meminfo();
		if ( $memory ) {
			$rings[] = array(
				__( 'RAM', 'adminify' ),
				( $memory['total'] - $memory['available'] ) / $memory['total'] * 100,
				/* translators: 1: used, 2: total. */
				sprintf( __( '%1$s of %2$s', 'adminify' ), size_format( $memory['total'] - $memory['available'], 1 ), size_format( $memory['total'], 1 ) ),
			);
		}

		$total = function_exists( 'disk_total_space' ) ? @disk_total_space( ABSPATH ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- may be disabled, or refused by open_basedir.
		$free  = function_exists( 'disk_free_space' ) ? @disk_free_space( ABSPATH ) : false; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- as above.
		if ( $total && false !== $free ) {
			$rings[] = array(
				__( 'Disk', 'adminify' ),
				( $total - $free ) / $total * 100,
				/* translators: %s: free space. */
				sprintf( __( '%s free', 'adminify' ), size_format( $free, 1 ) ),
			);
		}

		$limit = self::bytes( (string) ini_get( 'memory_limit' ) );
		if ( $limit > 0 ) {
			$used    = memory_get_peak_usage( true );
			$rings[] = array(
				__( 'PHP memory', 'adminify' ),
				$used / $limit * 100,
				/* translators: 1: used, 2: limit. */
				sprintf( __( '%1$s of %2$s', 'adminify' ), size_format( $used ), size_format( $limit ) ),
			);
		}

		$html = '<div class="pxlbsadminify-site__rings">';
		foreach ( $rings as list( $label, $percent, $detail ) ) {
			$percent = max( 0, min( 100, (float) $percent ) );
			$html   .= sprintf(
				'<div class="pxlbsadminify-site__ring %1$s"><svg viewBox="0 0 36 36" aria-hidden="true"><circle class="pxlbsadminify-site__ring-track" cx="18" cy="18" r="15.915" fill="none" /><circle class="pxlbsadminify-site__ring-fill" cx="18" cy="18" r="15.915" fill="none" stroke-dasharray="%2$s 100" stroke-dashoffset="25" /></svg><strong>%3$s%%</strong><span>%4$s</span><small>%5$s</small></div>',
				$percent >= 90 ? 'is-high' : ( $percent >= 70 ? 'is-warm' : 'is-ok' ),
				round( $percent, 2 ),
				esc_html( number_format_i18n( $percent ) ),
				esc_html( $label ),
				esc_html( $detail )
			);
		}
		$html .= '</div>';

		$facts  = array();
		$uptime = self::uptime();
		if ( $uptime ) {
			/* translators: %s: how long, e.g. "12 days". */
			$facts[] = sprintf( __( 'Up for %s', 'adminify' ), human_time_diff( time() - $uptime ) );
		}
		if ( is_array( $load ) ) {
			/* translators: %s: the 1, 5 and 15 minute load averages. */
			$facts[] = sprintf( __( 'Load average %s', 'adminify' ), implode( ' · ', array_map( static fn ( $n ) => number_format_i18n( (float) $n, 2 ), $load ) ) );
		}
		if ( $facts ) {
			$html .= '<p class="pxlbsadminify-site__uptime">' . esc_html( implode( '  ·  ', $facts ) ) . '</p>';
		}

		return BuiltIn::card( 'server-status', $settings, $ctx, $html );
	}

	/**
	 * The latest entries of the Activity Logs add-on's table.
	 *
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	public static function activity_log( array $settings, array $ctx ): string {
		global $wpdb;
		$table = $wpdb->prefix . 'adminify_activity_logs';
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $wpdb->esc_like( $table ) ) ) ) {
			return BuiltIn::card( 'activity-log', $settings, $ctx, BuiltIn::note( __( 'Turn on the Activity Logs add-on to record what is done on the site.', 'adminify' ) ) );
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.PreparedSQL.InterpolatedNotPrepared -- the table name is this site's prefix and a fixed name.
		$entries = $wpdb->get_results( $wpdb->prepare( "SELECT user_id, action, object_type, object_name, log_time FROM %i ORDER BY log_id DESC LIMIT %d", $table, max( 1, min( 20, (int) ( $settings['limit'] ?? 5 ) ) ) ) );
		if ( ! $entries ) {
			return BuiltIn::card( 'activity-log', $settings, $ctx, BuiltIn::note( __( 'Nothing recorded yet.', 'adminify' ) ) );
		}

		$items = '';
		foreach ( $entries as $entry ) {
			$user   = get_userdata( (int) $entry->user_id );
			$items .= sprintf(
				'<li>%1$s<span class="pxlbsadminify-site__who"><b>%2$s</b> %3$s <em>%4$s</em> %5$s</span><time>%6$s</time></li>',
				get_avatar( (int) $entry->user_id, 28 ),
				esc_html( $user ? $user->display_name : __( 'Someone', 'adminify' ) ),
				esc_html( strtolower( (string) $entry->action ) ),
				esc_html( (string) $entry->object_type ),
				esc_html( (string) $entry->object_name ),
				esc_html(
					/* translators: %s: how long ago. */
					sprintf( __( '%s ago', 'adminify' ), human_time_diff( (int) $entry->log_time ) )
				)
			);
		}

		return BuiltIn::card( 'activity-log', $settings, $ctx, '<ol class="pxlbsadminify-site__feed">' . $items . '</ol>' );
	}

	/**
	 * The rings' dash attributes, which shapes may not carry by default.
	 *
	 * @param array<string, array<string, bool>> $tags Tag => attributes.
	 * @param string                             $type Widget type.
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_html( $tags, $type ): array {
		$tags = (array) $tags;
		if ( 'adminify/server-status' === $type ) {
			$tags['circle'] = (array) ( $tags['circle'] ?? array() ) + array(
				'stroke-dasharray'  => true,
				'stroke-dashoffset' => true,
			);
		}

		return $tags;
	}

	/**
	 * The stylesheet, where widgets are drawn: the Dashboard, the settings
	 * screen, and the UI Builder's own page, whose canvas copies the page's styles.
	 *
	 * @param string $hook The screen.
	 * @return void
	 */
	public static function style( $hook ): void {
		if ( 'index.php' !== $hook && false === strpos( (string) $hook, Settings::SLUG ) && false === strpos( (string) $hook, UiBuilder::SLUG ) ) {
			return;
		}
		self::enqueue();
	}

	/**
	 * The stylesheet, wherever else the widgets are drawn (Desktop Mode's).
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		wp_enqueue_style( self::STYLE, PXLBSADMINIFY_ASSETS . 'admin/modules/admin-ui-builder/dashboard/site-widgets' . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
	}

	/**
	 * A row with a bar: used of limit.
	 *
	 * @param string $label Label.
	 * @param int    $used  Bytes used.
	 * @param int    $limit Bytes allowed; 0 or less is no limit.
	 * @return string
	 */
	private static function meter( string $label, int $used, int $limit ): string {
		if ( $limit <= 0 ) {
			return BuiltIn::row( $label, size_format( $used ) . ' · ' . __( 'no limit', 'adminify' ) );
		}
		$percent = min( 100, $used / $limit * 100 );

		return sprintf(
			'<div class="pxlbsadminify-site__row"><dt>%1$s</dt><dd>%2$s<span class="pxlbsadminify-site__meter %3$s"><span style="width:%4$s%%"></span></span></dd></div>',
			esc_html( $label ),
			/* translators: 1: used, 2: limit. */
			esc_html( sprintf( __( '%1$s of %2$s', 'adminify' ), size_format( $used ), size_format( $limit ) ) ),
			$percent >= 90 ? 'is-high' : ( $percent >= 70 ? 'is-warm' : 'is-ok' ),
			round( max( 2, $percent ), 1 )
		);
	}

	/**
	 * @param string $value A php.ini size: 256M, 1G, -1.
	 * @return int Bytes; -1 for no limit.
	 */
	private static function bytes( string $value ): int {
		return '-1' === trim( $value ) ? -1 : (int) wp_convert_hr_to_bytes( $value );
	}

	/**
	 * @return int How many CPU cores, where the system says; 0 when it does not.
	 */
	private static function cores(): int {
		$info = @is_readable( '/proc/cpuinfo' ) ? (string) file_get_contents( '/proc/cpuinfo' ) : ''; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a system file; open_basedir may refuse it.

		return (int) preg_match_all( '/^processor\s*:/m', $info );
	}

	/**
	 * @return array{total: int, available: int}|null RAM, where the system says.
	 */
	private static function meminfo(): ?array {
		$info = @is_readable( '/proc/meminfo' ) ? (string) file_get_contents( '/proc/meminfo' ) : ''; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- as above.
		if ( ! preg_match( '/MemTotal:\s+(\d+)/', $info, $total ) || ! preg_match( '/MemAvailable:\s+(\d+)/', $info, $available ) ) {
			return null;
		}

		return array(
			'total'     => (int) $total[1] * 1024,
			'available' => (int) $available[1] * 1024,
		);
	}

	/**
	 * @return int Seconds the server has been up, where the system says; 0 if not.
	 */
	private static function uptime(): int {
		$info = @is_readable( '/proc/uptime' ) ? (string) file_get_contents( '/proc/uptime' ) : ''; // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- as above.

		return (int) $info;
	}
}
