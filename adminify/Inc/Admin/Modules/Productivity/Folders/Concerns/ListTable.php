<?php
/**
 * Folders inside the list tables and the media modal.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\Folders\Concerns;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Folder pickers outside the tree: the list column, bulk action, uploader and attachment fields.
 * A trait so `$this` still reaches the Folders module's own state.
 */
trait ListTable {
	/**
	 * Post IDs whose Folder column was already rendered this request.
	 * Declared on the trait, the only code that uses it, so `self::$postIds` resolves.
	 *
	 * @var array<int, int>|null
	 */
	private static $postIds;

	/**
	 * What this trait needs from the class that composes it.
	 * Declared so analysers can resolve the calls and a missing method fails at load, not runtime.
	 */
	abstract public function get_folders_by_post( $post_ID, $return_type = 'ids' );
	abstract public function get_post_types();
	abstract public function is_module_active( $post_type = null );

	public function modify_columns_actions() {
		$post_types = $this->get_post_types();

		foreach ( $post_types as $post_type ) {
			if ( 'post' == $post_type ) {
				add_filter( 'manage_edit-post_columns', array( $this, 'manage_columns_head' ) );
				add_filter( 'manage_posts_columns', array( $this, 'manage_columns_head' ) );
				add_action( 'manage_posts_custom_column', array( $this, 'manage_columns_content' ), 10, 2 );
				add_filter( 'bulk_actions-edit-post', array( $this, 'custom_bulk_action' ) );
			} elseif ( 'page' == $post_type ) {
				add_filter( 'manage_edit-page_columns', array( $this, 'manage_columns_head' ) );
				add_filter( 'manage_page_posts_columns', array( $this, 'manage_columns_head' ) );
				add_action( 'manage_page_posts_custom_column', array( $this, 'manage_columns_content' ), 10, 2 );
				add_filter( 'bulk_actions-edit-page', array( $this, 'custom_bulk_action' ) );
			} elseif ( 'attachment' == $post_type ) {
				add_filter( 'manage_media_columns', array( $this, 'manage_columns_head' ) );
				add_action( 'manage_media_custom_column', array( $this, 'manage_columns_content' ), 10, 2 );
			} else {
				add_filter( 'manage_edit-' . $post_type . '_columns', array( $this, 'manage_columns_head' ), 99999 );
				add_action( 'manage_' . $post_type . '_posts_custom_column', array( $this, 'manage_columns_content' ), 2, 2 );
				add_filter( 'bulk_actions-edit-' . $post_type, array( $this, 'custom_bulk_action' ) );
			}
		}
	}

	function manage_columns_head( $posts_columns ) {
		$post_type = null;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( isset( $_REQUEST['post_type'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
			$post_type = sanitize_text_field( wp_unslash( $_REQUEST['post_type'] ) );
		}

		if ( $this->is_module_active( $post_type ) ) {
			$title = sprintf( __( 'Moving selected items', 'adminify' ), '<span class="adminify-folder-items--count"></span>' );
			return array(
				'adminify_move' => '<div class="adminify-move-multiple adminify-col" title="' . esc_attr__( 'Move selected items', 'adminify' ) . '"><span class="dashicons dashicons-move"></span><span class="adminify-move-file--title">' . wp_kses_post( $title ) . '</span><div class="adminify-items"></div></div>',
			) + (array) $posts_columns;
		}

		return $posts_columns;
	}

	function manage_columns_content( $column_name, $post_ID ) {
		$post_type = null;

		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( isset( $_REQUEST['post_type'] ) ) {
			// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
			$post_type = sanitize_text_field( wp_unslash( $_REQUEST['post_type'] ) );
		}

		$postIDs = self::$postIds;

		$folder_ids = $this->get_folders_by_post( $post_ID );
		$folder_ids = implode( ',', $folder_ids );

		if ( ! is_array( $postIDs ) ) {
			$postIDs = array();
		}

		if ( ! in_array( $post_ID, $postIDs ) ) {
			$postIDs[]     = $post_ID;
			self::$postIds = $postIDs;

			if ( $this->is_module_active( $post_type ) ) {
				if ( 'adminify_move' == $column_name ) {
					$title = get_the_title();
					if ( strlen( $title ) > 20 ) {
						$title = substr( $title, 0, 20 ) . '...';
					}
					// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses_custom() is a wp_kses() wrapper; output already escaped.
					echo Utils::kses_custom( '<div class="adminify-move-file" data-id="' . esc_attr( $post_ID ) . '" data-folders="' . esc_attr( $folder_ids ) . '"><span class="adminify-move dashicons dashicons-move"></span><span class="adminify-move-file--title">' . esc_html( $title ) . '</span></div>' );
				}
			}
		}
	}

	public function custom_bulk_action( $bulk_actions ) {
		$bulk_actions['move_to_folder'] = __( 'Move to Folder', 'adminify' );
		return $bulk_actions;
	}

	public function show_folders_in_list_filter() {
		global $typenow;
		if ( ! $this->is_module_active() ) {
			return;
		}
		if ( 'attachment' !== $typenow ) {
			return;
		}

    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		$selected = isset( $_GET['media_folder'] ) ? sanitize_text_field( wp_unslash( $_GET['media_folder'] ) ) : '';
		wp_dropdown_categories(
			array(
				'show_option_all' => 'All folders',
				'taxonomy'        => 'media_folder',
				'name'            => 'folder_id',
				'id'              => 'wp-adminify-media-folder-filter',
				'orderby'         => 'name',
				'selected'        => $selected,
				'hierarchical'    => true,
				'value_field'     => 'slug',
				'depth'           => 3,
				'hide_empty'      => false,
			)
		);
	}

	public function render_terms_dropdown( $post_id, $taxonomy ) {
		$selected_terms = wp_get_object_terms( $post_id, $taxonomy, array( 'fields' => 'ids' ) );
		$selected_term  = ! empty( $selected_terms ) ? $selected_terms[0] : 0;

		// Every folder at once, then walked by parent — not a query per node.
		$terms     = get_terms(
			array(
				'taxonomy'   => $taxonomy,
				'hide_empty' => false,
			)
		);
		$by_parent = array();
		foreach ( is_wp_error( $terms ) ? array() : $terms as $term ) {
			$by_parent[ (int) $term->parent ][] = $term;
		}

		echo '<select name="media_folder_select" class="media-folder-select" data-attachment-id="' . esc_attr( $post_id ) . '">';
		echo '<option value="">' . esc_html__( 'Select Folder', 'adminify' ) . '</option>';

		foreach ( $by_parent[0] ?? array() as $term ) {
			$this->render_term_option( $term, $selected_term, $taxonomy, 0, $by_parent );
		}

		echo '</select>';

		$this->add_folder_script();
	}

	public function render_term_option( $term, $selected_term, $taxonomy, $depth = 0, $by_parent = null ) {
		// A parent loop (corrupt data) would otherwise recurse until memory runs out.
		if ( $depth > 100 ) {
			return;
		}
			// Build the indentation from real non-breaking-space characters so it survives esc_html().
			$indent      = str_repeat( "\xC2\xA0\xC2\xA0\xC2\xA0", $depth );
			$is_selected = ( (int) $term->term_id === (int) $selected_term );

			echo '<option value="' . esc_attr( $term->term_id ) . '"';
		if ( $is_selected ) {
			echo ' selected="selected"';
		}
			echo '>' . esc_html( $indent ) . esc_html( $term->name ) . '</option>';

			// Children from the map render_terms_dropdown() built; queried
			// only when called without one.
			$children = null !== $by_parent
				? ( $by_parent[ (int) $term->term_id ] ?? array() )
				: get_terms(
					array(
						'taxonomy'   => $taxonomy,
						'hide_empty' => false,
						'parent'     => $term->term_id,
					)
				);

		if ( ! empty( $children ) && ! is_wp_error( $children ) ) {
			foreach ( $children as $child ) {
					$this->render_term_option( $child, $selected_term, $taxonomy, $depth + 1, $by_parent );
			}
		}
	}

	public function select_folder_when_upload() {
		if ( ! $this->options['media'] ) {
			return;
		}
		// Only show the folder selector to users who can upload media.
		if ( ! current_user_can( 'upload_files' ) ) {
			return;
		}
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		$selected = isset( $_GET['media_folder'] ) ? sanitize_text_field( wp_unslash( $_GET['media_folder'] ) ) : '';
		wp_dropdown_categories(
			array(
				'show_option_none' => 'Choose folder',
				'taxonomy'         => 'media_folder',
				'name'             => 'folder_id',
				'id'               => 'folders',
				'orderby'          => 'name',
				'selected'         => $selected,
				'hierarchical'     => true,
				'value_field'      => 'slug',
				'hide_empty'       => 0,
			)
		);
	}

	public function assign_media_folder_to_new_attachment( $post_ID ) {

		// Authorization: only users who can edit this attachment may change its folder.
		if ( ! current_user_can( 'upload_files' ) || ! current_user_can( 'edit_post', $post_ID ) ) {
			return;
		}

		// CSRF: the media upload request is signed with core's media-form nonce.
		$nonce = isset( $_POST['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_POST['_wpnonce'] ) ) : '';
		if ( ! $nonce || ! wp_verify_nonce( $nonce, 'media-form' ) ) {
			return;
		}

		$folder_id = isset( $_POST['folder_id'] ) ? sanitize_text_field( wp_unslash( $_POST['folder_id'] ) ) : '';

		if ( '' !== $folder_id && '-1' !== $folder_id ) {
			$term = get_term_by( 'slug', $folder_id, 'media_folder' );
			if ( ! $term && is_numeric( $folder_id ) ) {
				$term = get_term_by( 'id', (int) $folder_id, 'media_folder' );
			}

			if ( $term && ! is_wp_error( $term ) ) {
				wp_set_object_terms( $post_ID, (int) $term->term_id, 'media_folder' );
			} else {
				// if ( defined( 'WP_DEBUG' ) && WP_DEBUG ) {
				// error_log( 'Media Folder: Could not find term for value "' . $folder_id . '" for attachment ID ' . $post_ID );
				// }
			}
		}
	}

	public function edit_attachment_fields( $form_fields, $post ) {
		$folder_fields = array(
			'label'        => __( 'Folders', 'adminify' ),
			'show_in_edit' => false,
			'input'        => 'html',
			'value'        => '',
		);

		$taxonomy_name = 'media_folder';

		// get the assigned media library folders from the cache
		$terms = get_the_terms( $post->ID, $taxonomy_name );
		if ( $terms ) {
			$folder_fields['value'] = join( ', ', wp_list_pluck( $terms, 'slug' ) );
		}

		ob_start();
		$this->render_terms_dropdown( $post->ID, $taxonomy_name );
		$html = ob_get_contents();
		ob_end_clean();

		$folder_fields['html']         = $html;
		$form_fields[ $taxonomy_name ] = $folder_fields;

		return $form_fields;
	}

	public function modify_attachment_for_js( $response ) {
		if ( ! (bool) $this->options['media'] ) {
			return $response;
		}

		// get_the_terms(): once per attachment in a media-grid page, so read
		// the term cache the attachments query primed instead of querying.
		$folders                  = get_the_terms( $response['id'], 'media_folder' );
		$folder_ids               = is_array( $folders ) ? wp_list_pluck( $folders, 'term_id' ) : array();
		$response['media_folder'] = implode( ',', $folder_ids );

		return $response;
	}

	/**
	 * The attachment details' folder dropdown saves as soon as it changes,
	 * through the same route the sidebar uses (FoldersController::assign).
	 *
	 * @return void
	 */
	public function add_folder_script() {
		$route = esc_url_raw( rest_url( 'adminify/v2/folders/attachment/assign' ) );
		$nonce = wp_create_nonce( 'wp_rest' );
		?>
		<script>
		jQuery(function ($) {
			$(document).off('change.adminifyFolder', '.media-folder-select').on('change.adminifyFolder', '.media-folder-select', function () {
				var $select = $(this);
				var previous = $select.data('prev-value') || '';
				var folder = parseInt($select.val(), 10) || 0;
				$select.prop('disabled', true);
				fetch(<?php echo wp_json_encode( $route ); ?>, {
					method: 'POST',
					credentials: 'same-origin',
					headers: { 'Content-Type': 'application/json', 'X-WP-Nonce': <?php echo wp_json_encode( $nonce ); ?> },
					body: JSON.stringify({ items: [parseInt($select.data('attachment-id'), 10)], folder: folder, mode: 'move' })
				}).then(function (res) {
					if (!res.ok) { throw new Error(res.statusText); }
					$select.data('prev-value', $select.val());
				}).catch(function () {
					$select.val(previous);
				}).finally(function () {
					$select.prop('disabled', false);
				});
			});
		});
		</script>
		<?php
	}
}
