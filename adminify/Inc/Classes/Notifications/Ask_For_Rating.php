<?php
/**
 * Notice asking for a plugin rating.
 *
 * @package PXLBSAdminify\Inc\Classes\Notifications
 * @since 3.2.0
 */

namespace PXLBSAdminify\Inc\Classes\Notifications;

if ( ! defined( 'ABSPATH' ) ) {
	exit; // Exit if accessed directly.
}

use PXLBSAdminify\Inc\Classes\Notifications\Model\Notice;
use PXLBSAdminify\Inc\Helpers\NavigationHelper;

if ( ! class_exists( 'Ask_For_Rating' ) ) {
	/**
	 * Ask For Rating Class
	 *
	 * Jewel Theme <support@jeweltheme.com>
	 */
	class Ask_For_Rating extends Notice {

		/**
		 * Notice Content
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function notice_content() {
			printf(
				'<h2 style="margin:0">Enjoying %1$s?</h2><p>%2$s</p>',
				esc_html__( 'Adminify', 'adminify' ),
				wp_kses_post( __( 'A positive rating will keep us motivated to continue supporting and improving this free plugin, and will help spread its popularity.<br> Your help is greatly appreciated!', 'adminify' ) )
			);
		}

		/**
		 * Rate Plugin URL
		 *
		 * @author Pixar Labs <support@pixarlabs.com>
		 */
		public function plugin_rate_url() {
			return NavigationHelper::REVIEW_URL;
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
			<a class="button button-secondary notice-review-btn review-later pxlbsadminify-notice-dismiss" href="#" rel="nofollow">
				<?php echo esc_html__( 'Later', 'adminify' ); ?>
			</a>
			<a class="button button-secondary notice-review-btn review-done pxlbsadminify-notice-disable" href="#" rel="nofollow">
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
			return array( 7, 11, 15, 15, 10, 20, 25, 30 );
		}
	}
}
