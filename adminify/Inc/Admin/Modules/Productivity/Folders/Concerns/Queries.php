<?php
/**
 * Reading folders and what is in them.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * The list and grid filters plus the term and post lookups behind them; no output, no hooks.
 * A trait so `$this` still reaches the Folders module's own state.
 */
trait Queries {
	/**
	 * What this trait needs from the class that composes it.
	 * Declared so analysers can resolve the calls and a missing method fails at load, not runtime.
	 */
	abstract public static function get_post_type_taxonomy( $post_type );

	public function filter_list( $query ) {
		global $typenow, $pagenow;

		$post_type = $typenow;
		if ( empty( $post_type ) ) {
			if ( 'edit.php' == $pagenow ) {
				$post_type = 'post';
			} elseif ( 'upload.php' == $pagenow ) {
				$post_type = 'attachment';
			}
		}

		if ( ! isset( $query->query['post_type'] ) ) {
			return $query;
		}

		$taxonomy = self::get_post_type_taxonomy( $post_type );

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( ! isset( $_REQUEST[ $taxonomy ] ) ) {
			return $query;
		}

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		$term = sanitize_text_field( wp_unslash( $_REQUEST[ $taxonomy ] ) );

		if ( '-1' != $term ) {
			return $query;
		}

		unset( $query->query_vars[ $taxonomy ] );

		$tax_query = array(
			'taxonomy' => $taxonomy,
			'operator' => __( 'NOT EXISTS', 'adminify' ),
		);

		$query->set( 'tax_query', array( $tax_query ) );
		$query->tax_query = new \WP_Tax_Query( array( $tax_query ) );

		return $query;
	}

	public function filter_grid( $args ) {
		$taxonomy = self::get_post_type_taxonomy( 'attachment' );

		if ( ! isset( $args[ $taxonomy ] ) ) {
			return $args;
		}

		$term = sanitize_text_field( $args[ $taxonomy ] );

		if ( '-1' != $term ) {
			return $args;
		}

		unset( $args[ $taxonomy ] );

		$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- intentional taxonomy filter on an admin-side query.
			array(
				'taxonomy' => $taxonomy,
				'operator' => __( 'NOT EXISTS', 'adminify' ),
			),
		);

		return $args;
	}

	public function get_uncategorized_posts( $post_type ) {
		global $wpdb;

		$post_table          = $wpdb->prefix . 'posts';
		$term_table          = $wpdb->prefix . 'term_relationships';
		$term_taxonomy_table = $wpdb->prefix . 'term_taxonomy';
		$post_type_tax       = self::get_post_type_taxonomy( $post_type );

		if ( 'attachment' != $post_type ) {
			$query = "SELECT COUNT(DISTINCT({$post_table}.ID)) AS total_records FROM {$post_table} WHERE 1=1  AND (
                NOT EXISTS (
                    SELECT 1
                    FROM {$term_table}
                    INNER JOIN {$term_taxonomy_table}
                    ON {$term_taxonomy_table}.term_taxonomy_id = {$term_table}.term_taxonomy_id
                    WHERE {$term_taxonomy_table}.taxonomy = '%s'
                    AND {$term_table}.object_id = {$post_table}.ID
                )
            ) AND {$post_table}.post_type = '%s' AND (({$post_table}.post_status = 'publish' OR {$post_table}.post_status = 'future' OR {$post_table}.post_status = 'draft' OR {$post_table}.post_status = 'private'))";
		} else {
			$query = "SELECT COUNT(DISTINCT({$post_table}.ID)) AS total_records FROM {$post_table} WHERE 1=1  AND (
                NOT EXISTS (
                    SELECT 1
                    FROM {$term_table}
                    INNER JOIN {$term_taxonomy_table}
                    ON {$term_taxonomy_table}.term_taxonomy_id = {$term_table}.term_taxonomy_id
                    WHERE {$term_taxonomy_table}.taxonomy = '%s'
                    AND {$term_table}.object_id = {$post_table}.ID
                )
            ) AND {$post_table}.post_type = '%s' AND {$post_table}.post_status = 'inherit'";
		}

		// phpcs:ignore WordPress.DB.PreparedSQL.NotPrepared -- $query is composed only of trusted internal $wpdb->prefix table names; user values are bound here as %s placeholders.
		$query = $wpdb->prepare( $query, $post_type_tax, $post_type );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching,WordPress.DB.PreparedSQL.NotPrepared,PluginCheck.Security.DirectDB.UnescapedDBParameter -- direct query required for uncategorized post count; not cached intentionally; $query already prepared above.
		$total = $wpdb->get_var( $query );

		return empty( $total ) ? 0 : $total;
	}

	/**
	 * Item count per folder, subfolders included and each item counted once.
	 * One query for the whole tree instead of one per folder.
	 *
	 * @param \WP_Term[] $terms     The post type's folders.
	 * @param string     $post_type Post type.
	 * @param string     $taxonomy  Its folder taxonomy.
	 * @return array<int, int> Folder id => count.
	 */
	private function folder_counts( array $terms, $post_type, $taxonomy ) {
		global $wpdb;

		if ( ! $terms ) {
			return array();
		}

		// The statuses `post_status => any` stands for.
		$statuses = array_values( get_post_stati( array( 'exclude_from_search' => false ) ) );
		if ( 'attachment' === $post_type && ! in_array( 'inherit', $statuses, true ) ) {
			$statuses[] = 'inherit';
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery,WordPress.DB.DirectDatabaseQuery.NoCaching -- one query for every folder's items; the tree is rebuilt on each mutation.
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				"SELECT tt.term_id, tr.object_id
				FROM {$wpdb->term_relationships} tr
				INNER JOIN {$wpdb->term_taxonomy} tt ON tt.term_taxonomy_id = tr.term_taxonomy_id
				INNER JOIN {$wpdb->posts} p ON p.ID = tr.object_id
				WHERE tt.taxonomy = %s AND p.post_type = %s AND p.post_status IN (" . implode( ', ', array_fill( 0, count( $statuses ), '%s' ) ) . ')',
				array_merge( array( $taxonomy, $post_type ), $statuses )
			)
		);

		$items = array();
		foreach ( $rows as $row ) {
			$items[ (int) $row->term_id ][ (int) $row->object_id ] = true;
		}

		$children = array();
		foreach ( $terms as $term ) {
			$children[ (int) $term->parent ][] = (int) $term->term_id;
		}

		$counts = array();
		foreach ( $terms as $term ) {
			$seen    = array();
			$visited = array();
			$stack   = array( (int) $term->term_id );
			while ( $stack ) {
				$id = array_pop( $stack );
				// A parent loop (corrupt data) would otherwise never end.
				if ( isset( $visited[ $id ] ) ) {
					continue;
				}
				$visited[ $id ] = true;
				$seen          += $items[ $id ] ?? array();
				foreach ( $children[ $id ] ?? array() as $child ) {
					$stack[] = $child;
				}
			}
			$counts[ (int) $term->term_id ] = count( $seen );
		}

		return $counts;
	}

	public function get_folders_by_post( $post_ID, $return_type = 'ids' ) {
		$folder_tax = self::get_post_type_taxonomy( get_post_type( $post_ID ) );
		// get_the_terms(), not wp_get_post_terms(): called once per list-table
		// row, it reads the term cache the screen's query already primed.
		$folders = get_the_terms( $post_ID, $folder_tax );
		$folders = is_array( $folders ) ? $folders : array();
		if ( 'ids' == $return_type ) {
			return wp_list_pluck( $folders, 'term_id' );
		}
		return $folders;
	}

	/**
	 * A post type's folder tree with parents, colours and counts, plus the All/Uncategorized totals.
	 * The same shape for boot data and every REST response.
	 *
	 * @param string $post_type Post type.
	 * @return array{folders: array<int, array<string, mixed>>, total: int, uncategorized: int}
	 */
	public function folder_payload( $post_type ) {
		$taxonomy = self::get_post_type_taxonomy( $post_type );

		// The counts are of the whole post type, not the screen's own query.
		remove_filter( 'pre_get_posts', array( $this, 'filter_list' ) );

		$terms   = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		$terms  = is_wp_error( $terms ) ? array() : $terms;
		$counts = $this->folder_counts( $terms, $post_type, $taxonomy );

		$folders = array();
		foreach ( $terms as $term ) {
			$folders[] = array(
				'id'     => (int) $term->term_id,
				'name'   => $term->name,
				'slug'   => $term->slug,
				'parent' => (int) $term->parent,
				'color'  => (string) get_term_meta( $term->term_id, self::COLOR_META, true ),
				'count'  => $counts[ (int) $term->term_id ] ?? 0,
			);
		}

		// "All" counts what the list table shows under All.
		$counts = (array) wp_count_posts( $post_type );
		$total  = 0;
		foreach ( array( 'publish', 'future', 'draft', 'pending', 'private', 'inherit' ) as $status ) {
			$total += isset( $counts[ $status ] ) ? (int) $counts[ $status ] : 0;
		}

		return array(
			'folders'       => $folders,
			'total'         => $total,
			'uncategorized' => (int) $this->get_uncategorized_posts( $post_type ),
		);
	}
}
