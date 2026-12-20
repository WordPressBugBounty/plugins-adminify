<?php
/**
 * The plugin's own rows on the Plugins screen.
 *
 * @package PXLBSAdminify\Libs
 */

namespace PXLBSAdminify\Libs;

use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Settings;
use PXLBSAdminify\Inc\Helpers\NavigationHelper;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Action links (Settings, Account, Upgrade Now) and row meta (Docs,
 * Changelogs, Video Tutorials) for Adminify's entry on the Plugins screen.
 *
 * Both are on the same screen and both are white-labelled by the same agency
 * settings, so they are registered and filtered together here rather than
 * from the plugin bootstrap.
 */
class PluginLinks
{
	public function __construct()
	{
		add_filter('plugin_action_links_' . PXLBSADMINIFY_BASE, [$this, 'plugin_action_links']);
		add_filter('network_admin_plugin_action_links_' . PXLBSADMINIFY_BASE, [$this, 'plugin_action_links']);
		// Decided when the Plugins screen asks, not on every request: the
		// white-label check reads the panel's settings.
		add_filter('plugin_row_meta', array($this, 'pxlbsadminify_plugin_row_meta'), 10, 2);
		add_filter('network_admin_plugin_row_meta', array($this, 'pxlbsadminify_plugin_row_meta'), 10, 2);
	}

	/**
	 * Plugin action links
	 *
	 * @param   array $links
	 *
	 * @return array
	 */
	public function plugin_action_links($links)
	{

		$links['settings'] = apply_filters(
			'adminify_settings_link',
			sprintf('<a class="adminify-plugin-settings" href="%1$s">%2$s</a>', NavigationHelper::settings_url(), __('Settings', 'adminify'))
		);

		// Pro swaps this for "Account" on a licensed site (Adminify_Pro::account_link()).
		$links['pricing'] = apply_filters(
			'pxlbsadminify_upgrade_now_link',
			sprintf('<a href="%1$s" class="adminify-upgrade-pro" target="_blank" style="color: orangered;font-weight: bold;">%2$s</a>', NavigationHelper::PRICING_URL, __('Get PRO', 'adminify'))
		);

		// White label removes these on agency sites — see Pro\WhiteLabel.

		return apply_filters('adminify_plugin_row_links', $links);
	}

	public function pxlbsadminify_plugin_row_meta($plugin_meta, $plugin_file)
	{
		// White label "Hide plugin meta links" drops Docs, Changelogs and
		// Tutorials too. Settings answers false unless the site is on agency.
		if (PXLBSADMINIFY_BASE === $plugin_file && ! Settings::adminify('hide_meta_links')) {
			$row_meta = array(
				'docs'       => sprintf(
					'<a href="%1$s" target="_blank">%2$s</a>',
					esc_url_raw(NavigationHelper::DOCS_URL),
					__('Docs', 'adminify')
				),
				'changelogs' => sprintf(
					'<a href="%1$s" target="_blank">%2$s</a>',
					esc_url_raw(NavigationHelper::CHANGELOG_URL),
					__('Changelogs', 'adminify')
				),
				'tutorials'  => '<a href="' . esc_url_raw(NavigationHelper::TUTORIALS_URL) . '" aria-label="' . esc_attr(__('View Adminify Video Tutorials', 'adminify')) . '" target="_blank">' . __('Video Tutorials', 'adminify') . '</a>',
			);

			$plugin_meta = array_merge($plugin_meta, $row_meta);
		}

		return $plugin_meta;
	}
}
