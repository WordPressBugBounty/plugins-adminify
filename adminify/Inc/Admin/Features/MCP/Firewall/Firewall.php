<?php
/**
 * AI Firewall: blocks (403), logs or allows known AI bots on front-end requests.
 * Admin, cron and the MCP endpoints are never gated.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Firewall
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Firewall;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Firewall enforcement engine.
 */
class Firewall
{
	/**
	 * Hook enforcement on parse_request.
	 * MCP boots during init, so an init callback would miss this request; parse_request is front-end only.
	 */
	public function register(): void
	{
		add_action('parse_request', [$this, 'enforce'], 0);
	}

	public function enforce(): void
	{
		if (!FirewallStore::is_enabled()) {
			return;
		}
		// Never gate the admin, cron, or our own MCP control/protocol traffic.
		if (is_admin() || wp_doing_cron() || $this->is_own_request()) {
			return;
		}

		$ua = isset($_SERVER['HTTP_USER_AGENT'])
			? sanitize_text_field(wp_unslash($_SERVER['HTTP_USER_AGENT']))
			: '';
		if ('' === $ua) {
			return;
		}

		$bot = BotCatalog::match($ua);
		if (!$bot) {
			return;
		}

		$policy = FirewallStore::policy_for($bot);
		$path   = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';

		FirewallStore::record_hit([
			'bot'    => (string) ($bot['name'] ?? $bot['id'] ?? 'unknown'),
			'owner'  => (string) ($bot['owner'] ?? ''),
			'action' => $policy,
			'ua'     => mb_substr($ua, 0, 180),
			'path'   => mb_substr($path, 0, 180),
		]);

		if ('block' === $policy) {
			$this->block($bot);
		}
	}

	/** True when the request targets our own admin-ajax / MCP REST surface. */
	private function is_own_request(): bool
	{
		$uri = isset($_SERVER['REQUEST_URI']) ? sanitize_text_field(wp_unslash($_SERVER['REQUEST_URI'])) : '';
		return false !== strpos($uri, '/adminify-mcp/')
			|| (defined('DOING_AJAX') && DOING_AJAX);
	}

	/**
	 * Send a 403 and stop. A short plain-text body keeps the reason legible in
	 * bot operators' logs.
	 *
	 * @param array<string,mixed> $bot
	 */
	private function block(array $bot): void
	{
		if (!headers_sent()) {
			status_header(403);
			nocache_headers();
			header('Content-Type: text/plain; charset=utf-8');
			header('X-Adminify-Firewall: blocked');
		}
		echo 'Access denied: ' . esc_html((string) ($bot['name'] ?? 'AI bot')) . ' is blocked on this site.';
		exit;
	}
}
