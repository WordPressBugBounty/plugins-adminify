<?php
/**
 * Which mode applies: the site default, the user's choice, the schedule.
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

/**
 * The inputs the controller decides with, each looked up once per request.
 * PHP decides only what it can; system preference and schedule hours resolve in the browser.
 */
trait ResolvesMode {

	/** @var array<string, mixed> Per-request answers, by name. */
	private $resolved = array();

	/**
	 * What this trait needs from the class that composes it.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function settings(): array;

	/**
	 * The site default, checked.
	 *
	 * @return string light, dark or system.
	 */
	protected function default_mode(): string {
		if ( ! array_key_exists( 'default', $this->resolved ) ) {
			$mode = (string) $this->settings()['default_mode'];

			$this->resolved['default'] = in_array( $mode, ColorMode::MODES, true ) ? $mode : ColorMode::LIGHT;
		}

		return $this->resolved['default'];
	}

	/**
	 * The current user's own choice, '' for none.
	 *
	 * @return string
	 */
	protected function user_mode(): string {
		if ( ! array_key_exists( 'user', $this->resolved ) ) {
			$mode = (string) get_user_meta( get_current_user_id(), ColorMode::USER_META, true );

			$this->resolved['user'] = in_array( $mode, ColorMode::MODES, true ) ? $mode : '';
		}

		return $this->resolved['user'];
	}

	/**
	 * How long the current user's choice holds against the schedule
	 * (ColorMode::USER_META_HOLD), '' for none.
	 *
	 * @return string
	 */
	protected function user_hold(): string {
		return (string) get_user_meta( get_current_user_id(), ColorMode::USER_META_HOLD, true );
	}

	/**
	 * The dark schedule as ['start' => 'HH:MM', 'end' => 'HH:MM'], or null; the Pro half fills it in.
	 * A user's choice overrides it only until its next start or end.
	 *
	 * @return array<string, string>|null
	 */
	protected function schedule(): ?array {
		if ( ! array_key_exists( 'schedule', $this->resolved ) ) {
			$schedule = apply_filters( 'pxlbsadminify_module/admin/light_dark_mode/schedule', null );

			$this->resolved['schedule'] = is_array( $schedule ) ? $schedule : null;
		}

		return $this->resolved['schedule'];
	}

	/**
	 * 'light' or 'dark' when PHP can tell without the browser; '' when it
	 * depends on the OS setting or the schedule.
	 *
	 * @return string
	 */
	protected function known_mode(): string {
		// While the schedule is on, whether a choice still holds is the browser's call.
		if ( null !== $this->schedule() ) {
			return '';
		}

		$mode = '' !== $this->user_mode() ? $this->user_mode() : $this->default_mode();

		return ColorMode::SYSTEM === $mode ? '' : $mode;
	}
}
