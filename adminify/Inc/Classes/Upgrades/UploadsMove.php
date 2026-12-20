<?php
/**
 * Moving what older versions kept in folders of their own under uploads.
 *
 * @package PXLBSAdminify\Inc\Classes\Upgrades
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Classes\Upgrades;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Uploads;
use PXLBSAdminify\Libs\BackgroundProcessing\WP_Background_Process;

/**
 * Moves the custom icons and Replace Media backups into uploads/adminify/, rewriting saved paths and URLs.
 * Runs as a background process in batches; old files are removed only after nothing points at them.
 */
final class UploadsMove extends WP_Background_Process {

	/** Option: 'done' once the move has nothing left to do on this site. */
	const DONE = 'pxlbsadminify_uploads_moved';

	/** Option: how the last move went — batches, seconds, peak memory of a run — for whoever asks why a site was slow. */
	const STATS = 'pxlbsadminify_uploads_move_stats';

	/** Items per batch. */
	const BATCH = 20;

	/** Rows per table per batch, in the urls step. */
	const ROWS = 200;

	const ICONS_LEGACY   = 'adminify-custom-icons';
	const ICONS          = 'icons';
	const BACKUPS_LEGACY = 'jltwp-adminify-backups/media-replace';
	const BACKUPS        = 'backups/media-replace';
	const BACKUP_META    = '_pxlbsadminify_replace_backup';

	/**
	 * The tables the urls step rewrites: table, id column, value columns and cache key.
	 */
	const TABLES = array(
		array( 'options', 'option_id', array( 'option_value' ), array( 'option_name' ) ),
		array( 'postmeta', 'meta_id', array( 'meta_value' ), array( 'post_id' ) ),
		array( 'usermeta', 'umeta_id', array( 'meta_value' ), array( 'user_id' ) ),
		array( 'posts', 'ID', array( 'post_content', 'post_excerpt' ), array() ),
		array( 'sitemeta', 'meta_id', array( 'meta_value' ), array( 'site_id', 'meta_key' ) ),
	);

	/** In every address the urls step rewrites: a value without it is passed over unread. */
	const NEEDLE = '/' . self::ICONS_LEGACY . '/';

	/**
	 * @var string Prefix of its hooks, options and lock.
	 */
	protected $prefix = 'pxlbsadminify';

	/**
	 * @var int Minutes between the library's cron checks that the move is
	 *          still running: one, not its five — a lost run is picked up soon.
	 */
	protected $cron_interval = 1;

	/**
	 * @var UploadsMove|null
	 */
	private static $instance = null;

	/**
	 * Its queue and lock are this site's: the library keeps them network-wide
	 * on a multisite, and one site's runner must not take another's batch.
	 */
	public function __construct() {
		$this->action = 'uploads_move_' . get_current_blog_id();
		parent::__construct();
	}

	/**
	 * Hook in: its loopback and cron handlers on every request, and the start.
	 *
	 * @return void
	 */
	public static function init(): void {
		// Finished sites pay nothing: no object, no hooks.
		if ( null === self::$instance && 'done' !== get_option( self::DONE ) ) {
			self::$instance = new self();
			add_action( 'init', array( self::$instance, 'start' ), 20 );
		}
	}

	/**
	 * Queue the move on a site that has not had it, or restart it when stalled for a minute.
	 * The library's 0.01s loopback can be lost over HTTPS, so our own request nudges it.
	 *
	 * @return void
	 */
	public function start(): void {
		if ( 'done' === get_option( self::DONE ) ) {
			return;
		}

		$kick = $this->identifier . '_kick';
		if ( ! $this->is_active() ) {
			// Neither old folder, as on a new site: nothing to move, so no job.
			$base = untrailingslashit( wp_get_upload_dir()['basedir'] );
			if ( ! is_dir( $base . '/' . self::ICONS_LEGACY ) && ! is_dir( $base . '/' . self::BACKUPS_LEGACY ) ) {
				update_option( self::DONE, 'done', true );
				return;
			}
			$this->push_to_queue( array( 'step' => 'icons' ) )->save();
		} elseif ( ! $this->is_queued() || $this->is_processing() || $this->is_paused() || get_site_transient( $kick ) ) {
			return;
		}

		set_site_transient( $kick, 1, MINUTE_IN_SECONDS );
		$this->dispatch();
	}

	/**
	 * One batch of the step the move is on.
	 *
	 * @param mixed $item The move's state.
	 * @return mixed The state, to carry on; false when it is finished.
	 */
	protected function task( $item ) {
		$state = wp_parse_args(
			is_array( $item ) ? $item : array(),
			array(
				'step'    => 'icons',
				'skipped' => array(),
				'map'     => array(),
				'old'     => array(),
				'cursor'  => array(),
				'started' => time(),
				'batches' => 0,
				'peak'    => 0,
			)
		);
		++$state['batches'];

		$state = $this->step( $state );
		if ( false !== $state ) {
			$state['peak'] = max( (int) $state['peak'], memory_get_peak_usage( true ) );
			return $state;
		}

		return false;
	}

	/**
	 * One batch of a step.
	 *
	 * @param array<string, mixed> $state The move's state.
	 * @return array<string, mixed>|false The state; false when it is finished.
	 */
	private function step( array $state ) {
		switch ( $state['step'] ) {
			case 'icons':
				if ( ! self::icons( $state ) ) {
					$state['step'] = $state['map'] ? 'urls' : 'clean';
				}
				return $state;
			case 'urls':
				if ( ! self::urls( $state ) ) {
					$state['step'] = 'clean';
				}
				return $state;
			case 'clean':
				self::clean( $state );
				$state['step']    = 'backups';
				$state['skipped'] = array();
				return $state;
			case 'backups':
				if ( self::backups( $state ) ) {
					return $state;
				}
				self::remove_dir( self::BACKUPS_LEGACY );
				update_option(
					self::STATS,
					array(
						'batches' => (int) $state['batches'],
						'seconds' => time() - (int) $state['started'],
						'peak'    => max( (int) $state['peak'], memory_get_peak_usage( true ) ),
					),
					false
				);
		}

		return false;
	}

	/**
	 * Nothing left: never again on this site.
	 *
	 * @return void
	 */
	protected function complete() {
		parent::complete();
		// Autoloaded: init() reads it on every request.
		update_option( self::DONE, 'done', true );
		// A move queued after this one is sent on straight away.
		delete_site_transient( $this->identifier . '_kick' );
	}

	/**
	 * Copy a batch of icons to the new folder and point their attachments there.
	 *
	 * @param array<string, mixed> $state The job's state; the URLs that change are added to `map`.
	 * @return bool Whether there are more.
	 */
	private static function icons( array &$state ): bool {
		$ids = get_posts(
			array(
				'post_type'      => 'attachment',
				'post_status'    => 'any',
				'posts_per_page' => self::BATCH,
				'fields'         => 'ids',
				'no_found_rows'  => true,
				'post__not_in'   => array_map( 'intval', $state['skipped'] ), // phpcs:ignore WordPressVIPMinimum.Performance.WPQueryParams.PostNotIn_post__not_in -- the few that failed, in a background batch.
				'meta_query'     => array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query -- a background batch.
					array(
						'key'     => '_wp_attached_file',
						'value'   => self::ICONS_LEGACY . '/',
						'compare' => 'LIKE',
					),
				),
			)
		);
		if ( ! $ids ) {
			return false;
		}

		$uploads = wp_get_upload_dir();
		$base    = untrailingslashit( $uploads['basedir'] );
		$url     = (string) wp_parse_url( untrailingslashit( $uploads['baseurl'] ), PHP_URL_PATH );
		$to      = Uploads::dir( self::ICONS );

		foreach ( $ids as $id ) {
			$file = (string) get_post_meta( $id, '_wp_attached_file', true );
			$meta = wp_get_attachment_metadata( $id );
			$meta = is_array( $meta ) ? $meta : array();
			$from = dirname( $base . '/' . $file );

			// The file, its sizes, and the original a big image was scaled from.
			$names = array( basename( $file ) );
			foreach ( (array) ( $meta['sizes'] ?? array() ) as $size ) {
				if ( ! empty( $size['file'] ) ) {
					$names[] = (string) $size['file'];
				}
			}
			if ( ! empty( $meta['original_image'] ) ) {
				$names[] = (string) $meta['original_image'];
			}

			$renamed = array();
			foreach ( array_unique( $names ) as $name ) {
				if ( ! file_exists( $from . '/' . $name ) ) {
					continue;
				}
				$new = wp_unique_filename( $to, $name );
				if ( '' === $to || ! @copy( $from . '/' . $name, $to . '/' . $new ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- false is the answer.
					// Left where it is, working as it did; the rest goes on.
					$state['skipped'][] = (int) $id;
					continue 2;
				}
				$renamed[ $name ] = $new;
			}
			if ( ! isset( $renamed[ basename( $file ) ] ) ) {
				$state['skipped'][] = (int) $id;
				continue;
			}

			$rel = Uploads::ROOT . '/' . self::ICONS . '/' . $renamed[ basename( $file ) ];
			update_post_meta( $id, '_wp_attached_file', $rel );
			if ( $meta ) {
				$meta['file'] = $rel;
				foreach ( (array) ( $meta['sizes'] ?? array() ) as $key => $size ) {
					if ( isset( $size['file'], $renamed[ $size['file'] ] ) ) {
						$meta['sizes'][ $key ]['file'] = $renamed[ $size['file'] ];
					}
				}
				if ( isset( $meta['original_image'], $renamed[ $meta['original_image'] ] ) ) {
					$meta['original_image'] = $renamed[ $meta['original_image'] ];
				}
				wp_update_attachment_metadata( $id, $meta );
			}

			$folder = substr( $from, strlen( $base ) );
			foreach ( $renamed as $old => $new ) {
				$state['map'][ $url . $folder . '/' . $old ] = $url . '/' . Uploads::ROOT . '/' . self::ICONS . '/' . $new;
				$state['old'][]                              = $from . '/' . $old;
			}
		}

		return true;
	}

	/**
	 * Rewrite a batch of rows that hold an old icon address.
	 *
	 * @param array<string, mixed> $state The job's state; `cursor` is where each table is up to.
	 * @return bool Whether there are more.
	 */
	private static function urls( array &$state ): bool {
		global $wpdb;

		$like = '%' . $wpdb->esc_like( self::NEEDLE ) . '%';
		$more = false;

		foreach ( self::TABLES as list( $table, $key, $columns, $cached ) ) {
			if ( 'sitemeta' === $table && ! is_multisite() ) {
				continue;
			}
			$name  = $wpdb->$table;
			$after = (int) ( $state['cursor'][ $table ] ?? 0 );

			// SELECT key, columns FROM table WHERE key > after AND ( column LIKE … OR … ) ORDER BY
			// key LIMIT n
			$select = implode( ', ', array_fill( 0, count( $columns ) + count( $cached ) + 1, '%i' ) );
			$where  = implode( ' OR ', array_fill( 0, count( $columns ), '%i LIKE %s' ) );
			$args   = array_merge( array( $key ), $columns, $cached, array( $name, $key, $after ) );
			foreach ( $columns as $column ) {
				array_push( $args, $column, $like );
			}
			array_push( $args, $key, self::ROWS );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.PreparedSQL.InterpolatedNotPrepared, WordPress.DB.PreparedSQLPlaceholders.ReplacementsWrongNumber -- a background batch; every name is an %i placeholder, and $args holds one value per placeholder, built with them.
			$rows = $wpdb->get_results( $wpdb->prepare( "SELECT {$select} FROM %i WHERE %i > %d AND ( {$where} ) ORDER BY %i LIMIT %d", $args ), ARRAY_A );
			if ( ! $rows ) {
				continue;
			}
			$more                      = $more || count( $rows ) === self::ROWS;
			$state['cursor'][ $table ] = (int) end( $rows )[ $key ];

			foreach ( $rows as $row ) {
				$changes = array();
				foreach ( $columns as $column ) {
					$value = maybe_unserialize( $row[ $column ] );
					$new   = self::swap( $value, $state['map'] );
					if ( $new !== $value ) {
						$changes[ $column ] = maybe_serialize( $new );
					}
				}
				if ( ! $changes ) {
					continue;
				}
				$wpdb->update( $name, $changes, array( $key => $row[ $key ] ) ); // phpcs:ignore WordPress.DB.DirectDatabaseQuery -- rewriting a stored address in place.
				self::forget( $table, $row );
			}
		}

		return $more;
	}

	/**
	 * The old addresses in a value, the new ones put in — arrays all the way
	 * down. Objects are left alone: unserializing their class is not ours.
	 *
	 * @param mixed                 $value A stored value.
	 * @param array<string, string> $map  Old address to new.
	 * @return mixed
	 */
	private static function swap( $value, array $map ) {
		if ( is_string( $value ) ) {
			// Most values hold no old address: strtr() over the whole map is for those that do.
			return false === strpos( $value, self::NEEDLE ) ? $value : strtr( $value, $map );
		}
		if ( is_array( $value ) ) {
			foreach ( $value as $key => $item ) {
				$value[ $key ] = self::swap( $item, $map );
			}
		}

		return $value;
	}

	/**
	 * Drop what the object cache holds of a row just rewritten.
	 *
	 * @param string               $table Which table.
	 * @param array<string, mixed> $row   The row, with what its cache key is made of.
	 * @return void
	 */
	private static function forget( string $table, array $row ): void {
		switch ( $table ) {
			case 'options':
				wp_cache_delete( (string) $row['option_name'], 'options' );
				wp_cache_delete( 'alloptions', 'options' );
				break;
			case 'postmeta':
				wp_cache_delete( (int) $row['post_id'], 'post_meta' );
				break;
			case 'usermeta':
				wp_cache_delete( (int) $row['user_id'], 'user_meta' );
				break;
			case 'sitemeta':
				wp_cache_delete( (int) $row['site_id'] . ':' . $row['meta_key'], 'site-options' );
				break;
			default:
				clean_post_cache( (int) $row['ID'] );
		}
	}

	/**
	 * Remove the old icon files, nothing pointing at them now, and their folder if it is empty.
	 *
	 * @param array<string, mixed> $state The job's state.
	 * @return void
	 */
	private static function clean( array &$state ): void {
		foreach ( (array) $state['old'] as $path ) {
			if ( is_string( $path ) && file_exists( $path ) ) {
				wp_delete_file( $path );
			}
		}
		$state['old'] = array();
		$state['map'] = array();
		self::remove_dir( self::ICONS_LEGACY );
	}

	/**
	 * Move a batch of Replace Media backups and repoint their stacks.
	 *
	 * @param array<string, mixed> $state The job's state; `cursor['backups']` is the last meta row done.
	 * @return bool Whether there are more.
	 */
	private static function backups( array &$state ): bool {
		global $wpdb;

		$after = (int) ( $state['cursor']['backups'] ?? 0 );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery, WordPress.DB.SlowDBQuery.slow_db_query_meta_key -- a background batch.
		$rows = $wpdb->get_results( $wpdb->prepare( 'SELECT meta_id, post_id FROM %i WHERE meta_key = %s AND meta_id > %d ORDER BY meta_id LIMIT %d', $wpdb->postmeta, self::BACKUP_META, $after, self::BATCH ), ARRAY_A );
		if ( ! $rows ) {
			return false;
		}
		$state['cursor']['backups'] = (int) end( $rows )['meta_id'];

		$base = untrailingslashit( wp_get_upload_dir()['basedir'] );
		$old  = wp_normalize_path( $base . '/' . self::BACKUPS_LEGACY . '/' );
		$to   = Uploads::dir( self::BACKUPS );

		foreach ( $rows as $row ) {
			$id    = (int) $row['post_id'];
			$stack = get_post_meta( $id, self::BACKUP_META, true );
			if ( ! is_array( $stack ) ) {
				continue;
			}
			// One entry, as older versions kept it, is a stack of one.
			$single = isset( $stack['path'] );
			$list   = $single ? array( $stack ) : $stack;
			$gone   = array();

			foreach ( $list as $at => $entry ) {
				$path = is_array( $entry ) ? (string) ( $entry['path'] ?? '' ) : '';
				if ( '' === $to || 0 !== strpos( wp_normalize_path( $path ), $old ) || ! file_exists( $path ) ) {
					continue;
				}
				$new = $to . '/' . wp_unique_filename( $to, basename( $path ) );
				if ( @copy( $path, $new ) ) { // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged -- false is the answer: the backup stays where it is.
					$list[ $at ]['path'] = $new;
					$gone[]              = $path;
				}
			}

			if ( $gone ) {
				update_post_meta( $id, self::BACKUP_META, $single ? $list[0] : $list );
				// The stack points at the copies: the old files can go.
				foreach ( $gone as $path ) {
					wp_delete_file( $path );
				}
			}
		}

		return count( $rows ) === self::BATCH;
	}

	/**
	 * Remove a legacy folder of the plugin's, and the one it was in, if empty
	 * — of all but the guards it was given.
	 *
	 * @param string $legacy Under uploads/.
	 * @return void
	 */
	private static function remove_dir( string $legacy ): void {
		$base = untrailingslashit( wp_get_upload_dir()['basedir'] );
		$dir  = $base . '/' . $legacy;

		while ( $dir !== $base && is_dir( $dir ) ) {
			$left = array_diff( (array) scandir( $dir ), array( '.', '..', 'index.php', 'index.html', '.htaccess', '.DS_Store' ) );
			if ( $left ) {
				return;
			}
			foreach ( array( 'index.php', 'index.html', '.htaccess', '.DS_Store' ) as $guard ) {
				if ( file_exists( $dir . '/' . $guard ) ) {
					wp_delete_file( $dir . '/' . $guard );
				}
			}
			@rmdir( $dir ); // phpcs:ignore WordPress.PHP.NoSilencedErrors.Discouraged, WordPress.WP.AlternativeFunctions.file_system_operations_rmdir -- empty now; left if it is not.
			$dir = dirname( $dir );
		}
	}
}
