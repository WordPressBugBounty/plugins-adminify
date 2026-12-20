<?php
/**
 * OAuth consent screen (standalone, served at /authorize).
 *
 * @var array $pxlbsadminify_mcp_oauth Consent context from OAuth\Server.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP
 * @since 5.0.0
 */

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

$ctx = $pxlbsadminify_mcp_oauth;
nocache_headers();
?>
<!doctype html>
<html <?php language_attributes(); ?>>
<head>
	<meta charset="<?php bloginfo('charset'); ?>">
	<meta name="viewport" content="width=device-width, initial-scale=1">
	<meta name="robots" content="noindex, nofollow">
	<title><?php esc_html_e('Authorize MCP connection', 'adminify'); ?></title>
	<style>
		:root { color-scheme: light dark; }
		body { margin: 0; min-height: 100vh; display: flex; align-items: center; justify-content: center;
			font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif; background: #f0f0f1; color: #1e1e1e; }
		.card { background: #fff; max-width: 440px; width: calc(100% - 40px); padding: 32px; border-radius: 14px;
			box-shadow: 0 12px 40px rgba(0,0,0,.12); }
		.card h1 { font-size: 20px; margin: 0 0 6px; }
		.muted { color: #646970; font-size: 13px; margin: 0 0 20px; }
		.who { background: #f6f7f7; border-radius: 10px; padding: 14px 16px; margin-bottom: 20px; font-size: 14px; }
		.who strong { display: block; font-size: 15px; }
		.scopes { list-style: none; padding: 0; margin: 0 0 24px; font-size: 13px; }
		.scopes li { padding: 5px 0 5px 24px; position: relative; }
		.scopes li::before { content: "✓"; position: absolute; left: 0; color: #2271b1; font-weight: 700; }
		.actions { display: flex; gap: 10px; }
		button { flex: 1; padding: 11px 16px; border-radius: 8px; border: 1px solid #c3c4c7; font-size: 14px; cursor: pointer; }
		.allow { background: #2271b1; border-color: #2271b1; color: #fff; font-weight: 600; }
		.deny { background: #fff; }
		@media (prefers-color-scheme: dark) {
			body { background: #1d2327; color: #f0f0f1; }
			.card { background: #2c3338; box-shadow: none; }
			.who { background: #1d2327; }
			.deny { background: #2c3338; color: #f0f0f1; border-color: #4f5459; }
		}
	</style>
</head>
<body>
	<div class="card">
		<h1><?php esc_html_e('Authorize connection', 'adminify'); ?></h1>
		<p class="muted"><?php
			/* translators: %s: site name */
			printf(esc_html__('An MCP client is requesting access to %s.', 'adminify'), '<strong>' . esc_html($ctx['site_name']) . '</strong>');
		?></p>

		<div class="who">
			<strong><?php echo esc_html($ctx['client_name']); ?></strong>
			<?php
			/* translators: %s: user display name */
			printf(esc_html__('Signed in as %s', 'adminify'), esc_html($ctx['user_display_name']));
			?>
		</div>

		<ul class="scopes">
			<li><?php esc_html_e('Read posts, pages and media', 'adminify'); ?></li>
			<li><?php esc_html_e('Create and edit content you can already edit', 'adminify'); ?></li>
			<li><?php esc_html_e('Manage taxonomies and menus', 'adminify'); ?></li>
			<li><?php esc_html_e('View site settings and users', 'adminify'); ?></li>
		</ul>

		<form method="post" action="<?php echo esc_url($ctx['form_action']); ?>">
			<input type="hidden" name="_wpnonce" value="<?php echo esc_attr($ctx['nonce']); ?>">
			<input type="hidden" name="client_id" value="<?php echo esc_attr($ctx['client_id']); ?>">
			<input type="hidden" name="redirect_uri" value="<?php echo esc_attr($ctx['redirect_uri']); ?>">
			<input type="hidden" name="code_challenge" value="<?php echo esc_attr($ctx['code_challenge']); ?>">
			<input type="hidden" name="code_challenge_method" value="<?php echo esc_attr($ctx['code_challenge_method']); ?>">
			<input type="hidden" name="state" value="<?php echo esc_attr($ctx['state']); ?>">
			<input type="hidden" name="scope" value="<?php echo esc_attr($ctx['scope']); ?>">
			<div class="actions">
				<button type="submit" name="authorize_action" value="deny" class="deny"><?php esc_html_e('Deny', 'adminify'); ?></button>
				<button type="submit" name="authorize_action" value="allow" class="allow"><?php esc_html_e('Authorize', 'adminify'); ?></button>
			</div>
		</form>
	</div>
</body>
</html>
