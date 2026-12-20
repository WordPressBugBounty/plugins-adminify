<?php
/**
 * Admin footer text and server diagnostics.
 *
 * @package PXLBSAdminify\Inc\Classes
 * @since 1.0.0
 */

namespace PXLBSAdminify\Inc\Classes;

use PXLBSAdminify\Inc\Admin\API\Services\SystemInfo;
use PXLBSAdminify\Inc\Admin\Features\WhiteLabel\Settings;
use PXLBSAdminify\Inc\Helpers\Utils;
use PXLBSAdminify\Inc\Helpers\NavigationHelper;


// no direct access allowed.
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Admin footer text
 *
 * @package WP Adminify
 * @author Pixar Labs <support@pixarlabs.com>
 */
class AdminFooterText {

	/**
	 * Diagnostics shown on the right side.
	 *
	 * @var string[]
	 */
	public $options = array();

	/**
	 * Server readings, built on first use via server_info().
	 *
	 * @var SystemInfo|null
	 */
	private $server_info = null;

	/**
	 * WordPress core's default footer text, captured early so it can be shown without hardcoding it.
	 *
	 * @var string
	 */
	protected static $wp_default_footer_text = '';

	/**
	 * Constructor
	 *
	 * @param bool $hooks Hook into wp-admin's footer; false only renders (html()).
	 */
	public function __construct( $hooks = true ) {

		// What White Label picked; every diagnostic until it has been saved.
		$this->options = (array) Settings::wordpress( 'admin_footer', array( 'ip_address', 'php_version', 'wp_version', 'memory_usage', 'memory_limit', 'memory_available' ) );

		if ( ! $hooks ) {
			return;
		}

		add_action( 'admin_menu', array( $this, 'footer_version_remove' ) );
		add_action( 'network_admin_menu', array( $this, 'footer_version_remove' ) );
		/** Admin Footer */
		add_filter( 'update_footer', array( $this, 'change_admin_footer' ), 10, 3 );
		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_styles' ) );

		// Capture core's footer text first, to show it when "Show Footer Credit" is off.
		add_filter( 'admin_footer_text', array( $this, 'capture_wp_default_footer_text' ), 1 );

		add_filter( 'admin_footer_text', '__return_false', 999 );
		add_filter( 'update_footer', '__return_false', 999 );
	}

	/**
	 * Server readings, built only when a diagnostic is actually rendered.
	 *
	 * @return SystemInfo
	 */
	private function server_info() {
		if ( null === $this->server_info ) {
			$this->server_info = new SystemInfo();
		}

		return $this->server_info;
	}

	/**
	 * Footer styles. Enqueued wherever this class renders the footer.
	 *
	 * @return void
	 */
	public function enqueue_styles() {
		wp_enqueue_style( 'pxlbsadminify-footer', PXLBSADMINIFY_ASSETS . 'admin/css/adminify-footer' . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
	}

	/**
	 * Capture the default admin footer text WordPress passes into the
	 * admin_footer_text filter, then return it unchanged.
	 *
	 * @param string $text
	 * @return string
	 */
	public function capture_wp_default_footer_text( $text ) {
		if ( is_string( $text ) && '' !== $text ) {
			self::$wp_default_footer_text = $text;
		}
		return $text;
	}



	// function footer_get_options()
	// {
	// $objects = isset($this->options) && is_array($this->options) ? $this->options : [];
	// return $objects;
	// }

	public function footer_version_remove() {
		remove_filter( 'update_footer', 'core_update_footer' );
	}

	/**
	 * The "Developed by / Powered by" credit, shown when the credit is on and no footer text is set.
	 * Uses the white label name when one is set.
	 *
	 * @return string
	 */
	public static function get_default_footer_credit() {
		$name = (string) Settings::adminify( 'plugin_name', '' );
		$url  = (string) Settings::adminify( 'plugin_url', '' );

		if ( '' === $name ) {
			$name = Utils::get_pro_label();
			$url  = NavigationHelper::HOME_URL;
		}

		$developer = '' !== $url
			? sprintf( '<a href="%s" target="_blank">%s</a>', esc_url( $url ), esc_html( $name ) )
			: esc_html( $name );

		return sprintf(
			/* translators: 1: plugin or agency name, linked when a URL is set, 2: WordPress.org URL */
			__( '<p>Developed by %1$s</p> <p>Powered by <a target="_blank" href="%2$s">WordPress</a></p>', 'adminify' ),
			$developer,
			esc_url( 'https://wordpress.org/' )
		);
	}

	/** Footer Credits */
	public function footer_credits() {
		?>
		<div class="adminify-copyright">
			<?php echo wp_kses_post( self::get_default_footer_credit() ); ?>
		</div>
		<?php
	}


	public function change_admin_footer_text() {
		// Attribution is opt-in: without "Show Footer Credit", show WordPress's own footer text.
		$show_credit = ! empty( Settings::wordpress( 'footer_credit' ) );
		if ( ! $show_credit ) {
			$wp_default = self::$wp_default_footer_text;
			if ( '' === $wp_default ) {
				return;
			}
			?>
			<div class="adminify-footer-left">
				<?php echo wp_kses_post( $wp_default ); ?>
			</div>
			<?php
			return;
		}

		$footer_text = (string) Settings::wordpress( 'footer_text', '' );
		if ( '' !== trim( $footer_text ) ) {
			?>
			<div class="adminify-footer-left">
				<?php echo wp_kses_post( $footer_text ); ?>
			</div>
			<?php
			return;
		}

		// Change the content of the left admin footer text.
		apply_filters( 'pxlbsadminify_footer_credits', $this->footer_credits() );
	}



	/**
	 * IP Address
	 */
	public function ip_address() {

		?>
		<div class="adminify-system-info">
			<?php
			if ( is_rtl() ) {
				printf(
					wp_kses_post( '<span>%2$s</span><span>%1$s</span>' ),
					esc_html__( 'IP: ', 'adminify' ),
					esc_html( $this->server_info()->ip_address() )
				);
			} else {
				printf(
					wp_kses_post( '<span>%1$s</span><span>%2$s</span>' ),
					esc_html__( 'IP: ', 'adminify' ),
					esc_html( $this->server_info()->ip_address() )
				);
			}
			?>
		</div>
		<?php
	}


	/**
	 * PHP Version
	 */
	public function php_version() {

		?>
		<div class="adminify-system-info">
			<?php
			if ( is_rtl() ) {
				printf(
					'<span>%2$s</span><span>%1$s</span>',
					esc_html__( 'PHP: ', 'adminify' ),
					esc_html( PHP_VERSION )
				);
			} else {
				printf(
					'<span>%1$s</span><span>%2$s</span>',
					esc_html__( 'PHP: ', 'adminify' ),
					esc_html( PHP_VERSION )
				);
			}
			?>
		</div>
		<?php
	}

	/**
	 * WordPress Version
	 */
	public function default_wp_version() {

		?>
		<div class="adminify-system-info">
			<?php
			if ( is_rtl() ) {
				printf(
					'<span>%2$s</span><span>%1$s</span>',
					esc_html__( 'WordPress: v', 'adminify' ),
					esc_html( get_bloginfo( 'version' ) )
				);
			} else {
				printf(
					'<span>%1$s</span><span>%2$s</span>',
					esc_html__( 'WordPress: v', 'adminify' ),
					esc_html( get_bloginfo( 'version' ) )
				);
			}
			?>
		</div>
		<?php
	}

	/**
	 * Memory Usage
	 */
	public function memory_usage() {
		$memory                  = $this->server_info()->memory();
		$memory_limit            = $this->memory_size( $memory['limit'] );
		$memory_usage_format     = size_format( $memory['used'] );
		$memory_usage_percentage = (int) $memory['percent'];

		if ( $memory_usage_percentage <= 65 ) {
			$memory_status = '#00BA88';
		} elseif ( $memory_usage_percentage < 85 ) {
			$memory_status = '#ffe08a';
		} else {
			$memory_status = '#f14668';
		}
		?>
		<div class="adminify-system-info">
			<?php
			if ( is_rtl() ) {
				printf(
					wp_kses_post( '<span>%2$s of %3$s <span class="adminify-info-status" style="background:%4$s">%5$s</span></span><span>%1$s</span>' ),
					esc_html__( 'WP Memory Usage: ', 'adminify' ),
					esc_html( $memory_usage_format ),
					esc_html( $memory_limit ),
					esc_html( $memory_status ),
					esc_html( $memory_usage_percentage ) . '%'
				);
			} else {
				printf(
					wp_kses_post( '<span>%1$s</span><span>%2$s of %3$s <span class="adminify-info-status" style="background:%4$s">%5$s</span></span>' ),
					esc_html__( 'WP Memory Usage: ', 'adminify' ),
					esc_html( $memory_usage_format ),
					esc_html( $memory_limit ),
					esc_html( $memory_status ),
					esc_html( $memory_usage_percentage ) . '%'
				);
			}
			?>
		</div>
		<?php
	}

	/**
	 * A memory size for the footer; null is no limit.
	 *
	 * @param int|null $bytes Bytes.
	 * @return string
	 */
	private function memory_size( $bytes ) {
		return null === $bytes ? __( 'Unlimited', 'adminify' ) : (string) size_format( $bytes );
	}

	/**
	 * Memory Limit
	 */
	public function memory_limit() {
		$memory_limit = $this->memory_size( $this->server_info()->memory()['limit'] );
		?>

		<div class="adminify-system-info">
			<?php
			if ( is_rtl() ) {
				printf(
					'<span>%2$s</span><span>%1$s</span>',
					esc_html__( 'WP Memory Limit: ', 'adminify' ),
					esc_html( $memory_limit )
				);
			} else {
				printf(
					'<span>%1$s</span><span>%2$s</span>',
					esc_html__( 'WP Memory Limit: ', 'adminify' ),
					esc_html( $memory_limit )
				);
			}
			?>
		</div>
		<?php
	}


	/**
	 * Memory Limit
	 */
	public function memory_available() {
		$memory           = $this->server_info()->memory();
		$memory_available = $this->memory_size( null === $memory['limit'] ? null : max( 0, $memory['limit'] - $memory['used'] ) );
		?>

		<div class="adminify-system-info">
			<?php
			if ( is_rtl() ) {
				printf(
					'<span>%2$s</span><span>%1$s</span>',
					esc_html__( 'WP Memory Available: ', 'adminify' ),
					esc_html( $memory_available )
				);
			} else {
				printf(
					'<span>%1$s</span><span>%2$s</span>',
					esc_html__( 'WP Memory Available: ', 'adminify' ),
					esc_html( $memory_available )
				);
			}
			?>
		</div>
		<?php
	}


	/**
	 * The footer a screen prints, for UI Builder's canvas, where admin_footer_text never runs.
	 *
	 * @return string
	 */
	public static function html() {
		if ( '' === self::$wp_default_footer_text ) {
			// Core's own string and domain, so it reads as a real screen's, translated.
			/* translators: %s: https://wordpress.org/ */
			$thanks                       = __( 'Thank you for creating with <a href="%s">WordPress</a>.', 'default' ); // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
			self::$wp_default_footer_text = '<span id="footer-thankyou">' . sprintf( $thanks, esc_url( __( 'https://wordpress.org/', 'default' ) ) ) . '</span>'; // phpcs:ignore WordPress.WP.I18n.TextDomainMismatch
		}

		ob_start();
		( new self( false ) )->change_admin_footer( '' );

		return (string) ob_get_clean();
	}

	/** Admin Footer Text **/
	public function change_admin_footer( $footer_text ) {

		?>

		<div class="adminify--footer">
			<?php
			$this->change_admin_footer_text();
			if ( ! empty( $this->options ) ) {
				?>

				<div class="adminify-footer-right">
					<div class="adminify-system-info-col">
						<?php
						if ( in_array( 'ip_address', $this->options ) ) {
							$this->ip_address();
						}

						if ( in_array( 'php_version', $this->options ) ) {
							$this->php_version();
						}

						if ( in_array( 'wp_version', $this->options ) ) {
							$this->default_wp_version();
						}
						?>
					</div>
					<div class="adminify-system-info-col">
						<?php
						if ( in_array( 'memory_usage', $this->options ) ) {
							$this->memory_usage();
						}

						if ( in_array( 'memory_limit', $this->options ) ) {
							$this->memory_limit();
						}

						if ( in_array( 'memory_available', $this->options ) ) {
							$this->memory_available();
						}
						?>
					</div>
				</div>
				<?php
				return $footer_text;
			}
			?>
		</div>
		<?php
		// Nothing, return blank
		return '';
	}
}
