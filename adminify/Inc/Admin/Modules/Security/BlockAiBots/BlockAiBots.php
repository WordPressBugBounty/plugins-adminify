<?php
/**
 * Block AI Bots module.
 *
 * Metadata lives in module.json; behaviour lives in the Pro half.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Security\BlockAiBots
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Security\BlockAiBots;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Features\MCP\Firewall\BotCatalog;
use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;

/**
 * Block AI Bots, wholly Pro.
 * `boot()` is empty on purpose; BlockAiBotsPro attaches the behaviour on licensed sites.
 */
class BlockAiBots extends BaseModule {

	/** Kinds chosen out of the box. */
	const TRAINING = array( 'training-crawler', 'dataset-scraper' );

	/** What a kind is called on the screen. */
	const KINDS = array(
		'training-crawler'    => 'trains AI models',
		'dataset-scraper'     => 'collects data sets',
		'ai-search-index'     => 'AI search',
		'retrieval-on-demand' => 'fetches pages for a user',
		'agent-browser'       => 'browsing agent',
		'search-index'        => 'search engine',
	);

	/**
	 * The bots that can be blocked: not ones the catalogue says always to
	 * allow, and only ones with a name to give robots.txt or the user agent.
	 *
	 * @return array<string, array<string, mixed>> id => bot
	 */
	public static function bots(): array {
		$out = array();
		foreach ( BotCatalog::all() as $bot ) {
			if ( empty( $bot['always_allow'] ) && ! empty( $bot['id'] ) && 'search-index' !== ( $bot['category'] ?? '' ) ) {
				$out[ (string) $bot['id'] ] = $bot;
			}
		}

		return $out;
	}

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		$list = array();
		foreach ( self::bots() as $id => $bot ) {
			$list[] = array(
				'slug'     => $id,
				'label'    => $bot['name'] . ' · ' . ( $bot['owner'] ?? '' ),
				'category' => (string) ( $bot['category'] ?? '' ),
				'kind'     => self::KINDS[ $bot['category'] ?? '' ] ?? '',
			);
		}

		return array( SettingsOptions::CUSTOM => array( 'aiBots' => $list ) );
	}

	/**
	 * The fields are the Pro half's, so it cleans them.
	 *
	 * @param string $key   Field.
	 * @param mixed  $value What the request sent.
	 * @return mixed
	 */
	public function clean_setting( string $key, $value ) {
		return apply_filters( 'pxlbsadminify_module/security/block_ai_bots/clean_setting', null, $key, $value );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Nothing to do here. See the class docblock.
	 */
	public function boot(): void {
	}
}
