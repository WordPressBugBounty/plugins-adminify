<?php
/**
 * Base for admin notices.
 *
 * @package PXLBSAdminify\Inc\Classes\Notifications\Model
 * @since 3.2.0
 */

namespace PXLBSAdminify\Inc\Classes\Notifications\Model;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Notice Model for Notification
 *
 * Jewel Theme <support@jeweltheme.com>
 */
abstract class Notice extends Notification {


	public $type  = 'notice';
	public $color = 'error';

	/**
	 * Get Key
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	final public function get_key() {
		return 'pxlbsadminify_notice_' . $this->get_id();
	}

	/**
	 * Footer content
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function footer_content() {
		return '';
	}

	/**
	 * Notice Header
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function notice_header() {
		?>
		<div class="notice notice-pxlbsadminify is-dismissible notice-<?php echo esc_attr( $this->color ); ?> pxlbsadminify-notice-<?php echo esc_attr( $this->get_id() ); ?>">
			<button type="button" class="notice-dismiss pxlbsadminify-notice-dismiss"></button>
			<div class="notice-content-box">
		<?php
	}

	/**
	 * Notice Content
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function notice_content() {
	}

	/**
	 * Notice Footer
	 *
	 * @return void
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function notice_footer() {
		?>
			</div>
			<?php
			// Notices print their own escaped buttons; passing their null to wp_kses_post() was a
			// PHP 8.1 deprecation.
			$this->footer_content();
			?>
		</div>
		<?php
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
		?>
		<script>
			function pxlbsadminify_notice_action(evt, $this, action_type) {

				if (evt) evt.preventDefault();

				$this.closest('.notice-pxlbsadminify').slideUp(200);

				jQuery.post('<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>', {
					action: 'pxlbsadminify_notification_action',
					_wpnonce: '<?php echo esc_js( wp_create_nonce( 'pxlbsadminify_notification_nonce' ) ); ?>',
					action_type: action_type,
					notification_type: 'notice',
					trigger_time: '<?php echo esc_attr( $trigger_time ); ?>'
				});

			}

			// Notice Dismiss
			jQuery('body').on('click', '.notice-pxlbsadminify .pxlbsadminify-notice-dismiss', function(evt) {
				pxlbsadminify_notice_action(evt, jQuery(this), 'dismiss');
			});

			// Notice Disable
			jQuery('body').on('click', '.notice-pxlbsadminify .pxlbsadminify-notice-disable', function(evt) {
				pxlbsadminify_notice_action(evt, jQuery(this), 'disable');
			});
		</script>
		<?php
	}
}
