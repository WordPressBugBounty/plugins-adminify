<?php
/**
 * The theme's preset as Adminify's own design tokens, on every admin page.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Sets `--pxlbsadminify-brand-*`, which the `--pxlbsadminify-accent*` tokens read before their own indigo
 * (dev/admin/shared/styles/base.css), and WordPress's `--wp-admin-theme-color`, from the preset's primary.
 */
trait BrandTokens {

	/**
	 * Handle of the inline-only stylesheet the tokens are printed with.
	 *
	 * @var string
	 */
	private static $brand_handle = 'pxlbsadminify-brand-tokens';

	/**
	 * The user's layout (Concerns\Presets).
	 *
	 * @return string
	 */
	abstract public function layout(): string;

	/**
	 * The module's settings, the theme's over them.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function settings(): array;

	/**
	 * The preset in use (Concerns\Presets).
	 *
	 * @return array<string, string>
	 */
	abstract public function preset_vars(): array;

	/**
	 * Print the tokens. Nothing for an audience whose theme keeps WordPress as it is, or its colours.
	 *
	 * @return void
	 */
	public function enqueue_brand_tokens(): void {
		$settings = $this->settings();
		// WordPress's colours on WordPress's own menu; a shell draws preset1 for them, so follows it.
		$wp_colours = AdminUiBuilder::PRESET_WORDPRESS === ( $settings['color_preset'] ?? '' ) && AdminUiBuilder::UI_DEFAULT === ( $settings['ui'] ?? '' );
		if ( AdminUiBuilder::LAYOUT_NONE === $this->layout() || $wp_colours ) {
			return;
		}

		$css = $this->brand_tokens_css();
		if ( '' === $css ) {
			return;
		}

		wp_register_style( self::$brand_handle, false, array(), PXLBSADMINIFY_VER );
		wp_enqueue_style( self::$brand_handle );
		wp_add_inline_style( self::$brand_handle, $css );
	}

	/**
	 * The preset's accent tokens as a :root rule; '' without a primary colour.
	 *
	 * @return string
	 */
	public function brand_tokens_css(): string {
		$primary = Utils::sanitize_color( $this->preset_vars()['--pxlbsadminify-primary'] ?? '' );
		if ( '' === $primary ) {
			return '';
		}

		/**
		 * Filter the design tokens printed from the theme's preset.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, string> $tokens  CSS custom property => value.
		 * @param string                $primary The preset's primary colour.
		 */
		$tokens = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/brand_tokens', self::brand_tokens( $primary ), $primary );

		$rules = '';
		foreach ( $tokens as $name => $value ) {
			$value = preg_replace( '/[^#a-zA-Z0-9(),.\/%\s-]/', '', (string) $value );
			if ( preg_match( '/^--[a-z0-9-]+$/', (string) $name ) && '' !== trim( (string) $value ) ) {
				$rules .= $name . ':' . $value . ';';
			}
		}

		return ':root{' . $rules . '}';
	}

	/**
	 * Every accent token from one colour. The default indigo's own shades live in base.css.
	 *
	 * @param string $primary A #rgb or #rrggbb colour.
	 * @return array<string, string>
	 */
	public static function brand_tokens( string $primary ): array {
		$rgb  = self::rgb( $primary );
		$dark = self::mix( $rgb, array( 0, 0, 0 ), 0.8 );

		return array(
			'--pxlbsadminify-brand-accent'        => self::hex( $rgb ),
			'--pxlbsadminify-brand-accent-hover'  => $dark,
			'--pxlbsadminify-brand-accent-ink'    => $dark,
			'--pxlbsadminify-brand-accent-soft'   => self::mix( $rgb, array( 255, 255, 255 ), 0.1 ),
			'--pxlbsadminify-brand-accent-line'   => 'rgb(' . implode( ' ', $rgb ) . ' / 0.25)',
			'--pxlbsadminify-brand-accent-bright' => self::mix( $rgb, array( 255, 255, 255 ), 0.6 ),
			'--pxlbsadminify-brand-accent-pale'   => self::mix( $rgb, array( 255, 255, 255 ), 0.28 ),
			'--pxlbsadminify-brand-accent-fg'     => self::text_on( $rgb ),
			'--wp-admin-theme-color'              => self::hex( $rgb ),
			'--wp-admin-theme-color--rgb'         => implode( ',', $rgb ),
			'--wp-admin-theme-color-darker-10'    => self::mix( $rgb, array( 0, 0, 0 ), 0.88 ),
			'--wp-admin-theme-color-darker-20'    => self::mix( $rgb, array( 0, 0, 0 ), 0.76 ),
		);
	}

	/**
	 * White or ink, whichever reads better on the colour (WCAG contrast).
	 *
	 * @param int[] $rgb Colour.
	 * @return string
	 */
	private static function text_on( array $rgb ): string {
		$lum = self::luminance( $rgb );

		return ( 1.05 / ( $lum + 0.05 ) ) >= ( ( $lum + 0.05 ) / ( self::luminance( array( 24, 24, 27 ) ) + 0.05 ) ) ? '#ffffff' : '#18181b';
	}

	/**
	 * Relative luminance, 0–1.
	 *
	 * @param int[] $rgb Colour.
	 * @return float
	 */
	private static function luminance( array $rgb ): float {
		$c = array_map(
			static function ( $v ) {
				$v /= 255;
				return $v <= 0.03928 ? $v / 12.92 : ( ( $v + 0.055 ) / 1.055 ) ** 2.4;
			},
			$rgb
		);

		return 0.2126 * $c[0] + 0.7152 * $c[1] + 0.0722 * $c[2];
	}

	/**
	 * Two colours mixed, as hex.
	 *
	 * @param int[] $rgb    Colour.
	 * @param int[] $with   Colour mixed in.
	 * @param float $weight Share of $rgb, 0–1.
	 * @return string
	 */
	private static function mix( array $rgb, array $with, float $weight ): string {
		$out = array();
		foreach ( $rgb as $i => $v ) {
			$out[] = (int) round( $v * $weight + $with[ $i ] * ( 1 - $weight ) );
		}

		return self::hex( $out );
	}

	/**
	 * A hex colour as [r, g, b].
	 *
	 * @param string $hex #rgb, #rgba, #rrggbb or #rrggbbaa; alpha is dropped.
	 * @return int[]
	 */
	private static function rgb( string $hex ): array {
		$hex = ltrim( $hex, '#' );
		if ( strlen( $hex ) <= 4 ) {
			$hex = $hex[0] . $hex[0] . $hex[1] . $hex[1] . $hex[2] . $hex[2];
		}

		return array( hexdec( substr( $hex, 0, 2 ) ), hexdec( substr( $hex, 2, 2 ) ), hexdec( substr( $hex, 4, 2 ) ) );
	}

	/**
	 * [r, g, b] as #rrggbb.
	 *
	 * @param int[] $rgb Colour.
	 * @return string
	 */
	private static function hex( array $rgb ): string {
		return vsprintf( '#%02x%02x%02x', $rgb );
	}
}
