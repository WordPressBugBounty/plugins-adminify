<?php
/**
 * Loads the notifications and handles their actions.
 *
 * @package PXLBSAdminify\Inc\Classes\Notifications
 * @since 3.2.0
 */

namespace PXLBSAdminify\Inc\Classes\Notifications;

use PXLBSAdminify\Inc\Classes\Notifications\Base\Date;
use PXLBSAdminify\Inc\Classes\Pro_Upgrade;
use PXLBSAdminify\Inc\Helpers\Utils;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notification Class
 *
 * Jewel Theme <support@jeweltheme.com>
 */
class Notifications {

	use Date;

	public $manager;

	public $conflict_days = 5;

	public $slug;

	/**
	 * Construction method
	 */
	public function __construct() {
		$this->manager = new Manager();

		$this->slug = Utils::slug_cleanup();

		add_action( 'admin_print_scripts', array( $this, 'init_notifications' ), 99999999 );

		add_action( 'pxlbsadminify_display_notice', array( $this, 'display_notice' ), 10, 2 );
		add_action( 'pxlbsadminify_display_popup', array( $this, 'display_popup' ), 10, 2 );

		add_action( 'wp_ajax_pxlbsadminify_notification_action', array( $this, 'pxlbsadminify_notification_action' ) );
	}

	/**
	 * Notification Action
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function pxlbsadminify_notification_action() {
		check_ajax_referer( 'pxlbsadminify_notification_nonce' );

		// Security check - only administrators can manage notifications
		if ( ! current_user_can( 'manage_options' ) ) {
			wp_send_json_error( array( 'message' => __( 'You do not have permission to perform this action.', 'adminify' ) ) );
		}

		$action_type       = ! empty( $_REQUEST['action_type'] ) ? sanitize_key( $_REQUEST['action_type'] ) : '';
		$notification_type = ! empty( $_REQUEST['notification_type'] ) ? sanitize_key( $_REQUEST['notification_type'] ) : '';
		$trigger_time      = ! empty( $_REQUEST['trigger_time'] ) ? sanitize_text_field( wp_unslash( $_REQUEST['trigger_time'] ) ) : '';

		$exec_notifications = $this->manager->get_exec_notifications( $trigger_time, $notification_type );

		// No Executable Notifications found .
		if ( empty( $exec_notifications ) ) {
			die( 0 );
		}

		$count = 0;

		foreach ( $exec_notifications as $index => $notification ) {
			if ( 0 === $index ) {
				if ( 'disable' === $action_type ) {
					$notification->is_active = false;
				}
				$notification->fire( $trigger_time, $notification_type )->save();
			} else {
				++$count;
				$notification->maybe_delay( $this->date_increment( $trigger_time, $this->conflict_days * $count ) )->save();
			}
		}

		die( 0 );
	}


	/**
	 * Notification Setup
	 *
	 * @param [type] $type .
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function setup_notifications_by_type( $type ) {
		// $trigger_time should be today .
		$trigger_time = $this->current_time();

		// Block if necessary .
		$notification_last_fired = get_option( "pxlbsadminify_{$type}_last_interact" );

		if ( $notification_last_fired ) {
			$notification_enable_date = $this->date_increment( $notification_last_fired, $this->conflict_days );

			if ( $this->date_is_prev( $trigger_time, $notification_enable_date ) ) {
				return;
			}
		}

		// Get Executable Notifications .
		$exec_notifications = $this->manager->get_exec_notifications( $trigger_time, $type );

		// No Executable Notifications found .
		if ( empty( $exec_notifications ) ) {
			return;
		}

		$notification = $exec_notifications[0];

		do_action( "pxlbsadminify_display_{$type}", $notification, $trigger_time );
	}

	/**
	 * Notification initialization
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function init_notifications() {
		add_action( 'admin_notices', array( $this, 'setup_notifications' ) );
		add_action( 'network_admin_notices', array( $this, 'setup_notifications' ) );
	}


	/**
	 * Notification setup
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function setup_notifications() {
		$this->setup_notifications_by_type( 'notice' );
		$this->setup_notifications_by_type( 'popup' );
	}



	/**
	 * Display notice
	 *
	 * @param [type] $notice .
	 * @param [type] $trigger_time .
	 *
	 * @return void
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function display_notice( $notice, $trigger_time ) {
		$notice->notice_header();
		$notice->notice_content();
		$notice->notice_footer();

		$notice->core_script( $trigger_time );
	}

	/**
	 * Display Popup
	 *
	 * @param [type] $popup .
	 * @param [type] $trigger_time .
	 *
	 * @return void
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function display_popup( $popup, $trigger_time ) {
		// Only those who can dismiss it, and who get its assets.
		if ( ! current_user_can( 'manage_options' ) ) {
			return '';
		}

		// Premium users only see a campaign flagged "Show For Premium".
		if ( jltwp_adminify()->can_use_premium_code() && ! wp_validate_boolean( $popup->get_content( 'show_for_premium' ) ) ) {
			return '';
		}

		// Classic settings screen or the dashboard. The v5 panel is kept clear of
		// promos and notices.
		$screen = get_current_screen();
		if ( ! $screen || ( 'dashboard' !== $screen->id && false === strpos( $screen->id, 'wp-adminify-settings-old' ) ) ) {
			return;
		}

		$image_url = $popup->get_content( 'image_url' );

		?>

		<div class="pxlbsadminify-popup" id="pxlbsadminify-popup" data-plugin="<?php echo esc_attr( $this->slug ); ?>" tabindex="1">

			<div class="pxlbsadminify-popup-overlay"></div>

			<div class="pxlbsadminify-popup-modal" style="background-image: url('<?php echo esc_url( $image_url ); ?>'); --pxlbsadminify-popup-color: <?php echo esc_attr( $popup->get_content( 'btn_color' ) ); ?>;">

				<!-- close  -->
				<div class="pxlbsadminify-popup-modal-close popup-dismiss">×</div>

				<!-- content section  -->
				<div class="pxlbsadminify-popup-modal-footer">

					<!-- countdown  -->
					<div class="pxlbsadminify-popup-countdown" data-seconds="<?php echo esc_attr( Pro_Upgrade::seconds_left( $popup->get_content( 'end_date' ) ) ); ?>" style="display: none;">
						<span class="pxlbsadminify-popup-countdown-text"><?php echo esc_html__( 'Deal Ends In', 'adminify' ); ?></span>
						<div class="pxlbsadminify-popup-countdown-time">
							<div>
								<span data-counter="days">00</span>
								<span><?php echo esc_html__( 'Days', 'adminify' ); ?></span>
							</div>
							<span>:</span>
							<div>
								<span data-counter="hours">00</span>
								<span><?php echo esc_html__( 'Hours', 'adminify' ); ?></span>
							</div>
							<span>:</span>
							<div>
								<span data-counter="minutes">00</span>
								<span><?php echo esc_html__( 'Minutes', 'adminify' ); ?></span>
							</div>
							<span>:</span>
							<div>
								<span data-counter="seconds">00</span>
								<span><?php echo esc_html__( 'Seconds', 'adminify' ); ?></span>
							</div>
						</div>
					</div>

					<!-- button  -->
					<a class="pxlbsadminify-popup-button" style="color: #fff !important" target="_blank" href="<?php echo esc_url( $popup->get_content( 'button_url' ) ); ?>">
						<?php
						if ( jltwp_adminify()->can_use_premium_code() ) {
							echo esc_html__( 'Upgrade Now', 'adminify' );
						} else {
							echo esc_html( $popup->get_content( 'button_text' ) );
						}
						?>
					</a>
				</div>
			</div>
		</div>

		<script>
			function pxlbsadminify_popup_action(evt, $this, $action_type) {

				evt.preventDefault();

				$this.closest('.pxlbsadminify-popup').fadeOut(200);

				jQuery.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
					action: 'pxlbsadminify_notification_action',
					_wpnonce: '<?php echo esc_js( wp_create_nonce( 'pxlbsadminify_notification_nonce' ) ); ?>',
					action_type: $action_type,
					notification_type: 'popup',
					trigger_time: '<?php echo esc_attr( $trigger_time ); ?>'
				});
			}

			// Notice Dismiss
			jQuery('body').on('click', '.pxlbsadminify-popup .popup-dismiss', function(evt) {
				pxlbsadminify_popup_action(evt, jQuery(this), 'dismiss');
			});

			// Notice Disable
			jQuery('body').on('click', '.pxlbsadminify-popup .popup-disable', function(evt) {
				pxlbsadminify_popup_action(evt, jQuery(this), 'disable');
			});
		</script>

		<?php
	}
}
