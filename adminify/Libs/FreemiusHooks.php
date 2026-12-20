<?php
/**
 * Everything the plugin asks of the Freemius SDK.
 *
 * @package PXLBSAdminify\Libs
 */

namespace PXLBSAdminify\Libs;

use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\HistoryStore;
use PXLBSAdminify\Inc\Helpers\NavigationHelper;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * The SDK's own filters, registered in one pass.
 *
 * These are not WordPress hooks: `jltwp_adminify()->add_filter()` registers
 * against the Freemius instance, so they never appear in a `has_filter()`
 * search and are easy to lose track of when they sit in three different
 * bootstraps. Collecting them here means the answer to "what do we change
 * about Freemius?" is one file.
 *
 * One filter deliberately stays behind: `deactivate_on_activation` in
 * adminify.php runs beside `jltwp_adminify()` itself, before the Composer
 * autoloader is required, so this class does not exist yet at that point.
 */
class FreemiusHooks
{
	/**
	 * Register every SDK filter.
	 *
	 * Called once the SDK is initialised. The callbacks only fire when the SDK
	 * renders something, so registering early costs nothing.
	 */
	public static function register(): void
	{
		if (!function_exists('jltwp_adminify')) {
			return;
		}

		$freemius = jltwp_adminify();

		// The plugin icon shown on the SDK's own screens.
		$freemius->add_filter('plugin_icon', [self::class, 'plugin_icon']);

		// "Upgrade" anywhere in the SDK goes to our pricing page, not theirs.
		$freemius->add_filter('pricing_url', [self::class, 'pricing_url']);

		// Deactivating is not a survey: skip the feedback form and the
		// subscription-cancellation window that follows it.
		$freemius->add_filter('show_deactivation_feedback_form', '__return_false');
		$freemius->add_filter('show_deactivation_subscription_cancellation', '__return_false');

		// The AI Assistant's chat history is files, which no option cleanup reaches.
		$freemius->add_action('after_uninstall', [HistoryStore::class, 'uninstall']);
	}

	/**
	 * Adminify's mark, used wherever the SDK draws the plugin icon.
	 *
	 * @param string $logo Path the SDK resolved on its own.
	 * @return string
	 */
	public static function plugin_icon($logo)
	{
		return PXLBSADMINIFY_PATH . '/assets/images/mini-logo.svg';
	}

	/**
	 * Where the SDK's upgrade prompts send the user.
	 *
	 * @param string $pricing_url The SDK's own checkout address.
	 * @return string
	 */
	public static function pricing_url($pricing_url)
	{
		return NavigationHelper::PRICING_URL;
	}
}
