<?php
/**
 * Settings › General › Privacy & Feedback: Adminify's setup of the Pixar Labs Insights library.
 *
 * @package PXLBSAdminify\Inc\Admin\Settings
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Settings;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\ModuleState;
use PXLBSAdminify\Inc\Admin\Shared\Pro;

require_once PXLBSADMINIFY_PATH . '/Libs/insights/class-insights.php';

/**
 * Both are off until the admin switches them on (WordPress.org guideline 7: no calls without consent).
 */
class Privacy {

	/** The weekly usage report's cron hook. */
	const HOOK = 'pxlbsadminify_usage_ping';

	/** Why a module was switched off (dev/admin/settings/pages/modules/_components/ModuleFeedback.tsx). */
	const REASONS = array( 'not_needed', 'not_working', 'conflict', 'confusing', 'other' );

	/**
	 * The one instance; single because the library adds hooks.
	 *
	 * @var Privacy|null
	 */
	private static $instance = null;

	/**
	 * Sends the reports.
	 *
	 * @var \PixarLabs_Insights
	 */
	private $insights;

	/**
	 * The one instance.
	 *
	 * @return Privacy
	 */
	public static function instance(): Privacy {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Hand Adminify's consent, fields and CRM lists to the library.
	 */
	private function __construct() {
		$this->insights = new \PixarLabs_Insights(
			array(
				'slug'            => PXLBSADMINIFY_SLUG,
				'version'         => PXLBSADMINIFY_VER,
				'hook'            => self::HOOK,
				'settings_option' => SettingsStore::OPTION,
				'consent'         => array( $this, 'consent' ),
				'usage'           => array( $this, 'usage' ),
				'is_pro'          => array( Pro::class, 'is_active' ),
				// The lists and tags the deactivation survey files under (User_Data).
				'list_id'         => array( 3, 23 ),
				'tag_id'          => array( 103, 40, 45 ),
			)
		);
	}

	/**
	 * Whether a switch is on; both default to off.
	 *
	 * @param string $kind usage or feedback.
	 * @return bool
	 */
	public function consent( string $kind ): bool {
		// Read fresh: the store caches the option per request, and sync() runs right after a save.
		$settings = get_option( SettingsStore::OPTION, array() );
		$key      = 'usage' === $kind ? 'usage_analytics' : 'feedback_popups';

		return ! empty( $settings['panel_privacy'][ $key ] );
	}

	/**
	 * Adminify's weekly field: its active modules, as category/id.
	 *
	 * @return array<string, string>
	 */
	public function usage(): array {
		$active = array();
		foreach ( ModuleState::instance()->all() as $category => $modules ) {
			foreach ( $modules as $id => $on ) {
				if ( $on ) {
					$active[] = $category . '/' . $id;
				}
			}
		}

		return array( 'module_usage' => implode( ', ', $active ) );
	}

	/**
	 * Send why a module was switched off, as a note on the admin's contact.
	 *
	 * @param string $module Module id.
	 * @param string $reason One of REASONS.
	 * @param string $note   Optional words.
	 * @return bool False when Feedback Popups is off.
	 */
	public function send_module_feedback( string $module, string $reason, string $note ): bool {
		// English on purpose: the Adminify team reads it in the CRM.
		return $this->insights->feedback(
			sprintf( 'Module switched off: %1$s. Reason: %2$s.%3$s', $module, $reason, '' !== $note ? ' Note: ' . $note : '' )
		);
	}
}
