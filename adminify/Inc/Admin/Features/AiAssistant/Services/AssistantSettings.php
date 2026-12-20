<?php
/**
 * AI Assistant settings storage.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\ApiKeys\AiModels;
use PXLBSAdminify\Inc\Admin\ApiKeys\ApiKeys;
use PXLBSAdminify\Inc\Admin\ApiKeys\Subscription;

/**
 * The assistant's configuration: which ApiKeys provider it uses, and the model.
 */
class AssistantSettings
{
	const OPTION = 'jltwp_adminify_ai_assistant';

	private static $instance = null;

	/** @var array<string, mixed> */
	private $options;

	public static function instance(): self
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct()
	{
		// Moves the keys and the CLI setup out of this option before anything saves it without them.
		ApiKeys::configured();
		Subscription::has_token();

		$stored = (array) get_option(self::OPTION, []);

		// v1 stored a single model for the active provider — fold it into the
		// per-provider map so nothing is lost on upgrade.
		if (!empty($stored['api_key']) && !empty($stored['model']) && is_string($stored['model'])) {
			$provider         = !empty($stored['provider']) ? (string) $stored['provider'] : 'anthropic';
			$stored['models'] = [$provider => $stored['model']];
		}
		unset($stored['api_key'], $stored['model'], $stored['api_keys']);

		$this->options = array_intersect_key(
			wp_parse_args($stored, self::defaults()),
			self::defaults()
		);

		// So the next save keeps the module toggle's state rather than the default.
		if (!isset($stored['enabled'])) {
			$this->options['enabled'] = self::is_enabled();
		}
	}

	/**
	 * Providers the assistant can use: label, key page and models; `model` is the recommended first one.
	 *
	 * @return array<string, array{label: string, model: string, models: array<int, string>, keys_url: string}>
	 */
	public static function providers(): array
	{
		$models = array_map('array_keys', AiModels::models()['text']);

		$providers = [];
		foreach (ApiKeys::providers() as $id => $meta) {
			if (isset($models[$id])) {
				$providers[$id] = [
					'label'    => $meta['label'],
					'model'    => $models[$id][0],
					'models'   => $models[$id],
					'keys_url' => $meta['keys_url'],
				];
			}
		}
		return $providers;
	}

	/**
	 * @return array<string, mixed>
	 */
	public static function defaults(): array
	{
		return [
			'enabled'             => false,
			'transport'           => 'claude_cli', // 'claude_cli' (subscription) or 'api' (provider key).
			'provider'            => 'anthropic',
			'models'              => [], // provider => model override.
			'cli_model'           => '', // '' = CLI default; else alias/full id.
			'cli_use_tools'       => true,  // expose the site's read tools to the CLI transport.
			'cli_allow_writes'    => false, // also expose write tools (headless: no approval card).
			'share_site_context'  => true,
			'share_page_data'     => false,
			'custom_instructions' => '',
		];
	}

	/**
	 * Whether the assistant is on. Read on every request, so straight from the
	 * option; until saved once, the AI Assistant module toggle it replaced decides.
	 */
	public static function is_enabled(): bool
	{
		$stored = (array) get_option(self::OPTION, []);
		if (isset($stored['enabled'])) {
			return (bool) $stored['enabled'];
		}

		$modules = (array) get_option('pxlbsadminify_modules', []);
		return !empty($modules['productivity']['ai-assistant']);
	}

	/** Model aliases + the default the CLI transport offers in its dropdown. */
	public static function cli_models(): array
	{
		return array_keys(AiModels::models()['text'][AiModels::SUBSCRIPTION]);
	}

	/** Default model for a provider. */
	public static function default_model(string $provider): string
	{
		$providers = self::providers();
		return isset($providers[$provider]) ? $providers[$provider]['model'] : 'claude-sonnet-4-5';
	}

	/**
	 * @param string $key Setting key.
	 * @return mixed
	 */
	public function get(string $key)
	{
		return isset($this->options[$key]) ? $this->options[$key] : null;
	}

	/** The active provider id, always one that exists in providers(). */
	public function provider(): string
	{
		$provider = (string) $this->get('provider');
		return isset(self::providers()[$provider]) ? $provider : 'anthropic';
	}

	/** The model to call for a provider: the override, or the default. */
	public function model(string $provider = ''): string
	{
		$provider = '' !== $provider ? $provider : $this->provider();
		$models   = (array) $this->get('models');
		$model    = isset($models[$provider]) ? (string) $models[$provider] : '';
		return '' !== $model ? $model : self::default_model($provider);
	}

	/** Active transport: 'claude_cli' (subscription) or 'api' (provider key). */
	public function transport(): string
	{
		return 'claude_cli' === (string) $this->get('transport') ? 'claude_cli' : 'api';
	}

	/** CLI model alias/id, '' for the CLI default. */
	public function cli_model(): string
	{
		$model = (string) $this->get('cli_model');
		return ('' === $model || 'default' === $model) ? '' : $model;
	}

	/** Whether a claude binary is present on this server (Settings › API Keys). */
	public function cli_available(): bool
	{
		return '' !== Subscription::binary();
	}

	/** Whether the AI Assistant can actually talk to a model right now. */
	public function is_configured(): bool
	{
		if ('claude_cli' === $this->transport()) {
			return $this->cli_available();
		}
		return '' !== $this->api_key($this->provider());
	}

	/** Providers with a key on Settings › API Keys, as id => true. */
	public function configured_providers(): array
	{
		return array_fill_keys(array_keys(array_intersect_key(ApiKeys::configured('text'), self::providers())), true);
	}

	/** The decrypted API key for a provider, for server-side use only. */
	public function api_key(string $provider): string
	{
		return ApiKeys::get($provider);
	}

	/**
	 * Persist a partial update.
	 *
	 * Keys are saved through ApiKeys, not here.
	 *
	 * @param array<string, mixed> $data Sanitized fields to merge.
	 * @return true
	 */
	public function update(array $data)
	{
		if (isset($data['models']) && is_array($data['models'])) {
			$models = (array) $this->get('models');
			foreach ($data['models'] as $provider => $model) {
				if (isset(self::providers()[$provider]) && is_string($model)) {
					$models[$provider] = sanitize_text_field($model);
				}
			}
			$data['models'] = $models;
		}

		$this->options = array_merge($this->options, array_intersect_key($data, self::defaults()));
		update_option(self::OPTION, $this->options, false);

		return true;
	}
}
