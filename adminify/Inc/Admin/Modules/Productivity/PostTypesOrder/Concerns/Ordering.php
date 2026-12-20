<?php
/**
 * Post Types Order — ordering.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}


/**
 * Ordering of posts, pages and media by menu_order, and every query that reads it.
 * Composed into PostTypesOrder, which registers the hooks and holds `$options`.
 */
trait Ordering {
	/**
	 * Renumber menu_order when a sortable type's plain list view opens (no sort, filter or paging).
	 * Hooked to load-edit.php and load-upload.php so no other admin page pays for the queries.
	 *
	 * @return void
	 */
	public function refresh_screen() {
		global $pagenow;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( array_diff_key( $_GET, array( 'post_type' => true ) ) ) {
			return;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		$post_type = 'upload.php' === $pagenow ? 'attachment' : ( isset( $_GET['post_type'] ) ? sanitize_key( wp_unslash( $_GET['post_type'] ) ) : 'post' );

		if ( in_array( $post_type, $this->pto_get_order_objects(), true ) ) {
			$this->refresh( array( $post_type ) );
		}
	}

	/**
	 * Close gaps and duplicates in menu_order for the given post types.
	 *
	 * @param array $objects Post type slugs.
	 * @return void
	 */
	public function refresh( array $objects ) {
		global $wpdb;

		if ( ! empty( $objects ) ) {
			foreach ( $objects as $object ) {
				$statuses = $this->pto_post_statuses( $object );
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for menu_order aggregate over posts.
				$result = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT count(*) as cnt, max(menu_order) as max, min(menu_order) as min
						FROM {$wpdb->posts}
						WHERE post_type = %s AND post_status IN (" . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ')',
						array_merge( array( $object ), $statuses )
					)
				);
				if ( 0 == $result[0]->cnt || $result[0]->cnt == $result[0]->max ) {
					continue;
				}

				// Equal menu_order — new posts all start at 0 — ties newest first, so
				// the order is the same on every load.
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required to fetch ordered post IDs.
				$results = $wpdb->get_results(
					$wpdb->prepare(
						"SELECT ID, menu_order
						FROM {$wpdb->posts}
						WHERE post_type = %s AND post_status IN (" . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ')
						ORDER BY menu_order ASC, ID DESC',
						array_merge( array( $object ), $statuses )
					)
				);

				// Only the rows whose number changes: one new post at the top
				// shifts everything once, a gap in the middle only what follows.
				$changed = array();
				foreach ( $results as $key => $result ) {
					if ( (int) $result->menu_order !== $key + 1 ) {
						$changed[ (int) $result->ID ] = $key + 1;
					}
				}
				$this->write_menu_order( $changed );
			}
		}
	}

	function pto_pre_get_posts( $wp_query ) {
		$objects = $this->pto_get_order_objects();
		if ( empty( $objects ) ) {
			return false;
		}

		/**
		 * @default
		 * post pto: [order] => null(desc) [orderby] => null(date)
		 * page: [order] => asc [orderby] => menu_order title
		 */

		if ( is_admin() ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
			if ( isset( $wp_query->query['post_type'] ) && ! isset( $_GET['orderby'] ) ) {
				// Don't reorder the ajax media modal / grid (query-attachments);
				// only the upload.php list view, which is a normal page load.
				if ( 'attachment' === $wp_query->query['post_type'] && wp_doing_ajax() ) {
					return;
				}
				if ( in_array( $wp_query->query['post_type'], $objects ) ) {
					$wp_query->set( 'orderby', 'menu_order' );
					$wp_query->set( 'order', 'ASC' );
				}
			}
		} else {
			$active = false;

			// page or custom post types
			if ( isset( $wp_query->query['post_type'] ) ) {
				// exclude array()
				if ( ! is_array( $wp_query->query['post_type'] ) ) {
					if ( in_array( $wp_query->query['post_type'], $objects ) ) {
						$active = true;
					}
				}
				// post
			} elseif ( in_array( 'post', $objects ) ) {
					$active = true;
			}

			if ( ! $active ) {
				return false;
			}

			// get_posts()
			if ( isset( $wp_query->query['suppress_filters'] ) ) {
				if ( $wp_query->get( 'orderby' ) == 'date' || $wp_query->get( 'orderby' ) == 'menu_order' ) {
					$wp_query->set( 'orderby', 'menu_order' );
					$wp_query->set( 'order', 'ASC' );
				} elseif ( $wp_query->get( 'orderby' ) == 'default_date' ) {
					$wp_query->set( 'orderby', 'date' );
				}
				// WP_Query( contain main_query )
			} else {
				if (
					! $wp_query->get( 'orderby' )
				) {
					$wp_query->set( 'orderby', 'menu_order' );
				}
				if (
					! $wp_query->get( 'order' )
				) {
					$wp_query->set( 'order', 'ASC' );
				}
			}
		}
	}

	public function pto_update_order() {
		// Security check - verify nonce and capability
		check_ajax_referer( 'pxlbsadminify-pto-security-nonce', 'security' );

		if ( ! current_user_can( 'edit_others_posts' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'adminify' ) ) );
		}

		global $wpdb;
		$data  = array();
		$order = isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
		parse_str( $order, $data );

		if ( ! is_array( $data ) ) {
			return false;
		}

		// get objects per now page
		$id_arr = array();
		foreach ( $data as $key => $values ) {
			if ( ! is_array( $values ) ) {
				continue;
			}
			foreach ( $values as $position => $id ) {
				$id_arr[] = $id;
			}
		}

		$ids = array_values( array_filter( array_map( 'intval', $id_arr ) ) );
		if ( ! $ids ) {
			wp_send_json_error( array( 'message' => __( 'Nothing to reorder.', 'adminify' ) ) );
		}

		// The slots these rows held, lowest first — one query, not one per row.
		$menu_order_arr = array_map(
			'intval',
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required to read menu_order by ID; not cached intentionally.
			$wpdb->get_col(
				$wpdb->prepare(
					"SELECT menu_order FROM {$wpdb->posts} WHERE ID IN (" . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ')',
					$ids
				)
			)
		);
		sort( $menu_order_arr );

		// Hand the slots out in the dropped order.
		$orders = array();
		foreach ( $data as $key => $values ) {
			if ( ! is_array( $values ) ) {
				continue;
			}
			foreach ( $values as $position => $id ) {
				if ( isset( $menu_order_arr[ $position ] ) && (int) $id > 0 ) {
					$orders[ (int) $id ] = $menu_order_arr[ $position ];
				}
			}
		}
		$this->write_menu_order( $orders );

		// same number check
		$post_type = get_post_type( $id );
		$statuses  = $this->pto_post_statuses( $post_type );
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required for menu_order duplicate detection.
		$results = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT COUNT(menu_order) AS mo_count, post_type, menu_order FROM {$wpdb->posts}
				 WHERE post_type = %s AND post_status IN (" . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ')
				 GROUP BY post_type, menu_order HAVING (mo_count) > 1',
				array_merge( array( $post_type ), $statuses )
			)
		);
		if ( count( $results ) > 0 ) {
			$sort_ids = array();

			// menu_order refresh
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required to fetch ordered post IDs.
			$results = $wpdb->get_results(
				$wpdb->prepare(
					"SELECT ID, menu_order FROM {$wpdb->posts}
					 WHERE post_type = %s AND post_status IN (" . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ')
					 ORDER BY menu_order',
					array_merge( array( $post_type ), $statuses )
				)
			);
			foreach ( $results as $key => $result ) {
				$view_posi = array_search( $result->ID, $id_arr, true );
				if ( false === $view_posi ) {
					$view_posi = 999;
				}
				$sort_key              = ( $result->menu_order * 1000 ) + $view_posi;
				$sort_ids[ $sort_key ] = $result->ID;
			}
			ksort( $sort_ids );
			$renumbered = array();
			$oreder_no  = 0;
			foreach ( $sort_ids as $key => $id ) {
				$oreder_no                   = $oreder_no + 1;
				$renumbered[ intval( $id ) ] = $oreder_no;
			}
			$this->write_menu_order( $renumbered );
		}
	}

	/**
	 * Write menu_order for many posts, one UPDATE per 500 rows, then clear their object cache.
	 * The raw writes bypass wp_update_post(), which would otherwise clear it.
	 *
	 * @param array<int, int> $orders Post ID => menu_order.
	 * @return void
	 */
	private function write_menu_order( array $orders ) {
		global $wpdb;

		foreach ( array_chunk( $orders, 500, true ) as $chunk ) {
			$cases = array();
			$args  = array();
			foreach ( $chunk as $id => $order ) {
				$cases[] = 'WHEN %d THEN %d';
				$args[]  = (int) $id;
				$args[]  = (int) $order;
			}
			$ids = array_map( 'intval', array_keys( $chunk ) );

			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- batched menu_order write; caches cleared below.
			$wpdb->query(
				$wpdb->prepare(
					"UPDATE {$wpdb->posts} SET menu_order = CASE ID " . implode( ' ', $cases ) . ' END WHERE ID IN (' . implode( ', ', array_fill( 0, count( $ids ), '%d' ) ) . ')', // phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $cases holds only literal '%d' placeholders.
					array_merge( $args, $ids )
				)
			);

			if ( function_exists( 'wp_cache_delete_multiple' ) ) {
				wp_cache_delete_multiple( $ids, 'posts' );
			} else {
				foreach ( $ids as $id ) {
					wp_cache_delete( $id, 'posts' );
				}
			}
		}

		if ( $orders ) {
			wp_cache_set( 'last_changed', microtime(), 'posts' );
		}
	}

	function pto_get_options() {
		$objects = isset( $this->options['pto_posts'] ) && is_array( $this->options['pto_posts'] ) ? $this->options['pto_posts'] : array();
		return $objects;
	}

	// Post types whose menu_order should be seeded/reordered.
	// Includes 'attachment' when Sortable Media Files is enabled.
	function pto_get_order_objects() {
		$objects = $this->pto_get_options();
		if ( ! empty( $this->options['pto_media'] ) && ! in_array( 'attachment', $objects, true ) ) {
			$objects[] = 'attachment';
		}
		return $objects;
	}

	// Status SQL fragment per post type. Attachments live under
	// 'inherit', so they are excluded by the default status list.
	/**
	 * The post statuses whose menu_order is kept in sequence. Bound into the
	 * queries as %s placeholders, never interpolated.
	 *
	 * @param string $post_type Post type.
	 * @return string[]
	 */
	function pto_post_statuses( $post_type ) {
		if ( 'attachment' === $post_type ) {
			return array( 'inherit' );
		}
		return array( 'publish', 'pending', 'draft', 'private', 'future' );
	}

	function pto_previous_post_where( $where ) {
		global $post;

		$objects = $this->pto_get_options();
		if ( empty( $objects ) ) {
			return $where;
		}

		if ( isset( $post->post_type ) && in_array( $post->post_type, $objects ) ) {
			$current_menu_order = $post->menu_order;
			$where              = str_replace( "p.post_date < '" . $post->post_date . "'", "p.menu_order > '" . $current_menu_order . "'", $where );
		}
		return $where;
	}

	function pto_previous_post_sort( $orderby ) {
		global $post;

		$objects = $this->pto_get_options();
		if ( empty( $objects ) ) {
			return $orderby;
		}

		if ( isset( $post->post_type ) && in_array( $post->post_type, $objects ) ) {
			$orderby = 'ORDER BY p.menu_order ASC LIMIT 1';
		}
		return $orderby;
	}

	function pto_next_post_where( $where ) {
		global $post;

		$objects = $this->pto_get_options();
		if ( empty( $objects ) ) {
			return $where;
		}

		if ( isset( $post->post_type ) && in_array( $post->post_type, $objects ) ) {
			$current_menu_order = $post->menu_order;
			$where              = str_replace( "p.post_date > '" . $post->post_date . "'", "p.menu_order < '" . $current_menu_order . "'", $where );
		}
		return $where;
	}

	function pto_next_post_sort( $orderby ) {
		global $post;

		$objects = $this->pto_get_options();
		if ( empty( $objects ) ) {
			return $orderby;
		}

		if ( isset( $post->post_type ) && in_array( $post->post_type, $objects ) ) {
			$orderby = 'ORDER BY p.menu_order DESC LIMIT 1';
		}
		return $orderby;
	}
}
