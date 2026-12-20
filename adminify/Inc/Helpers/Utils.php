<?php
/**
 * Shared helper functions.
 *
 * @package PXLBSAdminify\Inc\Helpers
 * @since 1.0.0
 */

namespace PXLBSAdminify\Inc\Helpers;

// no direct access allowed
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Shared helper functions.
 */
class Utils {

	// verfiy current page id
	/**
	 * A hex colour with or without opacity (#rgb, #rgba, #rrggbb, #rrggbbaa), lower-cased; '' if invalid.
	 * sanitize_hex_color() only knows the forms without opacity.
	 *
	 * @param mixed $color What was submitted or stored.
	 * @return string
	 */
	public static function sanitize_color( $color ): string {
		$color = is_string( $color ) ? trim( $color ) : '';

		return preg_match( '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', $color ) ? strtolower( $color ) : '';
	}

	/**
	 * Path of the current request, '' when there is none.
	 *
	 * @return string
	 */
	public static function request_path(): string {
		return (string) wp_parse_url( isset( $_SERVER['REQUEST_URI'] ) ? esc_url_raw( wp_unslash( $_SERVER['REQUEST_URI'] ) ) : '', PHP_URL_PATH );
	}

	/**
	 * Whether a shortcode may show something of a post its author named by id.
	 * The post it sits in always; another one only if its reader could open it anyway.
	 *
	 * @param int $id The post named.
	 * @return bool
	 */
	public static function may_show_post( int $id ): bool {
		if ( (int) get_the_ID() === $id ) {
			return true;
		}
		$post = get_post( $id );

		if ( ! $post ) {
			return false;
		}
		if ( 'publish' === $post->post_status && '' === (string) $post->post_password && is_post_type_viewable( $post->post_type ) ) {
			return true;
		}

		return current_user_can( 'read_post', $id ) && ! post_password_required( $post );
	}

	/**
	 * Check is Plugin Active
	 *
	 * @param [type] $plugin_path
	 *
	 * @return boolean
	 */
	public static function is_plugin_active( $plugin_path ) {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		return is_plugin_active( $plugin_path );
	}

	/* White Label Upgrade Pro */

	public static function assets_ext( $ext ) {
		if ( defined( 'SCRIPT_DEBUG' ) && SCRIPT_DEBUG ) {
			return $ext;
		}
		return '.min' . $ext;
	}

	/**
	 * The code editor's and media library's head scripts, moved to the footer for an app that runs from there.
	 * A head script that depends on one still pulls it back up.
	 *
	 * @return void
	 */
	public static function editor_scripts_to_footer(): void {
		foreach ( array( 'code-editor', 'wp-codemirror', 'csslint', 'esprima', 'jshint', 'jsonlint', 'htmlhint', 'htmlhint-kses', 'underscore', 'plupload', 'moxiejs' ) as $handle ) {
			wp_script_add_data( $handle, 'group', 1 );
		}
	}

	/**
	 * A built file's source, for the few scripts that must run inside the page itself.
	 *
	 * @param string $path Under assets/, without extension, e.g. 'admin/js/body-class'.
	 * @param string $ext  '.js' or '.css'.
	 * @return string '' when the file is not there.
	 */
	public static function asset_source( string $path, string $ext ): string {
		$file = PXLBSADMINIFY_PATH . 'assets/' . $path . self::assets_ext( $ext );

		return is_readable( $file ) ? (string) file_get_contents( $file ) : ''; // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- a local file.
	}

	public static function kses_atts_map( array $attrs ) {
		return array_fill_keys( array_values( $attrs ), true );
	}

	public static function kses_allowed_html() {
		/**
		 * Start from the tags allowed in post content, then add the custom ones below (svg, form
		 * fields, style).
		 */
		$allowed_tags = wp_kses_allowed_html( 'post' );
		if ( ! is_array( $allowed_tags ) ) {
			$allowed_tags = array();
		}

		$custom_tags = array(
			'select'         => self::kses_atts_map( array( 'class', 'id', 'style', 'width', 'height', 'title', 'data', 'name', 'autofocus', 'disabled', 'multiple', 'required', 'size' ) ),
			'input'          => self::kses_atts_map( array( 'class', 'id', 'style', 'width', 'height', 'title', 'data', 'name', 'autofocus', 'disabled', 'required', 'size', 'type', 'checked', 'readonly', 'placeholder', 'value', 'maxlength', 'min', 'max', 'multiple', 'pattern', 'step', 'autocomplete' ) ),
			'textarea'       => self::kses_atts_map( array( 'class', 'id', 'style', 'width', 'height', 'title', 'data', 'name', 'autofocus', 'disabled', 'required', 'rows', 'cols', 'wrap', 'maxlength' ) ),
			'option'         => self::kses_atts_map( array( 'class', 'id', 'label', 'disabled', 'label', 'selected', 'value' ) ),
			'optgroup'       => self::kses_atts_map( array( 'disabled', 'label', 'class', 'id' ) ),
			'form'           => self::kses_atts_map( array( 'class', 'id', 'data', 'style', 'width', 'height', 'accept-charset', 'action', 'autocomplete', 'enctype', 'method', 'name', 'novalidate', 'rel', 'target' ) ),
			'svg'            => self::kses_atts_map( array( 'class', 'xmlns', 'viewbox', 'width', 'height', 'fill', 'stroke', 'aria-hidden', 'aria-labelledby', 'role' ) ),
			'rect'           => self::kses_atts_map( array( 'rx', 'width', 'height', 'fill' ) ),
			'path'           => self::kses_atts_map( array( 'd', 'fill', 'fill-rule', 'clip-rule', 'stroke', 'stroke-width', 'stroke-linecap', 'stroke-linejoin' ) ),
			'g'              => self::kses_atts_map( array( 'fill' ) ),
			'defs'           => self::kses_atts_map( array( 'fill' ) ),
			'linearGradient' => self::kses_atts_map( array( 'id', 'x1', 'x2', 'y1', 'y2', 'gradientUnits' ) ),
			'stop'           => self::kses_atts_map( array( 'stop-color', 'offset', 'stop-opacity' ) ),
			'style'          => self::kses_atts_map( array( 'type' ) ),
			'div'            => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'ul'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'li'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'label'          => self::kses_atts_map( array( 'class', 'for' ) ),
			'span'           => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'h1'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'h2'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'h3'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'h4'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'h5'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'h6'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'a'              => self::kses_atts_map( array( 'class', 'href', 'target', 'rel' ) ),
			'p'              => self::kses_atts_map( array( 'class', 'id', 'style', 'data' ) ),
			'table'          => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'thead'          => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'tbody'          => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'tr'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'th'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'td'             => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'i'              => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'button'         => self::kses_atts_map( array( 'class', 'id' ) ),
			'nav'            => self::kses_atts_map( array( 'class', 'id', 'style' ) ),
			'time'           => self::kses_atts_map( array( 'datetime' ) ),
			'br'             => array(),
			'strong'         => array(),
			'style'          => array(),
			'img'            => self::kses_atts_map( array( 'class', 'src', 'alt', 'height', 'width', 'srcset', 'id', 'loading' ) ),
		);

		return array_merge_recursive( $allowed_tags, $custom_tags );
	}

	/**
	 * Sanitize a string with wp_kses() using the extended allowed-tags list.
	 *
	 * @param string $content
	 * @return string
	 */
	public static function kses_custom( $content ) {
		return wp_kses( stripslashes_deep( $content ), self::kses_allowed_html() );
	}


	/**
	 * The plugin's name as shown in wp-admin: "Adminify Pro" with a licence,
	 * "Adminify" without.
	 *
	 * @return string
	 */
	public static function get_pro_label() {
		return jltwp_adminify()->can_use_premium_code__premium_only()
			? esc_html__( 'Adminify Pro', 'adminify' )
			: esc_html__( 'Adminify', 'adminify' );
	}

	/**
	 * Remove spaces from Plugin Slug
	 */
	public static function slug_cleanup() {
		return str_replace( '-', '_', strtolower( PXLBSADMINIFY_SLUG ) );
	}

	/**
	 * Public Jewel Theme API base URL, the one place the host appears; the CRM endpoints derive from it.
	 *
	 * @return string
	 */
	public static function api_endpoint() {
		// $api_endpoint_url = 'https://pixarlabs.com';
		$api_endpoint_url = 'http://localhost:5001';
		$api_endpoint     = apply_filters( 'pxlbsadminify_endpoint', $api_endpoint_url );

		return trailingslashit( $api_endpoint );
	}

	/**
	 * CRM Endpoint
	 *
	 * @return string
	 */
	public static function crm_endpoint() {
		$crm_endpoint_url = self::api_endpoint() . 'api/plugin/subscribe';
		$crm_endpoint     = apply_filters( 'pxlbsadminify_subscribe_endpoint', $crm_endpoint_url );

		return trailingslashit( $crm_endpoint );
	}

	/**
	 * Get Merged Data
	 *
	 * @param [type] $data .
	 * @param string $start_date .
	 * @param string $end_data .
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public static function get_merged_data( $data, $start_date = '', $end_data = '' ) {
		$_data = shortcode_atts(
			array(
				'image_url'        => PXLBSADMINIFY_ASSETS_IMAGE . '/promo-image.webp',
				'start_date'       => $start_date,
				'end_date'         => $end_data,
				'counter_time'     => '',
				'is_live'          => false,
				'button_text'      => __( 'Get Premium', 'adminify' ),
				'button_url'       => NavigationHelper::PRICING_URL,
				'btn_color'        => '#CC22FF',
				'notice'           => '',
				'notice_timestamp' => '',
				'show_for_premium' => 'false',
			),
			$data
		);

		if ( empty( $_data['image_url'] ) ) {
			$_data['image_url'] = PXLBSADMINIFY_ASSETS_IMAGE . '/promo-image.webp';
		}

		return $_data;
	}

	/**
	 * An Adminify icon's name in WordPress 7.2's icon registry, registered on first use;
	 * '' before 7.2, which has no icon names.
	 *
	 * @param string $slug  Icon slug, e.g. `ai`; registered as `adminify/<slug>`.
	 * @param string $label Readable name.
	 * @param string $svg   Its markup; colour it with currentColor to follow the menu or bar.
	 * @return string
	 */
	public static function admin_icon( string $slug, string $label, string $svg ): string {
		if ( ! function_exists( 'wp_is_valid_icon_name' ) ) {
			return '';
		}

		$name = 'adminify/' . $slug;
		if ( \WP_Icons_Registry::get_instance()->is_registered( $name ) ) {
			return $name;
		}

		if ( ! \WP_Icon_Collections_Registry::get_instance()->is_registered( 'adminify' ) ) {
			wp_register_icon_collection(
				'adminify',
				array(
					'label'  => 'Adminify',
					'public' => false,
				)
			);
		}

		return wp_register_icon(
			$name,
			array(
				'label'   => $label,
				'content' => $svg,
			)
		) ? $name : '';
	}

	/**
	 * An SVG from assets/images.
	 *
	 * @param string $file File name.
	 * @return string
	 */
	public static function image_svg( string $file ): string {
		return (string) file_get_contents( PXLBSADMINIFY_PATH . '/assets/images/' . $file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents -- the plugin's own file.
	}
}
