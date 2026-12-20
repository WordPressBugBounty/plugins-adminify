<?php
/**
 * Newsletter subscribe notice.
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

if ( ! class_exists( 'Subscribe' ) ) {
	/**
	 * Subscribe Class
	 *
	 * Jewel Theme <support@jeweltheme.com>
	 */
	class Subscribe extends Notice {

		use User_Data;

		public $color = 'warning';

		/**
		 * Construct method
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function __construct() {
			parent::__construct();
			add_action( 'wp_ajax_pxlbsadminify_subscribe', array( $this, 'pxlbsadminify_subscribe' ) );
		}

		/**
		 * Subscribe method
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function pxlbsadminify_subscribe() {
			check_ajax_referer( 'pxlbsadminify_subscribe_nonce' );

			// Subscribing the site contact email to a third-party list is
			// a site-wide action and must only be performed by an admin.
			if ( ! current_user_can( 'manage_options' ) ) {
				wp_send_json_error( array( 'mess' => __( 'You are not allowed to perform this action.', 'adminify' ) ), 403 );
			}

			$name  = ! empty( $_POST['name'] ) ? sanitize_text_field( wp_unslash( $_POST['name'] ) ) : '';
			$email = ! empty( $_POST['email'] ) ? sanitize_email( wp_unslash( $_POST['email'] ) ) : '';

			if ( ! is_email( $email ) ) {
				$email = get_bloginfo( 'admin_email' );
			}

			$author_obj = get_user_by( 'email', get_bloginfo( 'admin_email' ) );
			$user_id    = $author_obj->ID;

			// First Name & Last name .
			if ( ! empty( $name ) ) {
				$full_name = $name;
			} else {
				$full_name = $author_obj->display_name;
			}

			$response = $this->get_collect_data(
				$user_id,
				array(
					'first_name' => $full_name,
					'email'      => $email,
				),
				false
			);

			if ( ! is_wp_error( $response ) && 200 === $response['response']['code'] && 'OK' === $response['response']['message'] ) {
				wp_send_json_success( 'Thanks for Subscribe!' );
			} else {
				wp_send_json_error( "Couldn't Subscribe" );
			}
		}

		/**
		 * Notice Header
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function notice_header() {
			return '';
		}

		/**
		 * Notice footer
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function notice_footer() {
			return '';
		}

		/**
		 * Set Title
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function set_title() {
			printf(
				'<h4>Wanna get some discount for %1$s? No Worries!! We got you!! Enter your email, we will send you the discount code?</h4>',
				esc_html__( 'Adminify', 'adminify' )
			);
		}

		/**
		 * Notice Content
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function notice_content() {
			$userdata = \wp_get_current_user();
			?>
			<style>
				/* Logo, title and form on one line; they wrap only when the screen is too narrow. */
				.pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?> {
					display: flex;
					align-items: center;
					gap: 14px;
					padding: 10px 40px 10px 12px;
				}
				.pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?> > img {
					flex-shrink: 0;
					width: 36px;
					height: 36px;
				}
				.pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?> .pxlbsadminify-subscribe-content {
					display: flex;
					flex-wrap: wrap;
					align-items: center;
					gap: 10px 16px;
				}
				.pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?> .pxlbsadminify-subscribe-content h4 {
					margin: 0;
				}
				.pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?> .pxlbsadminify-subscribe-content form {
					display: flex;
					align-items: center;
					gap: 10px;
					margin: 0;
				}
			</style>
			<div class="notice notice-pxlbsadminify is-dismissible notice-plugin-review notice-<?php echo esc_attr( $this->color ); ?> pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?>">
				<button type="button" class="notice-dismiss pxlbsadminify-notice-dismiss"></button>
				<img width="36" height="36" src="<?php echo esc_url( PXLBSADMINIFY_ASSETS_IMAGE . 'mini-logo.svg' ); ?>" alt="<?php esc_attr_e( 'Logo', 'adminify' ); ?>">
				<div class="pxlbsadminify-subscribe-content">
					<?php $this->set_title(); ?>
					<form>
						<div class="pxlbsadminify-plugin-subscribe-input">
							<input type="text" id="name" name="name" placeholder="Name" value="<?php echo esc_attr( $userdata->display_name ); ?>">
						</div>
						<div class="pxlbsadminify-plugin-subscribe-input">
							<input type="text" id="email" name="email" placeholder="Email" value="<?php echo esc_attr( $userdata->user_email ); ?>">
						</div>
						<button type="submit" class="button button-primary pxlbsadminify-subscribe-btn"><?php esc_html_e( 'Get Discount', 'adminify' ); ?></button>
					</form>
				</div>
			</div>
			<?php
		}

		/**
		 * Rate URL
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function plugin_rate_url() {
			return 'https://wordpress.org/plugins/' . PXLBSADMINIFY_SLUG;
		}

		/**
		 * Footer content
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function footer_content() {
			?>
			<a class="button button-primary rate-plugin-button" href="<?php echo esc_url( $this->plugin_rate_url() ); ?>" rel="nofollow" target="_blank">
				<?php echo esc_html__( 'Rate Now', 'adminify' ); ?>
			</a>
			<a class="button notice-review-btn review-later pxlbsadminify-notice-dismiss" href="#" rel="nofollow">
				<?php echo esc_html__( 'Later', 'adminify' ); ?>
			</a>
			<a class="button notice-review-btn review-done pxlbsadminify-notice-disable" href="#" rel="nofollow">
				<?php echo esc_html__( 'I already did', 'adminify' ); ?>
			</a>
			<?php
		}

		/**
		 * Intervals
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function intervals() {
			return array( 5, 4, 10, 20, 15, 25, 30, 40, 60, 90, 150 );
		}

		/**
		 * Core Script
		 *
		 * @param [type] $trigger_time .
		 *
		 * @return void
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function core_script( $trigger_time ) {
			parent::core_script( $trigger_time );
			?>

			<script>
				jQuery(document).on('submit', '.pxlbsadminify-notice-subscribe .pxlbsadminify-subscribe-content form', function(e) {

					e.preventDefault();

					let form = jQuery(this);
					let name = form.find('input[name=name]').val();
					let email = form.find('input[name=email]').val();
					let formWrapper = form.closest('.pxlbsadminify-subscribe-content');

					formWrapper.css('opacity', '0.4').find('button').prop('disabled', true);

					jQuery.ajax({
							url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
							method: 'POST',
							crossDomain: true,
							data: {
								action: 'pxlbsadminify_subscribe',
								_wpnonce: '<?php echo esc_js( wp_create_nonce( 'pxlbsadminify_subscribe_nonce' ) ); ?>',
								name: name,
								email: email,
							}
						})
						.done(function(response) {
							formWrapper.hide().after('<p class="pxlbsadminify--notice-message"><strong>' + response.data + '</strong><p>');
							let subsTimeout = setTimeout(function() {
								pxlbsadminify_notice_action(null, form, 'disable');
								clearTimeout(subsTimeout);
							}, 1500);
						})
						.always(function() {
							formWrapper.css('opacity', '1').find('button').prop('disabled', false);
						})

				});
			</script>

			<?php
		}
	}
}
