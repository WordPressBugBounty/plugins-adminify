<?php
/**
 * Disable Gutenberg module; metadata lives in module.json, behaviour here.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Content\DisableGutenberg
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Content\DisableGutenberg;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;

/**
 * Two switches: open posts in the classic editor, and drop Gutenberg's front-end styles.
 * Neither touches the widgets block editor.
 */
class DisableGutenberg extends BaseModule {

	/**
	 * {@inheritDoc}
	 *
	 * Both off by default, so turning the module on changes nothing until a box is ticked.
	 */
	public function settings_defaults(): array {
		return array(
			'disable_block_editor'   => true,
			'remove_frontend_assets' => false,
		);
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		$settings = $this->settings();

		if ( ! empty( $settings['disable_block_editor'] ) ) {
			add_filter( 'use_block_editor_for_post', '__return_false' );
			add_action( 'admin_enqueue_scripts', array( $this, 'remove_backend_assets' ), 20 );
		}

		if ( ! empty( $settings['remove_frontend_assets'] ) ) {
			add_action( 'wp_enqueue_scripts', array( $this, 'remove_frontend_assets' ) );
			remove_action( 'enqueue_block_assets', 'wp_enqueue_registered_block_scripts_and_styles' );

			// theme.json styles print via their own action; dequeuing "global-styles" alone misses them.
			remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
			remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
			remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles_custom_css' );

			// The empty <svg> of duotone filters WordPress prints whether or
			// not anything uses one.
			remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
			remove_action( 'in_admin_header', 'wp_global_styles_render_svg_filters' );

			// Modules boot on init, after after_setup_theme, so theme support is set directly here.
			$this->remove_gradients();
		}
	}

	/**
	 * Drop the block editor's own styles in wp-admin, on `admin_enqueue_scripts`.
	 *
	 * @return void
	 */
	public function remove_backend_assets() {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'global-styles' );
	}

	/**
	 * Dequeue the block styles Gutenberg prints on the front end.
	 *
	 * @return void
	 */
	public function remove_frontend_assets() {
		wp_dequeue_style( 'wp-block-library' );
		wp_dequeue_style( 'wp-block-library-theme' );
		wp_dequeue_style( 'global-styles' );
		// The rules core adds so classic themes carry block spacing.
		wp_dequeue_style( 'classic-theme-styles' );
		// WooCommerce ships its own block stylesheet on the same hook.
		wp_dequeue_style( 'wc-block-style' );
	}

	/**
	 * The gradient presets a theme inherits from core, which are a stylesheet
	 * of their own whether or not a page uses one.
	 *
	 * @return void
	 */
	public function remove_gradients(): void {
		add_theme_support( 'editor-gradient-presets', array() );
		add_theme_support( 'disable-custom-gradients', true );
	}
}
