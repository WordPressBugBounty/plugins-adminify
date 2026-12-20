<?php
/**
 * Menu Duplicator module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Productivity\MenuDuplicator
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Productivity\MenuDuplicator;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * On nav-menus.php: a "Duplicate Menu" button and a per-item "Duplicate" link.
 * Both require `edit_theme_options`.
 */
class MenuDuplicator extends BaseModule {

	/**
	 * {@inheritDoc}
	 * Printed in the footer once the publishing box exists; the duplicate redirect runs before the button.
	 */
	public function boot(): void {
		add_action( 'admin_footer', array( $this, 'creating_menu_duplicate' ), 6 );
		add_action( 'admin_footer', array( $this, 'add_duplicate_button' ), 11 );
		add_action( 'admin_footer', array( $this, 'duplicate_nav_menu_item' ), 12 );
	}

	/**
	 * The "Duplicate Menu" button, appended beside Save.
	 *
	 * @return void
	 */
	public function add_duplicate_button() {
		// Only users who can manage menus may see/use the duplicate action.
		if ( ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		$current_screen = get_current_screen();
		$current_menu   = (int) get_user_option( 'nav_menu_recently_edited' );
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only check, no state change.
		if ( 'nav-menus' == $current_screen->id && isset( $_GET['menu'] ) && sanitize_text_field( wp_unslash( $_GET['menu'] ) ) != '0' ) {
			// CSRF protection: sign the duplicate action with a nonce tied to the menu id.
			$duplicate_url = wp_nonce_url(
				add_query_arg( 'adminify-menu-duplicate', $current_menu, admin_url( 'nav-menus.php' ) ),
				'adminify_duplicate_menu_' . $current_menu
			);
			$return        = '';
			$return       .= '<div class="AdminifyDuplicateMenuSpinenr spinner"></div><a class="AdminifyDuplicateMenuClick button button-primary button-large menu-save" href="' . esc_url( $duplicate_url ) . '">' . __( 'Duplicate Menu', 'adminify' ) . '</a>';
			?>
			<script type="text/javascript">
				var update_menu_form = jQuery('#update-nav-menu');
				update_menu_form.find('.publishing-action').append('<?php echo Utils::kses_custom( $return ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses_custom() is a wp_kses() wrapper; output already escaped. ?>');
				jQuery('.AdminifyDuplicateMenuClick').click(function() {
					jQuery('.AdminifyDuplicateMenuSpinenr').addClass('is-active').show();
				});
			</script>
			<?php
		}
	}

	/**
	 * Perform a duplication the button asked for, then redirect to the copy.
	 *
	 * @return void
	 */
	public function creating_menu_duplicate() {
		$current_screen = get_current_screen();
		if ( 'nav-menus' == $current_screen->id ) {
			if ( isset( $_GET['adminify-menu-duplicate'] ) ) {

				$id = intval( wp_unslash( $_GET['adminify-menu-duplicate'] ) );

				// Authorization: only menu managers may duplicate.
				if ( ! current_user_can( 'edit_theme_options' ) ) {
					return;
				}

				// CSRF: verify the nonce that was attached to the duplicate link.
				$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
				if ( ! wp_verify_nonce( $nonce, 'adminify_duplicate_menu_' . $id ) ) {
					wp_die( esc_html__( 'Security check failed.', 'adminify' ) );
				}

				$source    = wp_get_nav_menu_object( $id );
				$duplicate = $this->render_menu_duplicate( $id, $source->name . ' ' . __( '(Copy)', 'adminify' ) );
				if ( $duplicate ) {
					?>
					<script type="text/javascript">
						window.location.replace("<?php echo esc_url( admin_url( 'nav-menus.php?action=edit&menu=' . $duplicate ) ); ?>");
					</script>
					<?php
				} else {
					?>
					<script type="text/javascript">
						window.location.replace("<?php echo esc_url( admin_url( 'nav-menus.php' ) ); ?>");
					</script>
					<?php
				}
			}
		}
	}

	/**
	 * Copy a menu and every item in it, keeping the parent/child tree.
	 *
	 * @param int|null    $id   Menu to copy.
	 * @param string|null $name Name for the copy. A name already in use gets
	 *                          another "(Copy)" appended until one is free.
	 * @return int|false The new menu's id, or false when nothing was created.
	 */
	public function render_menu_duplicate( $id = null, $name = null ) {

		// Sanity check
		if ( empty( $id ) || empty( $name ) ) {
			return false;
		}

		$id           = intval( $id );
		$name         = sanitize_text_field( $name );
		$source       = wp_get_nav_menu_object( $id );
		$source_items = wp_get_nav_menu_items( $id );

		$menu_exists = wp_get_nav_menu_object( $name );

		if ( ! $menu_exists ) {
			$new_id = wp_create_nav_menu( $name );
		} else {
			return $new_id = $this->render_menu_duplicate( $id, $name . ' ' . __( '(Copy)', 'adminify' ) );
		}

		if ( ! $new_id || is_array( $new_id ) ) {
			return false;
		}

		// Key is the original db ID, val is the new
		$rel = array();

		$i = 1;
		foreach ( $source_items as $menu_item ) {
			$args = array(
				'menu-item-db-id'       => $menu_item->db_id,
				'menu-item-object-id'   => $menu_item->object_id,
				'menu-item-object'      => $menu_item->object,
				'menu-item-position'    => $i,
				'menu-item-type'        => $menu_item->type,
				'menu-item-title'       => $menu_item->title,
				'menu-item-url'         => $menu_item->url,
				'menu-item-description' => $menu_item->description,
				'menu-item-attr-title'  => $menu_item->attr_title,
				'menu-item-target'      => $menu_item->target,
				'menu-item-classes'     => implode( ' ', $menu_item->classes ),
				'menu-item-xfn'         => $menu_item->xfn,
				'menu-item-status'      => $menu_item->post_status,
			);

			$parent_id = wp_update_nav_menu_item( $new_id, 0, $args );

			$rel[ $menu_item->db_id ] = $parent_id;

			// did it have a parent? if so, we need to update with the NEW ID
			if ( $menu_item->menu_item_parent ) {
				$args['menu-item-parent-id'] = $rel[ $menu_item->menu_item_parent ];
				$parent_id                   = wp_update_nav_menu_item( $new_id, $parent_id, $args );
			}

			// allow developers to run any custom functionality they'd like
			do_action( 'pxlbsadminify_module/productivity/menu_duplicator/duplicate_item', $menu_item, $args );

			++$i;
		}

		return $new_id;
	}

	/**
	 * The per-item "Duplicate" link, cloned through core's `add-menu-item` AJAX action.
	 *
	 * @return void
	 */
	public function duplicate_nav_menu_item() {
		global $pagenow;

		if ( 'nav-menus.php' != $pagenow || ! current_user_can( 'edit_theme_options' ) ) {
			return;
		}

		?>
		<script type="text/javascript">
			(function($) {

				"use strict";

				function adminifyGetMenuID(el) {
					return el.attr('id').replace('menu-item-', '') * 1;
				}

				function adminifyGetMenu(el) {
					return el.get(0).className.split('menu-item-depth-')[1].split(' ')[0];
				}

				$(document).on('mouseover', 'li.menu-item:not(.adminify-duplicator-enabled)', function(e) {

					var menu_item_enable = $(this).addClass('adminify-duplicator-enabled');

					menu_item_enable.find('.menu-item-actions').append('<span class="meta-sep hide-if-no-js"> | </span><a class="item-duplicate-this submitcancel hide-if-no-js" href="#"><?php echo esc_js( __( 'Duplicate', 'adminify' ) ); ?></a>');

				});

				$(document).on('click', 'li.menu-item.adminify-duplicator-enabled .item-duplicate-this', function(e) {

					e.preventDefault();
					var li = $(this).closest('li.menu-item'),
						depth = 'menu-item-depth-' + adminifyGetMenu(li),
						availables = $('#menu-to-edit li[id^=menu-item-]'),
						ids = [],
						nowId = adminifyGetMenuID(li),
						newId, newEl, form_data;

					form_data = {
						action: 'add-menu-item',
						menu: $('#menu').val(),
						'menu-settings-column-nonce': $('#menu-settings-column-nonce').val(),
						'menu-item': {
							'-1': {
								'menu-item-db-id': 0,
								'menu-item-object-id': li.find('input.menu-item-data-object-id').val(),
								'menu-item-object': li.find('input.menu-item-data-object').val(),
								'menu-item-parent-id': li.find('input.menu-item-data-parent-id').val(),
								'menu-item-type': li.find('input.menu-item-data-type').val(),
								'menu-item-title': li.find('input.edit-menu-item-title').val(),
								'menu-item-url': li.find('input.edit-menu-item-url').val(),
								'menu-item-description': li.find('textarea.edit-menu-item-description').val(),
								'menu-item-attr-title': li.find('input.edit-menu-item-attr-title').val(),
								'menu-item-target': li.find('.field-link-target input[type=checkbox]').is(':checked') ? '_blank' : '',
								'menu-item-classes': li.find('input.edit-menu-item-classes').val(),
								'menu-item-xfn': li.find('input.edit-menu-item-xfn').val()
							}
						}
					};

					$.post(ajaxurl, form_data, function(menuMarkup) {

						var newElement = $(menuMarkup);

						$('.hide-column-tog').not(':checked').each(function() {
							newElement.find('.field-' + $(this).val()).addClass('hidden-field');
						});

						newElement.removeClass('menu-item-depth-0');
						newElement.addClass(depth);

						newElement = newElement.wrap('<div>').parent().html();

						if (li.next().hasClass(depth) || li.parent().children('li').last().get(0) === li.get(0)) {
							li.after(newElement);
						} else if (adminifyGetMenu(li.next()) < adminifyGetMenu(li)) {
							li.after(newElement);
						} else {
							if (adminifyGetMenu(li) != 0) {
								depth = 'menu-item-depth-' + (adminifyGetMenu(li) - 1);
							}
							li.nextUntil('.' + depth).last().after(newElement);
						}
					});

				});

			})(jQuery)
		</script>
		<?php
	}
}
