<?php
/**
 * White label: the admin bar.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\WhiteLabel
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\WhiteLabel;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * The admin bar greeting and the items a client should not see.
 * When the Admin Bar Editor plugin is active, the greeting is left to it.
 */
class AdminBar {

	public function __construct() {
		if ( $this->greeting_changed() && ! class_exists( '\JewelTheme\AdminBarEditor\AdminBarEditor' ) ) {
			add_filter( 'admin_bar_menu', array( $this, 'change_howdy_text' ), 9999 );
		}

		if ( Settings::wordpress( 'adminbar_cleanup' ) ) {
			add_action( 'wp_before_admin_bar_render', array( $this, 'cleanup' ), 0 );
		}
	}

	/**
	 * Whether the greeting is removed or reworded.
	 *
	 * @return bool
	 */
	private function greeting_changed(): bool {
		return (bool) Settings::wordpress( 'remove_howdy' ) || '' !== (string) Settings::wordpress( 'howdy_text', '' );
	}

	/**
	 * The greeting for a user as white label has it: WordPress's "Howdy, name", its word
	 * replaced, or the name alone when removed. Plain text, for the Admin UI Builder shell.
	 *
	 * @param string $name The user's display name.
	 * @return string
	 */
	public static function greeting( string $name ): string {
		if ( Settings::wordpress( 'remove_howdy' ) ) {
			return $name;
		}

		/* translators: %s: The user's display name. */
		$greeting = sprintf( __( 'Howdy, %s' ), $name ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's string, translated with it.
		$word     = trim( wp_strip_all_tags( (string) Settings::wordpress( 'howdy_text', '' ) ) );

		return '' === $word ? $greeting : str_replace( 'Howdy', $word, $greeting );
	}

	/**
	 * Remove the greeting, or replace the word.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar being built.
	 * @return void
	 */
	public function change_howdy_text( $wp_admin_bar ): void {
		$this->change_dropdown_greeting( $wp_admin_bar );

		if ( Settings::wordpress( 'remove_howdy' ) ) {
			// Core's node cannot be reworded in place — it is rebuilt without
			// the greeting, keeping the avatar and the profile link.
			remove_action( 'admin_bar_menu', 'wp_admin_bar_my_account_item', 7 );

			$user_id = get_current_user_id();
			$avatar  = get_avatar( $user_id, 26 );

			$wp_admin_bar->add_menu(
				array(
					'id'     => 'my-account',
					'parent' => 'top-secondary',
					'title'  => wp_get_current_user()->display_name . $avatar,
					'href'   => get_edit_profile_url( $user_id ),
					'meta'   => array( 'class' => $avatar ? 'with-avatar' : 'no-avatar' ),
				)
			);

			return;
		}

		$howdy_text = (string) Settings::wordpress( 'howdy_text', '' );
		$my_account = $wp_admin_bar->get_node( 'my-account' );

		if ( '' === $howdy_text || ! isset( $my_account->title ) ) {
			return;
		}

		$wp_admin_bar->add_node(
			array(
				'id'     => 'my-account',
				'parent' => 'top-secondary',
				'title'  => str_replace( 'Howdy', Utils::kses_custom( $howdy_text ), $my_account->title ),
			)
		);
	}

	/**
	 * WordPress 7.2 greets in the account dropdown, not in the bar; older ones have no greeting there.
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar being built.
	 * @return void
	 */
	private function change_dropdown_greeting( $wp_admin_bar ): void {
		$info = $wp_admin_bar->get_node( 'user-info' );

		if ( ! isset( $info->title ) ) {
			return;
		}

		$user = wp_get_current_user();
		$name = "<span class='user-display-name'>" . esc_html( $user->display_name ? $user->display_name : $user->user_login ) . '</span>';
		/* translators: %s: The user's display name. */
		$howdy = __( 'Howdy, %s' ); // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's string, translated with it.
		$word  = Utils::kses_custom( (string) Settings::wordpress( 'howdy_text', '' ) );
		$new   = Settings::wordpress( 'remove_howdy' ) ? $name : str_replace( array( 'Howdy', '%s' ), array( $word, $name ), $howdy );

		$wp_admin_bar->add_node(
			array(
				'id'    => 'user-info',
				'title' => str_replace( sprintf( $howdy, $name ), $new, $info->title ),
			)
		);
	}

	/**
	 * Remove the ticked items from the bar.
	 *
	 * @return void
	 */
	public function cleanup(): void {
		global $wp_admin_bar;

		$nodes = array(
			'wp_logo'   => 'wp-logo',
			'site_name' => 'site-name',
			'comments'  => 'comments',
		);

		/**
		 * Filter the admin bar items white label can remove.
		 *
		 * Pro adds the agency-only entries (updates, "New" button) here.
		 *
		 * @param array<string, string> $nodes setting value => admin bar node id.
		 */
		$nodes = apply_filters( 'pxlbsadminify_white_label_adminbar_nodes', $nodes );

		foreach ( (array) Settings::wordpress( 'adminbar_cleanup', array() ) as $item ) {
			if ( isset( $nodes[ $item ] ) ) {
				$wp_admin_bar->remove_menu( $nodes[ $item ] );
			}
		}
	}
}
