<?php
/**
 * The admin-bar switcher and its save.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\LightDarkMode\Services\ColorMode;
use PXLBSAdminify\Inc\Admin\Modules\ModulesManager;

/**
 * The admin-bar Light/Dark/System switcher and the AJAX action saving it to `color_mode` user meta.
 */
trait Switcher {

	/**
	 * The mode the bar icon shows: the user's choice, else the site default.
	 * Under a schedule the controller swaps it on load, since only the browser knows the hour.
	 *
	 * @return string light, dark or system.
	 */
	protected function shown_mode(): string {
		return '' !== $this->user_mode() ? $this->user_mode() : $this->default_mode();
	}

	/**
	 * Whether the switcher is on in the module's settings.
	 *
	 * @return bool
	 */
	protected function switcher_enabled(): bool {
		return ! empty( $this->settings()['show_switcher'] );
	}

	/**
	 * The modes a switcher offers, mode => label: the admin bar's, and the
	 * controller's for other switchers (Admin UI Builder's topbar).
	 *
	 * @return array<string, string>
	 */
	protected function mode_labels(): array {
		return array(
			ColorMode::LIGHT  => __( 'Light', 'adminify' ),
			ColorMode::DARK   => __( 'Dark', 'adminify' ),
			ColorMode::SYSTEM => __( 'System', 'adminify' ),
		);
	}

	/**
	 * The admin-bar switcher: an icon showing the mode, with a Light/Dark/System dropdown.
	 * The controller (admin.js) opens it and saves the pick; css/switcher.css styles it.
	 *
	 * @param \WP_Admin_Bar $bar Admin bar.
	 * @return void
	 */
	public function add_switcher( $bar ) {
		if ( ! is_admin() || ! current_user_can( 'read' ) ) {
			return;
		}

		$items = '';

		foreach ( $this->mode_labels() as $mode => $label ) {
			$items .= sprintf(
				'<div class="pxlbsadminify-mode-%1$s%2$s" role="button" tabindex="0" data-mode="%1$s">%3$s<span>%4$s</span></div>',
				$mode,
				$mode === $this->user_mode() ? ' pxlbsadminify-is-active' : '',
				self::icon( $mode ),
				esc_html( $label )
			);
		}

		// No href: WordPress renders it as an .ab-empty-item, as v4's was.
		$bar->add_node(
			array(
				'id'     => 'pxlbsadminify-color-mode-switcher',
				'parent' => 'top-secondary',
				'title'  => '<div id="pxlbsadminify-color-mode-wrapper">'
					. '<div class="pxlbsadminify-mode-icon pxlbsadminify-color-mode-' . esc_attr( $this->shown_mode() ) . '-active" role="button" tabindex="0" aria-haspopup="true" aria-expanded="false" aria-label="' . esc_attr__( 'Light/Dark Mode', 'adminify' ) . '">'
					. self::icon( ColorMode::DARK ) . self::icon( ColorMode::LIGHT ) . self::icon( ColorMode::SYSTEM )
					. '</div>'
					. '<div class="pxlbsadminify-light-dark-dropdown">' . $items . '</div>'
					. '</div>',
			)
		);
	}

	/**
	 * Save the user's mode and how long it holds against the schedule; any other value clears both.
	 * For users who may edit the module, the pick is saved as the Mode setting too.
	 *
	 * @return void
	 */
	public function save_user_mode() {
		check_ajax_referer( ColorMode::AJAX_ACTION, 'security' );

		if ( ! current_user_can( 'read' ) ) {
			wp_send_json_error( null, 403 );
		}

		$user_id = get_current_user_id();
		$mode    = isset( $_POST['mode'] ) ? sanitize_key( wp_unslash( $_POST['mode'] ) ) : '';
		$hold    = isset( $_POST['hold'] ) ? sanitize_text_field( wp_unslash( $_POST['hold'] ) ) : '';

		if ( in_array( $mode, ColorMode::MODES, true ) ) {
			if ( self::sets_mode() && $mode !== $this->default_mode() ) {
				$modules                = ModulesManager::instance();
				$stored                 = (array) $modules->module_data( $this->id(), array() );
				$stored['default_mode'] = $mode;
				$modules->save_module_data( $this->id(), $stored );
			}
			update_user_meta( $user_id, ColorMode::USER_META, $mode );
		} else {
			delete_user_meta( $user_id, ColorMode::USER_META );
			$hold = '';
		}

		if ( preg_match( '/^until:\d{1,15}$/', $hold ) ) {
			update_user_meta( $user_id, ColorMode::USER_META_HOLD, $hold );
		} else {
			delete_user_meta( $user_id, ColorMode::USER_META_HOLD );
		}

		wp_send_json_success( array( 'mode' => $mode ) );
	}

	/**
	 * A Mode saved from the settings panel (REST only) becomes the saving admin's switcher pick too.
	 * Fires on add_option_ / update_option_ of the module option; both pass the new value second.
	 *
	 * @param mixed $first Old value, or the option name on add.
	 * @param mixed $value New value.
	 * @return void
	 */
	public function sync_mode_to_user( $first, $value ) {
		if ( ! ( defined( 'REST_REQUEST' ) && REST_REQUEST ) || ! self::sets_mode() ) {
			return;
		}

		$mode = is_array( $value ) ? (string) ( $value['default_mode'] ?? '' ) : '';
		if ( ! in_array( $mode, ColorMode::MODES, true ) ) {
			return;
		}

		update_user_meta( get_current_user_id(), ColorMode::USER_META, $mode );
		delete_user_meta( get_current_user_id(), ColorMode::USER_META_HOLD );
	}

	/**
	 * Whether the current user's pick is also the Mode setting: whoever may
	 * edit module settings (Inc/Admin/API/Middleware/AuthMiddleware).
	 *
	 * @return bool
	 */
	private static function sets_mode(): bool {
		return current_user_can( 'manage_options' );
	}

	/**
	 * The mode icons, keeping v4's class names, drawn in currentColor to match the admin bar.
	 *
	 * @param string $mode light, dark or system.
	 * @return string
	 */
	private static function icon( $mode ) {
		$icons = array(
			ColorMode::LIGHT  => '<svg viewBox="0 0 24 24" width="24" height="24" class="pxlbsadminify-light-icon" aria-hidden="true"><path fill="currentColor" d="M12,9c1.65,0,3,1.35,3,3s-1.35,3-3,3s-3-1.35-3-3S10.35,9,12,9 M12,7c-2.76,0-5,2.24-5,5s2.24,5,5,5s5-2.24,5-5 S14.76,7,12,7L12,7z M2,13l2,0c0.55,0,1-0.45,1-1s-0.45-1-1-1l-2,0c-0.55,0-1,0.45-1,1S1.45,13,2,13z M20,13l2,0c0.55,0,1-0.45,1-1 s-0.45-1-1-1l-2,0c-0.55,0-1,0.45-1,1S19.45,13,20,13z M11,2v2c0,0.55,0.45,1,1,1s1-0.45,1-1V2c0-0.55-0.45-1-1-1S11,1.45,11,2z M11,20v2c0,0.55,0.45,1,1,1s1-0.45,1-1v-2c0-0.55-0.45-1-1-1C11.45,19,11,19.45,11,20z M5.99,4.58c-0.39-0.39-1.03-0.39-1.41,0 c-0.39,0.39-0.39,1.03,0,1.41l1.06,1.06c0.39,0.39,1.03,0.39,1.41,0s0.39-1.03,0-1.41L5.99,4.58z M18.36,16.95 c-0.39-0.39-1.03-0.39-1.41,0c-0.39,0.39-0.39,1.03,0,1.41l1.06,1.06c0.39,0.39,1.03,0.39,1.41,0c0.39-0.39,0.39-1.03,0-1.41 L18.36,16.95z M19.42,5.99c0.39-0.39,0.39-1.03,0-1.41c-0.39-0.39-1.03-0.39-1.41,0l-1.06,1.06c-0.39,0.39-0.39,1.03,0,1.41 s1.03,0.39,1.41,0L19.42,5.99z M7.05,18.36c0.39-0.39,0.39-1.03,0-1.41c-0.39-0.39-1.03-0.39-1.41,0l-1.06,1.06 c-0.39,0.39-0.39,1.03,0,1.41s1.03,0.39,1.41,0L7.05,18.36z"/></svg>',
			ColorMode::DARK   => '<svg viewBox="0 0 24 24" width="24" height="24" class="pxlbsadminify-dark-icon" aria-hidden="true"><path fill="currentColor" d="M9.37,5.51C9.19,6.15,9.1,6.82,9.1,7.5c0,4.08,3.32,7.4,7.4,7.4c0.68,0,1.35-0.09,1.99-0.27C17.45,17.19,14.93,19,12,19 c-3.86,0-7-3.14-7-7C5,9.07,6.81,6.55,9.37,5.51z M12,3c-4.97,0-9,4.03-9,9s4.03,9,9,9s9-4.03,9-9c0-0.46-0.04-0.92-0.1-1.36 c-0.98,1.37-2.58,2.26-4.4,2.26c-2.98,0-5.4-2.42-5.4-5.4c0-1.81,0.89-3.42,2.26-4.4C12.92,3.04,12.46,3,12,3L12,3z"/></svg>',
			ColorMode::SYSTEM => '<svg viewBox="0 0 22 18" width="16" height="16" class="pxlbsadminify-system-icon" aria-hidden="true"><path fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" d="M20 13V4.2C20 3.0799 20 2.51984 19.782 2.09202C19.5903 1.71569 19.2843 1.40973 18.908 1.21799C18.4802 1 17.9201 1 16.8 1H5.2C4.07989 1 3.51984 1 3.09202 1.21799C2.71569 1.40973 2.40973 1.71569 2.21799 2.09202C2 2.51984 2 3.0799 2 4.2V13M3.66667 17H18.3333C18.9533 17 19.2633 17 19.5176 16.9319C20.2078 16.7469 20.7469 16.2078 20.9319 15.5176C21 15.2633 21 14.9533 21 14.3333C21 14.0233 21 13.8683 20.9659 13.7412C20.8735 13.3961 20.6039 13.1265 20.2588 13.0341C20.1317 13 19.9767 13 19.6667 13H2.33333C2.02334 13 1.86835 13 1.74118 13.0341C1.39609 13.1265 1.12654 13.3961 1.03407 13.7412C1 13.8683 1 14.0233 1 14.3333C1 14.9533 1 15.2633 1.06815 15.5176C1.25308 16.2078 1.79218 16.7469 2.48236 16.9319C2.73669 17 3.04669 17 3.66667 17Z"/></svg>',
		);

		return $icons[ $mode ] ?? '';
	}
}
