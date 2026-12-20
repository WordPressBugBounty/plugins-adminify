<?php
/**
 * AI Assistant: a chat popup on admin screens, backed by the adminify/v2/ai routes.
 * Provider API keys are stored encrypted and used server-side only.
 *
 * @package PXLBSAdminify\Inc\Admin\Features\AiAssistant
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Features\AiAssistant;

// No, Direct access Sir !!!
if (!defined('ABSPATH')) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Controllers\AssistantController;
use PXLBSAdminify\Inc\Admin\Features\AiAssistant\Services\AssistantSettings;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Helpers\Utils;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;

/**
 * AI Assistant, switched on and off by its `enabled` setting (Settings › AI Assistant).
 */
final class AiAssistant
{
	/** @var AiAssistant|null */
	private static $instance = null;

	public static function instance(): self
	{
		if (null === self::$instance) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	private function __construct()
	{
		// The settings route stays up while it is off, so the panel can turn it on.
		add_action('rest_api_init', [$this, 'register_routes']);

		if (!AssistantSettings::is_enabled()) {
			return;
		}

		// Every wp-admin screen, the Customizer and the Elementor editor; print_entry() prints the script.
		add_action('admin_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('customize_controls_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('elementor/editor/before_enqueue_scripts', [$this, 'enqueue_assets']);
		add_action('admin_bar_menu', [$this, 'register_admin_bar'], 80);

		// Expose the assistant's tools on the inbound MCP connector, before its registry is built.
		Services\InboundToolBridge::register();
	}

	/**
	 * "✳ AI" in the admin bar, which opens the chat popup (also Cmd/Ctrl+Shift+K).
	 *
	 * @param \WP_Admin_Bar $wp_admin_bar Admin bar.
	 */
	public function register_admin_bar($wp_admin_bar): void
	{
		if (!is_admin() || !$this->should_load()) {
			return;
		}

		// 7.2+ draws the icon and hides the empty Dashicon span; before, the span is the icon.
		$wp_admin_bar->add_node([
			'id'    => 'adminify-ai-assistant',
			'icon'  => Utils::admin_icon('ai', __('AI Assistant', 'adminify'), Utils::image_svg('ai-icon.svg')),
			'title' => '<span class="ab-icon dashicons dashicons-superhero-alt" style="top:2px"></span>' . esc_html__('AI', 'adminify'),
			'href'  => '#',
			'meta'  => ['title' => __('AI Assistant, Cmd/Ctrl+Shift+K', 'adminify')],
		]);
	}

	/** The adminify/v2/ai routes. */
	public function register_routes(): void
	{
		(new AssistantController())->register_routes();
	}

	/**
	 * Whether the widget belongs on the current screen: wp-admin, the Customizer and Elementor.
	 * Other page builders are excluded, as the popup breaks inside their iframes.
	 */
	private function should_load(): bool
	{
		// Mirror AuthMiddleware exactly: a user the API would refuse must not
		// see the widget at all.
		if (is_multisite() && !is_super_admin()) {
			return false;
		}
		if (!current_user_can('manage_options')) {
			return false;
		}

		$builder_markers = ['fl_builder', 'bricks', 'ct_builder', 'oxygen', 'breakdance', 'vc_action', 'et_fb', 'et_bfb'];
		foreach ($_GET as $key => $value) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
			$marker = sanitize_key((string) $key) . ' ' . (is_scalar($value) ? sanitize_text_field(wp_unslash((string) $value)) : '');
			foreach ($builder_markers as $builder_marker) {
				if (false !== strpos($marker, $builder_marker)) {
					return false;
				}
			}
		}

		/**
		 * Filters whether the AI Assistant widget loads on the current screen.
		 *
		 * @param bool $should_load
		 */
		return (bool) apply_filters('pxlbsadminify_ai_assistant_should_load', true);
	}

	/** The Vite entry — dev/admin/features/assistant/main.tsx. */
	const ENTRY = 'dev/admin/features/assistant/main.tsx';

	/** @var array{src: string, boot: array<string, mixed>}|null */
	private $entry = null;

	/** Enqueue the widget's stylesheet and queue its module script for the footer. */
	public function enqueue_assets(): void
	{
		if (!$this->should_load()) {
			return;
		}

		$entry = ViteManifest::entry(self::ENTRY);
		if (!$entry) {
			return;
		}

		ViteManifest::enqueue_styles('adminify-ai-assistant', $entry);

		$settings   = AssistantSettings::instance();
		$screen     = function_exists('get_current_screen') ? get_current_screen() : null;
		$configured = $settings->configured_providers();
		$transport  = $settings->transport();

		// Model menu: one "Claude (subscription)" entry on that transport, else each keyed provider.
		$providers = [];
		$model     = $settings->model();
		if ('claude_cli' === $transport) {
			$cli_model   = $settings->cli_model();
			$model       = '' !== $cli_model ? $cli_model : 'default';
			$providers[] = [
				'id'    => 'claude_cli',
				'label' => __('Claude (subscription)', 'adminify'),
				'model' => $model,
			];
		} else {
			foreach (AssistantSettings::providers() as $id => $meta) {
				if (empty($configured[$id])) {
					continue;
				}
				$providers[] = [
					'id'    => $id,
					'label' => $meta['label'],
					'model' => $settings->model($id),
				];
			}
		}

		$boot = Boot::common() + [
			'isConfigured' => $settings->is_configured(),
			'transport'    => $transport,
			'provider'     => $settings->provider(),
			'model'        => $model,
			'providers'    => $providers,
			'settingsUrl'  => admin_url('admin.php?page=wp-adminify-settings#/ai-assistant'),
			'userId'       => get_current_user_id(),
			'screen'       => [
				'id'    => $screen ? $screen->id : '',
				'base'  => $screen ? $screen->base : '',
				'title' => function_exists('get_admin_page_title') ? get_admin_page_title() : '',
			],
		];

		$this->entry = [
			'src'  => ViteManifest::base_url() . $entry['js'],
			'boot' => $boot,
		];
		foreach (['admin_print_footer_scripts', 'customize_controls_print_footer_scripts', 'elementor/editor/footer'] as $footer) {
			add_action($footer, [$this, 'print_entry']);
		}
	}

	/**
	 * Print the boot object and module script once, in whichever footer fires first.
	 * The entry mounts under <body> itself; a node here would sit in #wpfooter, hidden by the editor.
	 */
	public function print_entry(): void
	{
		if (!$this->entry) {
			return;
		}
		Boot::print_entry('AdminifyAssistant', $this->entry['boot'], $this->entry['src']);
		$this->entry = null;
	}
}
