<?php
/**
 * Post Types Order — sites.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\PostTypesOrder\Concerns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Ordering of sites on a multisite network.
 * Composed into PostTypesOrder, which registers the hooks and holds `$options`.
 */
trait Sites {
	public function pto_sites_clauses( $pieces = array() ) {
		if ( is_admin() ) {
			return $pieces;
		}

		global $wp_version;
		if ( version_compare( $wp_version, '4.6.0' ) >= 0 ) {
			if ( 'blog_id ASC' === $pieces['orderby'] ) {
				$pieces['orderby'] = 'menu_order ASC';
			}
		}
		return $pieces;
	}

	public function pto_update_sites() {
		// Security check - verify nonce and capability
		check_ajax_referer( 'pxlbsadminify-pto-security-nonce', 'security' );

		if ( ! current_user_can( 'manage_sites' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'adminify' ) ) );
		}

		global $wpdb;

		$order = isset( $_POST['order'] ) ? sanitize_text_field( wp_unslash( $_POST['order'] ) ) : '';
		parse_str( $order, $data );

		if ( ! is_array( $data ) ) {
			return false;
		}

		$id_arr = array();
		foreach ( $data as $key => $values ) {
			foreach ( $values as $position => $id ) {
				$id_arr[] = $id;
			}
		}

		foreach ( $data as $key => $values ) {
			foreach ( $values as $position => $id ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- direct query required to persist blog menu_order; not cached intentionally.
				$wpdb->update( $wpdb->prefix . 'blogs', array( 'menu_order' => $position + 1 ), array( 'blog_id' => intval( $id ) ) );
			}
		}

		die();
	}

	public function pto_refresh_network() {
		global $pagenow;
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( 'sites.php' === $pagenow && ! isset( $_GET['orderby'] ) ) {
			add_filter( 'query', array( $this, 'pto_refresh_network_second' ) );
		}
	}

	public function pto_refresh_network_second( $query ) {
		global $wpdb, $wp_version, $blog_id;

		// $wpdb->get_varやswitch_to_blog(1)
		if ( version_compare( $wp_version, '4.7.0' ) >= 0 ) {
			if ( 1 !== $blog_id ) {
				return $query;
			}
		}

		if (
			false !== strpos( $query, "SELECT * FROM $wpdb->blogs WHERE site_id = '1'" ) ||
			false !== strpos( $query, "SQL_CALC_FOUND_ROWS blog_id FROM $wpdb->blogs  WHERE site_id = 1" )
		) {
			if ( false !== strpos( $query, ' LIMIT ' ) ) {
				$query = preg_replace( '/^(.*) LIMIT(.*)$/', '$1 ORDER BY menu_order ASC LIMIT $2', $query );
			} else {
				$query .= ' ORDER BY menu_order ASC';
			}
		}
		return $query;
	}

	public function pto_get_blogs_of_user( $blogs ) {
		$sites     = get_sites( array() );
		$sort_keys = array();
		foreach ( $sites as $k => $v ) {
			$sort_keys[] = $v->menu_order;
		}
		array_multisort( $sort_keys, SORT_ASC, $sites );

		$blog_list = array();
		foreach ( $blogs as $k => $v ) {
			$blog_list[ $v->userblog_id ] = $v;
		}

		$new = array();
		foreach ( $sites as $k => $v ) {
			if (
				isset( $v->blog_id ) &&
				isset( $blog_list[ $v->blog_id ] ) &&
				is_object( $blog_list[ $v->blog_id ] )
			) {
				$new[] = $blog_list[ $v->blog_id ];
			}
		}

		return $new;
	}
}
