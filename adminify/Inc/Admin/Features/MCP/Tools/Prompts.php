<?php
/**
 * MCP prompts: ready-made tasks a client offers its user, each written for this server's tools.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Tools
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Tools;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Prompt templates; {argument} is filled from the client's arguments.
 */
class Prompts
{
	/** @return array<string,array{description:string,arguments:array<int,array<string,mixed>>,text:string}> */
	private static function all(): array
	{
		return [
			'site_check'      => [
				'description' => 'A quick health check of this WordPress site.',
				'arguments'   => [],
				'text'        => 'Check this WordPress site. Read the adminify://site resource, then use wp_get_site_status, wp_count_posts and wp_get_comments (status "hold"). '
					. 'Report, briefly: versions that look old, comments waiting for moderation, and anything unusual. Change nothing.',
			],
			'content_audit'   => [
				'description' => 'Find content that needs attention: old drafts, posts without excerpts or categories.',
				'arguments'   => [['name' => 'post_type', 'description' => 'Post type to audit. Default "post".', 'required' => false]],
				'text'        => 'Audit the {post_type} content of this site with wp_get_posts (status "any", in pages). '
					. 'List drafts not touched in over 30 days, published items with no excerpt, and items with no category. '
					. 'Give a short table, then suggest fixes. Change nothing until I say so.',
			],
			'security_review' => [
				'description' => 'Review which of Adminify\'s security features are on, and what to switch on.',
				'arguments'   => [],
				'text'        => 'Review this site\'s security with Adminify. Use adminify_list_modules with category "security" and read the settings of those that are on. '
					. 'Say which protections are missing and why each matters, most important first. Change nothing until I say so.',
			],
			'admin_redesign'  => [
				'description' => 'Design a wp-admin look for a role with the Admin UI Builder.',
				'arguments'   => [
					['name' => 'role', 'description' => 'Role the design is for, e.g. editor.', 'required' => true],
					['name' => 'style', 'description' => 'How it should feel, e.g. "dark and calm".', 'required' => false],
				],
				'text'        => 'Design a wp-admin look for the {role} role that feels {style}. Use adminify_list_ui_themes for the layouts, colour presets and themes there are. '
					. 'Propose a layout and colour preset first. Once I agree, create or update a theme for that role as a draft, and tell me how to preview it before it goes Live.',
			],
		];
	}

	/** @return array<int,array<string,mixed>> */
	public static function list(): array
	{
		$out = [];
		foreach (self::all() as $name => $prompt) {
			$out[] = ['name' => $name, 'description' => $prompt['description'], 'arguments' => $prompt['arguments']];
		}
		return $out;
	}

	/**
	 * A prompt filled with the client's arguments, for prompts/get; null for an unknown name.
	 *
	 * @param array<string,mixed> $args
	 * @return array<string,mixed>|null
	 */
	public static function get(string $name, array $args): ?array
	{
		$prompt = self::all()[$name] ?? null;
		if (!$prompt) {
			return null;
		}

		$defaults = ['post_type' => 'post', 'style' => 'clean and simple', 'role' => 'editor'];
		$text     = preg_replace_callback('/\{(\w+)\}/', static function ($m) use ($args, $defaults) {
			$value = isset($args[$m[1]]) && is_scalar($args[$m[1]]) ? sanitize_text_field((string) $args[$m[1]]) : '';
			return '' !== $value ? $value : ($defaults[$m[1]] ?? '');
		}, $prompt['text']);

		return [
			'description' => $prompt['description'],
			'messages'    => [['role' => 'user', 'content' => ['type' => 'text', 'text' => $text]]],
		];
	}
}
