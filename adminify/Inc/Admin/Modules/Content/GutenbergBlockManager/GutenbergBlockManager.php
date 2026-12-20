<?php
/**
 * Gutenberg Block Manager module.
 *
 * Metadata lives in module.json; a switched-off module's file is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\GutenbergBlockManager
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\GutenbergBlockManager;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Helpers\Utils;
use WP_Block_Type_Registry;

/**
 * Keeps chosen blocks out of the editor, and sets how it opens.
 */
class GutenbergBlockManager extends BaseModule {

	/** Remembers that this account has had the editor defaults applied. */
	const APPLIED = 'pxlbsadminify_editor_defaults';

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			// Block names kept out of the inserter.
			'disabled'          => array(),
			// Roles this applies to. Empty: everybody.
			'roles'             => array(),
			// Applied once per account, as a starting point rather than a cage.
			'fullscreen_off'    => false,
			'welcome_guide_off' => false,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function settings_options(): array {
		return array(
			SettingsOptions::ROLES,
			SettingsOptions::CUSTOM => array( 'blocks' => $this->blocks() ),
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function clean_setting( string $key, $value ) {
		if ( 'roles' === $key ) {
			return SettingsOptions::clean_slugs( $value, SettingsOptions::ROLES );
		}

		if ( 'disabled' === $key ) {
			$names = array_map( static fn( $name ) => sanitize_text_field( (string) $name ), (array) $value );

			return array_values( array_filter( $names, static fn( $name ) => (bool) preg_match( '#^[a-z0-9-]+/[a-z0-9-]+$#', $name ) ) );
		}

		return null;
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// Last: anything that hands back `true` later would undo the narrowing.
		add_filter( 'allowed_block_types_all', array( $this, 'allowed' ), PHP_INT_MAX, 1 );
		add_action( 'enqueue_block_editor_assets', array( $this, 'editor_defaults' ) );
	}

	/**
	 * Every registered block, for the panel to choose from.
	 *
	 * @return array<int, array<string, string>>
	 */
	public function blocks(): array {
		$blocks = array();

		foreach ( WP_Block_Type_Registry::get_instance()->get_all_registered() as $name => $block ) {
			$blocks[] = array(
				'slug'  => (string) $name,
				'label' => (string) ( $block->title ? $block->title : $name ),
			);
		}

		usort( $blocks, static fn( $a, $b ) => strcasecmp( $a['label'], $b['label'] ) );

		return $blocks;
	}

	/**
	 * Whether this account's editor is the one being narrowed.
	 *
	 * @return bool
	 */
	private function applies(): bool {
		$roles = (array) $this->settings()['roles'];

		if ( ! $roles ) {
			return true;
		}

		$user = wp_get_current_user();

		return $user && array_intersect( $roles, (array) $user->roles );
	}

	/**
	 * The blocks the editor may offer.
	 *
	 * @param array<int, string>|bool $allowed What is allowed so far.
	 * @return array<int, string>|bool
	 */
	public function allowed( $allowed ) {
		$disabled = (array) $this->settings()['disabled'];

		if ( ! $disabled || ! $this->applies() ) {
			return $allowed;
		}

		// Somebody else has already narrowed the list: take from theirs.
		$names = is_array( $allowed )
			? $allowed
			: array_keys( WP_Block_Type_Registry::get_instance()->get_all_registered() );

		return array_values( array_diff( $names, $disabled ) );
	}

	/**
	 * Set how the editor opens, once per account.
	 *
	 * @return void
	 */
	public function editor_defaults(): void {
		$settings = $this->settings();
		$wanted   = array_filter(
			array(
				'fullscreenMode' => ! empty( $settings['fullscreen_off'] ),
				'welcomeGuide'   => ! empty( $settings['welcome_guide_off'] ),
			)
		);

		$user_id = get_current_user_id();

		if ( ! $wanted || ! $user_id || get_user_meta( $user_id, self::APPLIED, true ) ) {
			return;
		}

		update_user_meta( $user_id, self::APPLIED, 1 );

		// Only where the post editor loads, as the inline script on wp-edit-post did.
		if ( ! wp_script_is( 'wp-edit-post', 'enqueued' ) ) {
			return;
		}

		// Built from dev/admin/modules/gutenberg-block-manager/ (vite.config.js).
		wp_enqueue_script( 'pxlbsadminify-gutenberg-block-manager-editor-defaults', PXLBSADMINIFY_ASSETS . 'admin/modules/gutenberg-block-manager/editor-defaults' . Utils::assets_ext( '.js' ), array( 'wp-edit-post' ), PXLBSADMINIFY_VER, true );
		wp_localize_script( 'pxlbsadminify-gutenberg-block-manager-editor-defaults', 'PXLBSAdminifyGutenbergBlockManager', array( 'features' => array_keys( $wanted ) ) );
	}
}
