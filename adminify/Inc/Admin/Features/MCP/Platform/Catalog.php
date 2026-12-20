<?php
/**
 * Presets for the outbound AI services this site can call, separate from the inbound MCP server.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\MCP\Platform
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\MCP\Platform;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

/**
 * Provider catalog.
 */
class Catalog
{
	/**
	 * Provider presets: id => { label, auth, fields[] }.
	 *
	 * @return array<int,array<string,mixed>>
	 */
	public static function all(): array
	{
		$key = ['id' => 'api_key', 'label' => 'API Key', 'type' => 'password', 'required' => true];

		return [
			[
				'id'     => 'claude',
				'label'  => 'Claude (Anthropic)',
				'docs'   => 'https://console.anthropic.com/settings/keys',
				'fields' => [
					array_merge($key, ['placeholder' => 'sk-ant-…']),
					['id' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => false, 'placeholder' => 'claude-sonnet-4-6'],
				],
			],
			[
				'id'     => 'openai',
				'label'  => 'OpenAI (ChatGPT)',
				'docs'   => 'https://platform.openai.com/api-keys',
				'fields' => [
					array_merge($key, ['placeholder' => 'sk-…']),
					['id' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => false, 'placeholder' => 'gpt-4o'],
				],
			],
			[
				'id'     => 'google',
				'label'  => 'Google Gemini',
				'docs'   => 'https://aistudio.google.com/apikey',
				'fields' => [array_merge($key, ['placeholder' => 'AIza…'])],
			],
			[
				'id'     => 'groq',
				'label'  => 'Groq',
				'docs'   => 'https://console.groq.com/keys',
				'fields' => [array_merge($key, ['placeholder' => 'gsk_…'])],
			],
			[
				'id'     => 'ollama',
				'label'  => 'Ollama (local)',
				'docs'   => 'https://ollama.com',
				'fields' => [
					['id' => 'url', 'label' => 'Base URL', 'type' => 'url', 'required' => true, 'placeholder' => 'http://localhost:11434'],
					['id' => 'model', 'label' => 'Model', 'type' => 'text', 'required' => false, 'placeholder' => 'llama3'],
				],
			],
			[
				'id'     => 'custom',
				'label'  => 'Custom (OpenAI-compatible)',
				'docs'   => '',
				'fields' => [
					['id' => 'name', 'label' => 'Name', 'type' => 'text', 'required' => true],
					['id' => 'url', 'label' => 'Base URL', 'type' => 'url', 'required' => true, 'placeholder' => 'https://…'],
					array_merge($key, ['required' => false]),
				],
			],
		];
	}

	/**
	 * @return array<string,mixed>|null
	 */
	public static function get(string $id)
	{
		foreach (self::all() as $provider) {
			if ($provider['id'] === $id) {
				return $provider;
			}
		}
		return null;
	}

	/**
	 * Sanitize a posted provider-config list against the catalog. Unknown
	 * providers and fields are dropped; passwords are kept as-is.
	 *
	 * @param mixed $posted
	 * @return array<int,array<string,mixed>>
	 */
	public static function sanitize($posted): array
	{
		if (!is_array($posted)) {
			return [];
		}
		$out = [];
		foreach ($posted as $row) {
			if (!is_array($row) || empty($row['platform'])) {
				continue;
			}
			$provider = self::get(sanitize_text_field((string) $row['platform']));
			if (!$provider) {
				continue;
			}
			$clean = [
				'platform' => $provider['id'],
				'enabled'  => !empty($row['enabled']),
			];
			foreach ($provider['fields'] as $field) {
				$fid = $field['id'];
				if (!isset($row[$fid])) {
					continue;
				}
				$clean[$fid] = 'url' === $field['type']
					? esc_url_raw((string) $row[$fid])
					: sanitize_text_field((string) $row[$fid]);
			}
			$out[] = $clean;
		}
		return $out;
	}
}
