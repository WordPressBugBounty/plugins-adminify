<?php
/**
 * Request input validator.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Validators
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Validators;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\API\Services\Transfer\CollectionSanitizer;
use PXLBSAdminify\Inc\Admin\API\Services\Transfer\WhiteLabelSanitizer;
use PXLBSAdminify\Inc\Admin\Settings\SettingsStore;
use WP_Error;

/**
 * Validates and sanitizes REST input.
 */
class InputValidator {

	/**
	 * The only keys POST /settings may save; an unknown key is refused rather than stored.
	 */
	const SETTINGS_KEYS = array( 'panel_white_label', 'panel_collections', 'panel_favorites', 'panel_site_types', 'panel_quick_launcher', 'panel_privacy' );

	/**
	 * Shortcuts the Command Palette may not take (dev/admin/settings/lib/launcher.ts RESERVED):
	 * the AI Assistant's, and the browser's own.
	 */
	const RESERVED_SHORTCUTS = array( 'mod+shift+k', 'mod+a', 'mod+c', 'mod+f', 'mod+l', 'mod+n', 'mod+p', 'mod+q', 'mod+r', 'mod+s', 'mod+t', 'mod+v', 'mod+w', 'mod+x', 'mod+y', 'mod+z' );

	/**
	 * What a site can say it is for (dev/admin/shared/lib/siteTypes.ts), which shapes Recommended.
	 */
	const SITE_TYPES = array( 'blog', 'business', 'store', 'agency' );

	/**
	 * Validate and clean a settings patch.
	 * Uses the same sanitizers as an import (Transfer\Bundle), so both store values the same way.
	 *
	 * @param mixed $raw Decoded JSON body.
	 * @return array<string, mixed>|WP_Error
	 */
	public function validate_settings_patch( $raw ) {
		if ( ! is_array( $raw ) ) {
			return $this->invalid( __( 'Expected a JSON object.', 'adminify' ) );
		}

		$unknown = array_diff( array_map( 'strval', array_keys( $raw ) ), self::SETTINGS_KEYS );
		if ( $unknown ) {
			/* translators: %s: comma-separated setting keys. */
			return $this->invalid( sprintf( __( 'Unknown settings: %s.', 'adminify' ), implode( ', ', array_map( 'sanitize_key', $unknown ) ) ) );
		}

		$clean = array();

		foreach ( $raw as $key => $value ) {
			if ( ! is_array( $value ) ) {
				/* translators: %s: setting key. */
				return $this->invalid( sprintf( __( '%s must be an object or a list.', 'adminify' ), $key ) );
			}

			switch ( $key ) {
				case 'panel_white_label':
					// A group this site may not save (Elementor without Pro) keeps what is stored.
					$stored        = SettingsStore::instance()->panel()[ $key ] ?? array();
					$clean[ $key ] = WhiteLabelSanitizer::clean( $value ) + array_intersect_key( (array) $stored, array_flip( array( 'elementor' ) ) );
					break;

				case 'panel_collections':
					$clean[ $key ] = array_values( array_filter( array_map( array( CollectionSanitizer::class, 'clean' ), $value ) ) );
					break;

				case 'panel_quick_launcher':
					$shortcut = isset( $value['shortcut'] ) ? strtolower( (string) $value['shortcut'] ) : '';
					// "off", or Ctrl/Cmd and/or Alt (Shift optional) and one letter or digit, not a reserved one.
					$valid         = 'off' === $shortcut
						|| ( preg_match( '/^(?=(?:mod|alt)\+)(?:mod\+)?(?:alt\+)?(?:shift\+)?[a-z0-9]$/', $shortcut ) && ! in_array( $shortcut, self::RESERVED_SHORTCUTS, true ) );
					$clean[ $key ] = array( 'shortcut' => $valid ? $shortcut : 'mod+k' );
					break;

				case 'panel_privacy':
					$clean[ $key ] = array(
						'usage_analytics' => ! empty( $value['usage_analytics'] ),
						'feedback_popups' => ! empty( $value['feedback_popups'] ),
					);
					break;

				case 'panel_site_types':
					$clean[ $key ] = array_values( array_intersect( self::SITE_TYPES, array_map( 'strval', array_filter( $value, 'is_scalar' ) ) ) );
					break;

				case 'panel_favorites':
					// Module ids: bare slugs or category/slug — keep the slash.
					$clean[ $key ] = array_values(
						array_unique(
							array_filter(
								array_map(
									static function ( $id ) {
										return preg_replace( '#[^a-z0-9/_-]#', '', strtolower( (string) $id ) );
									},
									array_filter( $value, 'is_scalar' )
								)
							)
						)
					);
					break;
			}
		}

		return $clean;
	}

	/**
	 * A 400 for a malformed patch.
	 *
	 * @param string $message Why.
	 * @return WP_Error
	 */
	private function invalid( string $message ): WP_Error {
		return new WP_Error( 'rest_invalid_param', $message, array( 'status' => 400 ) );
	}
}
