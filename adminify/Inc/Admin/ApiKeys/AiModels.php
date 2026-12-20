<?php
/**
 * What can answer, and with which models: one list for everything that
 * needs a model.
 *
 * @package PXLBSAdminify\Inc\Admin\ApiKeys
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\ApiKeys;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use WP_Error;

/**
 * The shared provider and model list for AI jobs: text, vision (alt text) and image.
 * Built-in models come first, then models added by name on Settings › API Keys.
 */
final class AiModels {

	/** The Claude subscription, through the Claude Code CLI. */
	const SUBSCRIPTION = 'claude_cli';

	/** Models added by name: provider => list of { id, label, jobs }. */
	const CUSTOM = 'pxlbsadminify_ai_models';

	/** Jobs. */
	const JOBS = array( 'text', 'vision', 'image' );

	/**
	 * Models by job and provider, the recommended one first, then any added
	 * by name.
	 *
	 * @return array<string, array<string, array<string, string>>> Job => provider => model id => label.
	 */
	public static function models(): array {
		$models = self::built_in();
		foreach ( self::custom() as $provider => $list ) {
			foreach ( $list as $model ) {
				foreach ( $model['jobs'] as $job ) {
					if ( ! isset( $models[ $job ][ $provider ][ $model['id'] ] ) ) {
						$models[ $job ][ $provider ][ $model['id'] ] = '' !== $model['label'] ? $model['label'] : $model['id'];
					}
				}
			}
		}

		return $models;
	}

	/**
	 * The jobs a provider's models can be added for.
	 *
	 * @param string $provider Provider id.
	 * @return string[]
	 */
	public static function jobs_for( string $provider ): array {
		if ( self::SUBSCRIPTION === $provider ) {
			return array( 'text', 'vision' );
		}
		$meta = ApiKeys::providers()[ $provider ] ?? null;
		if ( ! $meta ) {
			return array();
		}

		return array_values(
			array_merge(
				in_array( 'text', $meta['uses'], true ) ? array( 'text', 'vision' ) : array(),
				in_array( 'image', $meta['uses'], true ) ? array( 'image' ) : array()
			)
		);
	}

	/**
	 * The models added by name.
	 *
	 * @return array<string, array<int, array{id: string, label: string, jobs: string[]}>>
	 */
	public static function custom(): array {
		$stored = get_option( self::CUSTOM, array() );

		return is_array( $stored ) ? $stored : array();
	}

	/**
	 * Add a model by name, or change the one with that name.
	 *
	 * @param string   $provider Provider id.
	 * @param string   $id       The model's name, as the provider's API knows it.
	 * @param string   $label    How it is shown; '' for its name.
	 * @param string[] $jobs     What it can do.
	 * @return true|WP_Error
	 */
	public static function add_custom( string $provider, string $id, string $label, array $jobs ) {
		$id   = trim( preg_replace( '/[^A-Za-z0-9._:\/@+-]/', '', $id ) );
		$jobs = array_values( array_intersect( self::jobs_for( $provider ), $jobs ) );
		if ( ! self::jobs_for( $provider ) ) {
			return new WP_Error( 'pxlbsadminify_ai_models_provider', __( 'Unknown provider.', 'adminify' ), array( 'status' => 400 ) );
		}
		if ( '' === $id ) {
			return new WP_Error( 'pxlbsadminify_ai_models_id', __( 'Give the model\'s name, as the provider writes it.', 'adminify' ), array( 'status' => 400 ) );
		}
		if ( ! $jobs ) {
			return new WP_Error( 'pxlbsadminify_ai_models_jobs', __( 'Pick what the model can do.', 'adminify' ), array( 'status' => 400 ) );
		}

		$all              = self::custom();
		$list             = array_values( array_filter( (array) ( $all[ $provider ] ?? array() ), static fn ( $model ) => $model['id'] !== $id ) );
		$list[]           = array(
			'id'    => substr( $id, 0, 120 ),
			'label' => sanitize_text_field( $label ),
			'jobs'  => $jobs,
		);
		$all[ $provider ] = $list;
		update_option( self::CUSTOM, $all, false );

		return true;
	}

	/**
	 * Remove a model added by name.
	 *
	 * @param string $provider Provider id.
	 * @param string $id       The model's name.
	 * @return void
	 */
	public static function remove_custom( string $provider, string $id ): void {
		$all = self::custom();
		if ( isset( $all[ $provider ] ) ) {
			$all[ $provider ] = array_values( array_filter( $all[ $provider ], static fn ( $model ) => $model['id'] !== $id ) );
			if ( ! $all[ $provider ] ) {
				unset( $all[ $provider ] );
			}
			update_option( self::CUSTOM, $all, false );
		}
	}

	/**
	 * A provider's models for the API Keys screen: the built-in ones and those
	 * added by name, each with the jobs it is listed for.
	 *
	 * @param string $provider Provider id.
	 * @return array{jobs: string[], built_in: array<int, array{id: string, label: string, jobs: string[]}>, custom: array<int, array{id: string, label: string, jobs: string[]}>}
	 */
	public static function for_provider( string $provider ): array {
		$built_in = array();
		foreach ( self::built_in() as $job => $providers ) {
			foreach ( (array) ( $providers[ $provider ] ?? array() ) as $id => $label ) {
				if ( ! isset( $built_in[ $id ] ) ) {
					$built_in[ $id ] = array(
						'id'    => (string) $id,
						'label' => $label,
						'jobs'  => array(),
					);
				}
				$built_in[ $id ]['jobs'][] = $job;
			}
		}

		return array(
			'jobs'     => self::jobs_for( $provider ),
			'built_in' => array_values( $built_in ),
			'custom'   => array_values( (array) ( self::custom()[ $provider ] ?? array() ) ),
		);
	}

	/**
	 * The models that come with the plugin, by job and provider, the
	 * recommended one first.
	 *
	 * @return array<string, array<string, array<string, string>>> Job => provider => model id => label.
	 */
	private static function built_in(): array {
		$claude = array(
			'claude-haiku-4-5'  => 'Claude Haiku 4.5, fastest',
			'claude-sonnet-4-5' => 'Claude Sonnet 4.5, balanced',
			'claude-opus-4-1'   => 'Claude Opus 4.1, most capable',
		);
		$subscription = array(
			'default' => 'Default (recommended)',
			'haiku'   => 'Claude Haiku, fastest',
			'sonnet'  => 'Claude Sonnet, balanced',
			'opus'    => 'Claude Opus, most capable',
		);
		$openai = array(
			'gpt-4o'       => 'GPT-4o',
			'gpt-4o-mini'  => 'GPT-4o mini, cheaper',
			'gpt-4.1'      => 'GPT-4.1',
			'gpt-4.1-mini' => 'GPT-4.1 mini, cheaper',
		);
		$google = array(
			'gemini-2.5-flash'      => 'Gemini 2.5 Flash',
			'gemini-2.5-pro'        => 'Gemini 2.5 Pro, most capable',
			'gemini-2.5-flash-lite' => 'Gemini 2.5 Flash-Lite, cheapest',
		);
		$xai = array(
			'grok-4'      => 'Grok 4',
			'grok-3'      => 'Grok 3',
			'grok-3-mini' => 'Grok 3 mini, cheaper',
		);
		// OpenRouter: many providers' models, named provider/model.
		$router = array(
			'openrouter/auto'                   => 'Auto, picks a model for each prompt',
			'anthropic/claude-sonnet-4.5'       => 'Claude Sonnet 4.5',
			'anthropic/claude-haiku-4.5'        => 'Claude Haiku 4.5, fastest',
			'openai/gpt-4o'                     => 'GPT-4o',
			'openai/gpt-4o-mini'                => 'GPT-4o mini, cheaper',
			'google/gemini-2.5-flash'           => 'Gemini 2.5 Flash',
			'google/gemini-2.5-pro'             => 'Gemini 2.5 Pro',
			'x-ai/grok-4'                       => 'Grok 4',
			'deepseek/deepseek-chat'            => 'DeepSeek Chat',
			'meta-llama/llama-3.3-70b-instruct' => 'Llama 3.3 70B',
		);

		return array(
			'text'   => array(
				self::SUBSCRIPTION => $subscription,
				'anthropic'        => array( 'claude-sonnet-4-5' => $claude['claude-sonnet-4-5'] ) + $claude,
				'openai'           => $openai + array( 'o4-mini' => 'o4-mini, reasoning' ),
				'google'           => $google,
				'deepseek'         => array(
					'deepseek-chat'     => 'DeepSeek Chat',
					'deepseek-reasoner' => 'DeepSeek Reasoner',
				),
				'xai'              => $xai,
				'openrouter'       => $router,
			),
			// Alt text is short work: the quick models first.
			'vision' => array(
				self::SUBSCRIPTION => array( 'haiku' => $subscription['haiku'] ) + $subscription,
				'anthropic'        => $claude,
				'openai'           => array( 'gpt-4o-mini' => $openai['gpt-4o-mini'] ) + $openai,
				'google'           => array( 'gemini-2.5-flash' => $google['gemini-2.5-flash'] ) + $google,
				'xai'              => array( 'grok-4' => $xai['grok-4'] ),
				'openrouter'       => array(
					'anthropic/claude-haiku-4.5'  => $router['anthropic/claude-haiku-4.5'],
					'openai/gpt-4o-mini'          => $router['openai/gpt-4o-mini'],
					'google/gemini-2.5-flash'     => $router['google/gemini-2.5-flash'],
					'anthropic/claude-sonnet-4.5' => $router['anthropic/claude-sonnet-4.5'],
				),
			),
			'image'  => array(
				'openai'     => array(
					'gpt-image-1'      => 'GPT Image 1',
					'gpt-image-1-mini' => 'GPT Image 1 mini, cheaper',
				),
				'google'     => array( 'gemini-2.5-flash-image' => 'Gemini 2.5 Flash Image' ),
				'xai'        => array( 'grok-2-image' => 'Grok 2 Image' ),
				'openrouter' => array( 'google/gemini-2.5-flash-image' => 'Gemini 2.5 Flash Image' ),
			),
		);
	}

	/**
	 * Every provider for a job, whether it can answer now, and its models.
	 *
	 * @param string $job text, vision or image.
	 * @return array<int, array{id: string, label: string, ready: bool, note: string, models: array<int, array{id: string, label: string}>}>
	 */
	public static function catalog( string $job ): array {
		$keys = ApiKeys::providers();
		$out  = array();
		foreach ( self::models()[ $job ] ?? array() as $id => $models ) {
			if ( self::SUBSCRIPTION === $id ) {
				$ready = self::subscription_ready();
				$label = __( 'Claude subscription', 'adminify' );
				$note  = $ready ? '' : __( 'Claude Code CLI not found', 'adminify' );
			} else {
				$ready = ApiKeys::has( $id );
				$label = $keys[ $id ]['label'] ?? $id;
				$note  = $ready ? '' : __( 'no key', 'adminify' );
			}
			$list = array();
			foreach ( $models as $model => $name ) {
				$list[] = array(
					'id'    => (string) $model,
					'label' => $name,
				);
			}
			$out[] = array(
				'id'     => (string) $id,
				'label'  => $label,
				'ready'  => $ready,
				'note'   => $note,
				'models' => $list,
			);
		}

		return $out;
	}

	/**
	 * The provider and model to use: the chosen ones if they can answer, else the first that can.
	 * A hand-typed model is kept for a provider with a key, since new models outpace the list.
	 *
	 * @param string $job      text, vision or image.
	 * @param string $provider As chosen; '' for any.
	 * @param string $model    As chosen; '' for the recommended one.
	 * @return array{0: string, 1: string}|null Provider and model, or null when nothing can answer.
	 */
	public static function pick( string $job, string $provider, string $model ): ?array {
		$catalog = self::catalog( $job );
		$chosen  = null;
		foreach ( $catalog as $entry ) {
			if ( $entry['id'] === $provider && $entry['ready'] ) {
				$chosen = $entry;
			}
		}
		if ( ! $chosen ) {
			foreach ( $catalog as $entry ) {
				if ( $entry['ready'] ) {
					$chosen = $entry;
					break;
				}
			}
		}
		if ( ! $chosen ) {
			return null;
		}

		$ids = array_column( $chosen['models'], 'id' );
		if ( $chosen['id'] !== $provider || '' === $model || ( self::SUBSCRIPTION === $chosen['id'] && ! in_array( $model, $ids, true ) ) ) {
			$model = $ids[0] ?? '';
		}

		return array( $chosen['id'], $model );
	}

	/**
	 * Whether the Claude Code CLI is on this server.
	 *
	 * @return bool
	 */
	public static function subscription_ready(): bool {
		return '' !== Subscription::binary();
	}
}
