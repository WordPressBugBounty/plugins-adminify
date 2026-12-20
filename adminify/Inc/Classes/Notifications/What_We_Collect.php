<?php
/**
 * Opt-in notice for usage data collection.
 *
 * @package PXLBSAdminify\Inc\Classes\Notifications
 * @since 3.2.0
 */

namespace PXLBSAdminify\Inc\Classes\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use PXLBSAdminify\Inc\Classes\Notifications\Base\User_Data;
use PXLBSAdminify\Inc\Classes\Notifications\Model\Notice;
use PXLBSAdminify\Inc\Helpers\NavigationHelper;

if ( ! class_exists( 'What_We_Collect' ) ) {
	/**
	 * Class for what we collect
	 *
	 * Jewel Theme <support@jeweltheme.com>
	 */
	class What_We_Collect extends Notice {



		use User_Data;

		public $color = 'warning';

		/**
		 * Constructor method
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function __construct() {
			parent::__construct();
			add_action( 'wp_ajax_pxlbsadminify_allow_collect', array( $this, 'pxlbsadminify_allow_collect' ) );
		}

		/**
		 * Allow collect data
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function pxlbsadminify_allow_collect() {
			check_ajax_referer( 'pxlbsadminify_allow_collect_nonce' );

			// Opting in to share diagnostic data is site-wide consent, so administrators only.
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'mess' => __( 'You are not allowed to perform this action.', 'adminify' ) ), 403 );
			}

			$this->pxlbsadminify_collect_ajax_data();
		}


		public function pxlbsadminify_collect_ajax_data() {

			if ( ! empty( get_option( 'pxlbsadminify_what_we_collect' ) ) ) {
				return;
			}

			$email = get_bloginfo( 'admin_email' );

			$author_obj = get_user_by( 'email', $email );
			$user_id    = $author_obj->ID;
			$full_name  = $author_obj->display_name;

			$response = $this->get_collect_data(
				$user_id,
				array(
					'first_name' => $full_name,
					'email'      => $email,
				)
			);

			update_option( 'pxlbsadminify_what_we_collect', 'yes' );
			return $response;
		}



		/**
		 * Title Content
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function set_title() {
			printf(
				'<h4>Wanna get some discount for %1$s? No Worries!! We got you!! give us your email we will send you the discount code?</h4>',
				esc_html__( 'Adminify', 'adminify' )
			);
		}

		/**
		 * Link for collect data
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function what_we_collect_link() {
			echo '<a href="!#" class="pxlbsadminify-wwc-link">' . esc_html__( 'what we collect', 'adminify' ) . '</a>';
		}

		/**
		 * Notice Content
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function notice_content() {
			?>
			<div class="pxlbsadminify-notice-review-box pxlbsadminify-wwc">
				<p>
					<?php
					echo wp_kses_post(
						sprintf(
						/* translators: %1$s: Plugin name */
							__( 'Want to help make <strong>%1$s</strong> even more awesome? Allow %1$s to collect non-sensitive diagnostic data and usage information.', 'adminify' ),
							esc_html( __( 'Adminify', 'adminify' ) )
						)
					);
					?>
					(<?php $this->what_we_collect_link(); ?>)</p>
				<div class="pxlbsadminify-wwc-content" style="display:none">
					<?php
					echo wp_kses_post(
						sprintf(
						/* translators: %1$s: Privacy Policy page URL */
							__( 'Server environment details (php, mysql, server, WordPress versions), Number of users in your site, Site language, Number of active and inactive plugins, Local or Production Site, IP Address, Site name and url, Your name and email address etc. No sensitive data is tracked. Learn more about our <a href="%1$s" target="_blank">Privacy Policy</a>, how we handle and collects your data.', 'adminify' ),
							esc_url( NavigationHelper::PRIVACY_URL )
						)
					);
					?>
				</div>
			</div>

			<?php
		}

		/**
		 * Plugin rate url
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function plugin_rate_url() {
			return '#';
		}

		/**
		 * Footer Content
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function footer_content() {
			?>
			<a class="button button-primary allow-button" href="<?php echo esc_url( $this->plugin_rate_url() ); ?>" rel="nofollow" target="_blank">
				<?php echo esc_html__( 'Allow', 'adminify' ); ?>
			</a>
			<a class="button button-secondary button-reject pxlbsadminify-notice-dismiss" href="#" rel="nofollow">
				<?php echo esc_html__( 'No Thanks', 'adminify' ); ?>
			</a>
			<?php
		}

		/**
		 * Intervals
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function intervals() {
			return array( 0, 7, 10, 15, 20, 15, 25, 30 );
		}

		/**
		 * Core Script
		 *
		 * @param [type] $trigger_time .
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function core_script( $trigger_time ) {
			parent::core_script( $trigger_time );
			?>

			<script>
				jQuery('body').on('click', '.pxlbsadminify-notice-what_we_collect .pxlbsadminify-wwc-link', function(e) {
					e.preventDefault();
					if (jQuery(this).hasClass('show')) {
						jQuery(this).removeClass("show");
						jQuery('.pxlbsadminify-wwc-content').stop().slideUp(200);
					} else {
						jQuery(this).addClass("show");
						jQuery('.pxlbsadminify-wwc-content').stop().slideDown(200);
					}
				});

				jQuery('body').on('click', '.pxlbsadminify-notice-what_we_collect .allow-button, .pxlbsadminify-notice-what_we_collect .pxlbsadminify-notice-dismiss', function(e) {

					e.preventDefault();

					let noticeWrapper = jQuery(this).closest('.notice-pxlbsadminify');

					noticeWrapper.css('opacity', '0.4').find('button').prop('disabled', true);

					jQuery.ajax({
							url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
							method: 'POST',
							crossDomain: true,
							data: {
								action: 'pxlbsadminify_allow_collect',
								_wpnonce: '<?php echo esc_js( wp_create_nonce( 'pxlbsadminify_allow_collect_nonce' ) ); ?>',
							}
						})
						.done(function(response) {
							noticeWrapper.children(':not(.notice-dismiss)').hide().end().append('<p class="pxlbsadminify--notice-message"><strong>' + response.data + '</strong></p>');
							let subsTimeout = setTimeout(function() {
								pxlbsadminify_notice_action(null, noticeWrapper.children(), 'disable');
								clearTimeout(subsTimeout);
							}, 1500);
						})
						.always(function() {
							noticeWrapper.css('opacity', '1').find('button').prop('disabled', false);
						})

				});
			</script>

			<?php
		}
	}
}
