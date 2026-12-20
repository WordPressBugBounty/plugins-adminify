<?php
/**
 * Builds the site context the assistant is allowed to see.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Builds the system-prompt context per request; nothing is stored.
 * Page data is included only when "share page data" is on.
 */
class ContextCollector
{
	/**
	 * The system prompt for one chat turn.
	 *
	 * @param array<string, mixed> $screen  Screen info sent by the widget (id, base, title, url).
	 * @param string               $page_data Optional serialized data from the current admin page.
	 */
	public static function system_prompt(array $screen, string $page_data = ''): string
	{
		$settings = AssistantSettings::instance();

		$lines   = [];
		$lines[] = 'You are the WP Adminify AI Assistant, embedded in the WordPress admin dashboard.';
		$lines[] = 'You help site administrators with WordPress: configuration, troubleshooting, plugins, themes, content, WooCommerce and performance.';
		$lines[] = 'Answer concisely in Markdown. Give concrete, step-by-step instructions referencing actual wp-admin screens. When a task cannot be done from wp-admin, say so and explain the safe alternative.';
		$lines[] = 'You have tools that inspect this site (site overview, plugins, Adminify modules, posts, search), use them instead of guessing, and cite what you found. Call the tool and answer in the same reply; never end a reply by saying you will check something. Some tools change the site (activating/deactivating plugins, creating drafts); those automatically pause for the user\'s approval, so propose them when useful and never claim a change happened unless the tool result confirms it. Work like a careful WordPress developer: diagnose with read tools first, keep changes minimal and reversible, and report exactly what you did.';
		$lines[] = 'Never invent facts about this site beyond the context below. If you need information you do not have, ask the user or tell them where to find it.';

		if ($settings->get('custom_instructions')) {
			$lines[] = "Site owner's instructions: " . $settings->get('custom_instructions');
		}

		$lines[] = '';
		$lines[] = '## Site context';
		$lines[] = '- Site: ' . get_bloginfo('name') . ' (' . home_url() . ')';
		$lines[] = '- WordPress ' . get_bloginfo('version') . ', PHP ' . PHP_VERSION;
		$lines[] = '- Locale: ' . get_locale() . ', timezone: ' . wp_timezone_string();
		$lines[] = '- Multisite: ' . (is_multisite() ? 'yes' : 'no');

		if (!empty($settings->get('share_site_context'))) {
			$theme   = wp_get_theme();
			$lines[] = '- Active theme: ' . $theme->get('Name') . ' ' . $theme->get('Version');
			$lines[] = '- Active plugins: ' . self::plugin_list();
		}

		if (!empty($screen['title']) || !empty($screen['id'])) {
			$lines[] = '';
			$lines[] = '## Where the user is right now';
			if (!empty($screen['title'])) {
				$lines[] = '- Admin screen: ' . sanitize_text_field((string) $screen['title']);
			}
			if (!empty($screen['id'])) {
				$lines[] = '- Screen id: ' . sanitize_text_field((string) $screen['id']);
			}
			if (!empty($screen['url'])) {
				$lines[] = '- URL: ' . esc_url_raw((string) $screen['url']);
			}
		}

		if ('' !== $page_data && !empty($settings->get('share_page_data'))) {
			$lines[] = '';
			$lines[] = '## Data visible on the current page (shared by the user)';
			$lines[] = substr($page_data, 0, 20000);
		}

		return implode("\n", $lines);
	}

	/** Active plugins as "Name x.y.z", comma-separated. */
	private static function plugin_list(): string
	{
		if (!function_exists('get_plugin_data')) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		$out = [];
		foreach ((array) get_option('active_plugins', []) as $plugin) {
			$file = WP_PLUGIN_DIR . '/' . $plugin;
			if (!is_readable($file)) {
				continue;
			}
			$data  = get_plugin_data($file, false, false);
			$out[] = ($data['Name'] ?: basename((string) $plugin, '.php')) . ' ' . $data['Version'];
		}

		return $out ? implode(', ', $out) : 'none';
	}
}
