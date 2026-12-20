<?php
/**
 * Show Taxonomy ID Column module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\ShowTaxonomyIdColumn
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\ShowTaxonomyIdColumn;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Adds a sortable "ID" column to the terms list of every taxonomy with an admin screen.
 */
class ShowTaxonomyIdColumn extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Runs only while the module is on; keep the constructor empty and hook here.
	 */
	public function boot(): void {
		// Taxonomies are registered on `init`; admin_init comes after, and
		// before any terms screen asks for its columns.
		add_action( 'admin_init', array( $this, 'add_columns' ) );
	}

	/**
	 * Hook the column into each taxonomy's terms screen.
	 *
	 * @return void
	 */
	public function add_columns() {
		// The same list the taxonomy fields pick from, so the two cannot disagree.
		foreach ( SettingsOptions::slugs( SettingsOptions::TAXONOMIES ) as $taxonomy ) {
			add_filter( "manage_edit-{$taxonomy}_columns", array( $this, 'column_head' ) );
			add_filter( "manage_edit-{$taxonomy}_sortable_columns", array( $this, 'sortable_column' ) );
			add_filter( "manage_{$taxonomy}_custom_column", array( $this, 'column_content' ), 11, 3 );
		}
	}

	/**
	 * Add the column.
	 *
	 * @param array $columns Terms table columns.
	 * @return array
	 */
	public function column_head( $columns ) {
		$columns['tax_id'] = esc_html__( 'ID', 'adminify' );

		return $columns;
	}

	/**
	 * Make the column sort by term ID.
	 *
	 * @param array $columns Sortable columns: column => orderby.
	 * @return array
	 */
	public function sortable_column( $columns ) {
		$columns['tax_id'] = 'term_id';

		return $columns;
	}

	/**
	 * The cell: the term's ID.
	 *
	 * @param string $value   Cell output so far.
	 * @param string $name    Column id.
	 * @param int    $term_id Row's term.
	 * @return string
	 */
	public function column_content( $value, $name, $term_id ) {
		return 'tax_id' === $name ? (string) (int) $term_id : $value;
	}
}
