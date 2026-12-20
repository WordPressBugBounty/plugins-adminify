<?php
/**
 * Collections from an import file.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services\Transfer
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services\Transfer;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Pro;

/**
 * One collection, reduced to the fields the panel stores
 * (dev/admin/settings/api/collections.ts `Collection`).
 */
class CollectionSanitizer {

	/** The quick-pick icons (collectionIcons.tsx); any other icon is a Pro choice. */
	const ICONS = array( 'folder', 'zap', 'shield', 'cart', 'columns', 'eyeOff', 'search' );

	/**
	 * @param mixed $collection Incoming collection.
	 * @return array|null Null when it has no slug.
	 */
	public static function clean( $collection ) {
		if ( ! is_array( $collection ) || empty( $collection['slug'] ) ) {
			return null;
		}

		$slug = sanitize_key( (string) $collection['slug'] );
		if ( '' === $slug ) {
			return null;
		}

		$clean = array(
			'slug'    => $slug,
			'label'   => sanitize_text_field( (string) ( $collection['label'] ?? $slug ) ),
			'color'   => self::color( (string) ( $collection['color'] ?? '' ) ),
			'modules' => array_values(
				array_map(
					static function ( $module ) {
						// Bare slugs or category/slug ids — keep the slash.
						return preg_replace( '#[^a-z0-9/_-]#', '', strtolower( (string) $module ) );
					},
					array_filter( isset( $collection['modules'] ) ? (array) $collection['modules'] : array(), 'is_scalar' )
				)
			),
		);

		foreach ( array( 'smart', 'export' ) as $flag ) {
			if ( array_key_exists( $flag, $collection ) ) {
				$clean[ $flag ] = (bool) $collection[ $flag ];
			}
		}
		foreach ( array( 'description', 'note' ) as $text ) {
			if ( isset( $collection[ $text ] ) ) {
				$clean[ $text ] = sanitize_textarea_field( (string) $collection[ $text ] );
			}
		}
		if ( isset( $collection['icon'] ) ) {
			$icon = sanitize_text_field( (string) $collection['icon'] );
			// A custom icon is Pro: without the licence, the default quick-pick.
			$clean['icon'] = in_array( $icon, self::ICONS, true ) || Pro::is_active() ? $icon : 'folder';
		}

		return $clean;
	}

	/**
	 * A theme colour (`var(--pxlbsadminify-…)`) always; a colour of your own (hex) with Pro; else the accent.
	 *
	 * @param string $color What was sent.
	 * @return string
	 */
	private static function color( string $color ): string {
		if ( preg_match( '/^var\(--pxlbsadminify-[a-z-]+\)$/', $color ) ) {
			return $color;
		}
		if ( Pro::is_active() && preg_match( '/^#(?:[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color ) ) {
			return strtolower( $color );
		}

		return 'var(--pxlbsadminify-accent)';
	}
}
