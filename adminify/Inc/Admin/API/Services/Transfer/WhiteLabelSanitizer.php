<?php
/**
 * White label settings from an import file or the v4 migration.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services\Transfer
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services\Transfer;

use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Elementor;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * `panel_white_label`, reduced to the fields v5 has and the types they hold
 * (dev/admin/settings/pages/white-label/types.ts). Unknown fields are dropped.
 */
class WhiteLabelSanitizer {

	/** Fields per group, by type. */
	const WORDPRESS = array(
		'bool'  => array( 'remove_howdy', 'footer_credit' ),
		'text'  => array( 'howdy_text' ),
		'html'  => array( 'footer_text' ),
		'lists' => array(
			'adminbar_cleanup' => LegacyConverter::ADMINBAR_ITEMS,
			'admin_footer'     => LegacyConverter::FOOTER_ITEMS,
		),
	);

	const ELEMENTOR = array(
		'bool'   => array( 'hide_logo', 'hide_post_state', 'hide_upgrade_nags', 'hide_pro_widgets' ),
		'text'   => array( 'post_state_text', 'edit_text' ),
		'color'  => array( 'editor_primary', 'editor_secondary' ),
		'images' => array( 'loading_logo' ),
		// The editor's own items; the keys are Elementor::ITEMS.
		'lists'  => array( 'hide_nav' => array() ),
	);

	const ADMINIFY = array(
		'bool'   => array( 'hide_meta_links' ),
		'text'   => array( 'plugin_name', 'menu_label', 'author_name' ),
		'area'   => array( 'plugin_desc' ),
		'url'    => array( 'plugin_url' ),
		'images' => array( 'light_logo', 'dark_logo', 'menu_icon' ),
		'lists'  => array( 'remove_action_links' => LegacyConverter::ACTION_LINKS ),
	);

	/**
	 * @param array $white_label Incoming panel_white_label.
	 * @return array
	 */
	public static function clean( array $white_label ) {
		$clean = array();

		// The editor's items are named by Elementor::ITEMS, so the list is
		// taken from there rather than written out a second time.
		$elementor                      = self::ELEMENTOR;
		$elementor['lists']['hide_nav'] = array_keys( Elementor::ITEMS );

		foreach ( array(
			'wordpress' => self::WORDPRESS,
			'elementor' => $elementor,
			'adminify'  => self::ADMINIFY,
		) as $group => $fields ) {
			if ( isset( $white_label[ $group ] ) && is_array( $white_label[ $group ] ) ) {
				$clean[ $group ] = self::group( $white_label[ $group ], $fields );
			}
		}

		return $clean;
	}

	/**
	 * @param array $values Incoming group.
	 * @param array $fields Field map.
	 * @return array
	 */
	private static function group( array $values, array $fields ) {
		$clean = array();

		foreach ( $values as $key => $value ) {
			if ( in_array( $key, $fields['bool'] ?? array(), true ) ) {
				$clean[ $key ] = (bool) $value;
			} elseif ( in_array( $key, $fields['text'] ?? array(), true ) ) {
				$clean[ $key ] = sanitize_text_field( (string) $value );
			} elseif ( in_array( $key, $fields['area'] ?? array(), true ) ) {
				$clean[ $key ] = sanitize_textarea_field( (string) $value );
			} elseif ( in_array( $key, $fields['html'] ?? array(), true ) ) {
				$clean[ $key ] = wp_kses_post( (string) $value );
			} elseif ( in_array( $key, $fields['color'] ?? array(), true ) ) {
				// '' is a colour not set, which is how a theme says "leave it".
				$clean[ $key ] = (string) sanitize_hex_color( (string) $value );
			} elseif ( in_array( $key, $fields['url'] ?? array(), true ) ) {
				$clean[ $key ] = esc_url_raw( (string) $value );
			} elseif ( in_array( $key, $fields['images'] ?? array(), true ) ) {
				$clean[ $key ] = self::image( $value );
			} elseif ( isset( $fields['lists'][ $key ] ) ) {
				$clean[ $key ] = array_values( array_intersect( (array) $value, $fields['lists'][ $key ] ) );
			}
		}

		return $clean;
	}

	/**
	 * @param mixed $image {id, url, filename} or null.
	 * @return array|null
	 */
	private static function image( $image ) {
		if ( ! is_array( $image ) || empty( $image['url'] ) ) {
			return null;
		}

		return array(
			'id'       => (int) ( $image['id'] ?? 0 ),
			'url'      => esc_url_raw( (string) $image['url'] ),
			'filename' => sanitize_file_name( (string) ( $image['filename'] ?? '' ) ),
		);
	}
}
