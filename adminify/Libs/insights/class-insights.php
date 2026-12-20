<?php
/**
 * Pixar Labs Insights: opt-in weekly usage and feedback, filed on the CRM contact through
 * pixarlabs.com/api/plugin/survey. Drop this folder into any plugin; setup is in README.md.
 *
 * @package PixarLabs_Insights
 * @version 1.0.0
 */

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

// shortcut: the first plugin to load its copy wins; add a version registry if copies ever diverge.
if ( ! class_exists( 'PixarLabs_Insights' ) ) {

	/**
	 * One per plugin: new PixarLabs_Insights( array( 'slug' => …, 'version' => …, 'consent' => … ) ).
	 */
	class PixarLabs_Insights {

		const VERSION  = '1.0.0';
		const ENDPOINT = 'https://pixarlabs.com/api/plugin/survey';

		/**
		 * The plugin's settings, with defaults filled in.
		 *
		 * @var array<string, mixed>
		 */
		private $config;

		/**
		 * Set up one plugin's insights and hook its weekly report.
		 *
		 * @param array<string, mixed> $config {
		 *     @type string   $slug            Required. installed_product_slug in the CRM.
		 *     @type string   $version         Required. Sent as plugin_version.
		 *     @type callable $consent         Required. fn( 'usage'|'feedback' ): bool — only true sends anything.
		 *     @type callable $usage           Optional. fn(): array — extra contact fields for the weekly report.
		 *     @type callable $is_pro          Optional. fn(): bool — sent as is_premium.
		 *     @type string   $hook            Optional. Cron hook; default "{slug}_usage_ping".
		 *     @type string   $settings_option Optional. Option whose save may change consent: the schedule re-syncs.
		 *     @type int[]    $list_id         Optional. CRM lists.
		 *     @type int[]    $tag_id          Optional. CRM tags.
		 * }
		 */
		public function __construct( array $config ) {
			$this->config = $config + array(
				'usage'           => null,
				'is_pro'          => null,
				'hook'            => $config['slug'] . '_usage_ping',
				'settings_option' => '',
				'list_id'         => array(),
				'tag_id'          => array(),
			);

			add_action( $this->config['hook'], array( $this, 'ping' ) );
			if ( '' !== $this->config['settings_option'] ) {
				add_action( 'add_option_' . $this->config['settings_option'], array( $this, 'sync' ), 20, 0 );
				add_action( 'update_option_' . $this->config['settings_option'], array( $this, 'sync' ), 20, 0 );
			}
		}

		/**
		 * The weekly report's cron hook, for the plugin's deactivation cleanup.
		 *
		 * @return string
		 */
		public function hook(): string {
			return $this->config['hook'];
		}

		/**
		 * Schedule the weekly report while usage is allowed; clear it when not.
		 *
		 * @return void
		 */
		public function sync(): void {
			$hook = $this->config['hook'];

			if ( ! $this->allowed( 'usage' ) ) {
				wp_clear_scheduled_hook( $hook );
			} elseif ( ! wp_next_scheduled( $hook ) ) {
				wp_schedule_event( time() + HOUR_IN_SECONDS, 'weekly', $hook );
			}
		}

		/**
		 * The weekly report: the plugin's fields on the site admin's contact. No note.
		 *
		 * @return void
		 */
		public function ping(): void {
			if ( ! $this->allowed( 'usage' ) ) {
				return;
			}

			$email  = (string) get_option( 'admin_email' );
			$admin  = get_user_by( 'email', $email );
			$fields = is_callable( $this->config['usage'] ) ? (array) call_user_func( $this->config['usage'] ) : array();

			$this->send(
				array(
					'email'         => $email,
					'first_name'    => $admin ? $admin->first_name : '',
					'last_name'     => $admin ? $admin->last_name : '',
					'custom_values' => $fields + array(
						'plugin_version' => (string) $this->config['version'],
						'is_premium'     => is_callable( $this->config['is_pro'] ) && call_user_func( $this->config['is_pro'] ) ? '1' : '0',
					),
				)
			);
		}

		/**
		 * File a note on the current user's contact, when feedback is allowed.
		 *
		 * @param string $text What the team reads in the CRM.
		 * @return bool False when feedback is not allowed.
		 */
		public function feedback( string $text ): bool {
			if ( ! $this->allowed( 'feedback' ) ) {
				return false;
			}

			$user = wp_get_current_user();
			$this->send(
				array(
					'email'               => $user->user_email,
					'first_name'          => $user->first_name,
					'last_name'           => $user->last_name,
					'deactivation_reason' => $text,
				)
			);

			return true;
		}

		/**
		 * Whether the plugin's consent allows this kind of sending.
		 *
		 * @param string $kind usage or feedback.
		 * @return bool
		 */
		private function allowed( string $kind ): bool {
			return (bool) call_user_func( $this->config['consent'], $kind );
		}

		/**
		 * POST to the survey proxy, which forwards to the CRM.
		 *
		 * @param array<string, mixed> $body Contact and what to file on it.
		 * @return void
		 */
		private function send( array $body ): void {
			$body += array(
				'site_url'               => get_site_url(),
				'is_active_product'      => 1,
				'installed_product_slug' => $this->config['slug'],
				'list_id'                => $this->config['list_id'],
				'tag_id'                 => $this->config['tag_id'],
			);
			$args  = array(
				'body'    => wp_json_encode( $body ),
				'headers' => array( 'Content-Type' => 'application/json' ),
				'timeout' => 15,
			);
			$url   = (string) apply_filters( 'pixarlabs_insights_endpoint', self::ENDPOINT, $this->config['slug'] );

			// A local site's certificate is often self-signed.
			if ( 'local' === wp_get_environment_type() ) {
				wp_remote_post( $url, $args + array( 'sslverify' => false ) );
			} else {
				wp_safe_remote_post( $url, $args );
			}
		}
	}
}
