<?php
/**
 * Upgrade routine for v3.0.9: strips style and script tags from saved custom CSS and JS.
 *
 * @package PXLBSAdminify
 * @since 3.0.9
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

/**
 * Update: Custom Header Footer CSS and JS
 */
function pxlbsadminify_update_custom_header_footer_css_js() {
	$adminify_custom_header_footer_settings = get_option( '_wpadminify_custom_js_css', '' );

	if ( is_array( $adminify_custom_header_footer_settings ) ) {
		if ( ! empty( $adminify_custom_header_footer_settings['custom_scripts'] ) && is_array( $adminify_custom_header_footer_settings['custom_scripts'] ) ) {
			$data    = array();
			$options = $adminify_custom_header_footer_settings['custom_scripts'];
			foreach ( $options as $key => $value ) {
				if ( ! is_array( $value ) ) {
					continue;
				}
				$css                 = $value['custom_css'];
				$css                 = str_replace( '<style>', '', $css );
				$css                 = str_replace( '</style>', '', $css );
				$value['custom_css'] = $css;

				$js                 = $value['custom_js'];
				$js                 = str_replace( '<script>', '', $js );
				$js                 = str_replace( '</script>', '', $js );
				$value['custom_js'] = $js;

				$data[ $key ] = $value;
			}
			$adminify_custom_header_footer_settings['custom_scripts'] = $data;
			update_option( '_wpadminify_custom_js_css', $adminify_custom_header_footer_settings );
		}
	}
}
pxlbsadminify_update_custom_header_footer_css_js();

/**
 * Update: Admin Custom CSS and JS saving error issue
 */
function pxlbsadminify_update_custom_css_js_script() {
	$adminify_options_settings = get_option( '_wpadminify', '' );

	if ( ! empty( $adminify_options_settings ) ) {
		// Custom CSS
		if ( ! empty( $adminify_options_settings['custom_css'] ) ) {
			$css                                     = $adminify_options_settings['custom_css'];
			$css                                     = str_replace( '<style>', '', $css );
			$css                                     = str_replace( '</style>', '', $css );
			$adminify_options_settings['custom_css'] = $css;
			update_option( '_wpadminify', $adminify_options_settings );
		}

		// Custom JS
		if ( ! empty( $adminify_options_settings['custom_js'] ) ) {
			$js                                     = $adminify_options_settings['custom_js'];
			$js                                     = str_replace( '<script>', '', $js );
			$js                                     = str_replace( '</script>', '', $js );
			$adminify_options_settings['custom_js'] = $js;
			update_option( '_wpadminify', $adminify_options_settings );
		}
	}
}
pxlbsadminify_update_custom_css_js_script();

/**
 * Update: Login Customizer CSS and JS saving error issue
 */
function pxlbsadminify_update_customizer_custom_css_js_script() {
	$adminify_login_customizer_settings = get_option( 'jltwp_adminify_login', '' );

	if ( ! empty( $adminify_login_customizer_settings ) ) {
		// Custom CSS
		if ( ! empty( $adminify_login_customizer_settings['jltwp_adminify_customizer_custom_css'] ) ) {
			$css = $adminify_login_customizer_settings['jltwp_adminify_customizer_custom_css'];
			$css = str_replace( '<style>', '', $css );
			$css = str_replace( '</style>', '', $css );
			$adminify_login_customizer_settings['jltwp_adminify_customizer_custom_css'] = $css;
			update_option( 'jltwp_adminify_login', $adminify_login_customizer_settings );
		}

		// Custom JS
		if ( ! empty( $adminify_login_customizer_settings['jltwp_adminify_customizer_custom_js'] ) ) {
			$js = $adminify_login_customizer_settings['jltwp_adminify_customizer_custom_js'];
			$js = str_replace( '<script>', '', $js );
			$js = str_replace( '</script>', '', $js );
			$adminify_login_customizer_settings['jltwp_adminify_customizer_custom_js'] = $js;
			update_option( 'jltwp_adminify_login', $adminify_login_customizer_settings );
		}
	}
}
pxlbsadminify_update_customizer_custom_css_js_script();


// update version once migration is completed.
update_option( $this->option_name, $version );
