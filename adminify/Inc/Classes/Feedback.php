<?php
/**
 * Deactivation feedback survey.
 *
 * @package PXLBSAdminify\Inc\Classes
 * @since 3.2.0
 */

namespace PXLBSAdminify\Inc\Classes;

use PXLBSAdminify\Inc\Classes\Notifications\Base\User_Data;
use PXLBSAdminify\Inc\Helpers\Utils;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Feedback
 *
 * @author Pixar Labs <support@pixarlabs.com>
 */
class Feedback {

	use User_Data;

	/**
	 * Construct Method
	 *
	 * @return void
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	public function __construct() {
		add_action( 'admin_enqueue_scripts', array( $this, 'admin_suvery_scripts' ) );
		add_action( 'admin_footer', array( $this, 'deactivation_footer' ) );
		add_action( 'wp_ajax_pxlbsadminify_deactivation_survey', array( $this, 'deactivation_survey' ) );
	}


	public function proceed() {

		global $current_screen;
		if (
			isset( $current_screen->parent_file )
			&& 'plugins.php' == $current_screen->parent_file
			&& isset( $current_screen->id )
			&& 'plugins' == $current_screen->id
		) {
			return true;
		}
		return false;
	}

	public function admin_suvery_scripts( $handle ) {
		if ( 'plugins.php' === $handle ) {
			wp_enqueue_style( 'pxlbsadminify-survey', PXLBSADMINIFY_ASSETS . 'admin/css/plugin-survey' . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
		}
	}

	/**
	 * Deactivation Survey
	 */
	public function deactivation_survey() {
		check_ajax_referer( 'pxlbsadminify_deactivation_survey_nonce' );

		// Only users who can deactivate plugins may submit the deactivation survey.
		if ( ! current_user_can( 'deactivate_plugins' ) ) {
			wp_send_json_error( array( 'mess' => __( 'You are not allowed to perform this action.', 'adminify' ) ), 403 );
		}

		$deactivation_reason = ! empty( $_POST['deactivation_reason'] ) ? sanitize_text_field( wp_unslash( $_POST['deactivation_reason'] ) ) : '';

		if ( empty( $deactivation_reason ) ) {
			return;
		}

		$response = $this->get_collect_data(
			get_current_user_id(),
			array(
				'deactivation_reason' => $deactivation_reason,
			),
			false
		);

		return $response;
	}


	public function get_survey_questions() {

		return array(
			'no_longer_needed'               => array(
				'title'             => esc_html__( 'I no longer need the plugin', 'adminify' ),
				'input_placeholder' => '',
			),
			'found_a_better_plugin'          => array(
				'title'             => esc_html__( 'I found a better plugin', 'adminify' ),
				'input_placeholder' => esc_html__( 'Please share which plugin', 'adminify' ),
			),
			'couldnt_get_the_plugin_to_work' => array(
				'title'             => esc_html__( 'I couldn\'t get the plugin to work', 'adminify' ),
				'input_placeholder' => '',
			),
			'temporary_deactivation'         => array(
				'title'             => esc_html__( 'It\'s a temporary deactivation', 'adminify' ),
				'input_placeholder' => '',
			),
			'pxlbsadminify_pro'              => array(
				/* translators: %1$s: Plugin name */
				'title'             => sprintf( esc_html__( 'I have %1$s Pro', 'adminify' ), PXLBSADMINIFY ),
				'input_placeholder' => '',
				/* translators: %1$s: Plugin name */
				'alert'             => sprintf( esc_html__( 'Wait! Don\'t deactivate %1$s. You have to activate both %1$s and %1$s Pro in order for the plugin to work.', 'adminify' ), PXLBSADMINIFY ),
			),
			'need_better_design'             => array(
				'title'             => esc_html__( 'I need better design and presets', 'adminify' ),
				'input_placeholder' => esc_html__( 'Let us know your thoughts', 'adminify' ),
			),
			'other'                          => array(
				'title'             => esc_html__( 'Other', 'adminify' ),
				'input_placeholder' => esc_html__( 'Please share the reason', 'adminify' ),
			),
		);
	}


		/**
		 * Deactivation Footer
		 */
	public function deactivation_footer() {

		if ( ! $this->proceed() ) {
			return;
		}

		?>
		<div class="pxlbsadminify-deactivate-survey-overlay" id="pxlbsadminify-deactivate-survey-overlay"></div>
		<div class="pxlbsadminify-deactivate-survey-modal" id="pxlbsadminify-deactivate-survey-modal">
			<header>
				<div class="pxlbsadminify-deactivate-survey-header">
					<img src="<?php echo esc_url( PXLBSADMINIFY_ASSETS_IMAGE . 'mini-logo.svg' ); ?>" />
					<h3><?php echo wp_kses_post( wp_sprintf( '%1$s <strong>%2$s</strong>', PXLBSADMINIFY, __( '- Feedback', 'adminify' ) ) ); ?></h3>
				</div>
			</header>
			<div class="pxlbsadminify-deactivate-info">
			<?php echo esc_html( wp_sprintf( '%1$s %2$s', __( 'If you have a moment, please share why you are deactivating', 'adminify' ), PXLBSADMINIFY ) ); ?>
			</div>
			<div class="pxlbsadminify-deactivate-content-wrapper">
				<form action="#" class="pxlbsadminify-deactivate-form-wrapper">
				<?php foreach ( $this->get_survey_questions() as $reason_key => $reason ) { ?>
						<div class="pxlbsadminify-deactivate-input-wrapper">
							<input id="pxlbsadminify-deactivate-feedback-<?php echo esc_attr( $reason_key ); ?>" class="pxlbsadminify-deactivate-feedback-dialog-input" type="radio" name="reason_key" value="<?php echo esc_attr( $reason_key ); ?>">
							<label for="pxlbsadminify-deactivate-feedback-<?php echo esc_attr( $reason_key ); ?>" class="pxlbsadminify-deactivate-feedback-dialog-label"><?php echo esc_html( $reason['title'] ); ?></label>
							<?php if ( ! empty( $reason['input_placeholder'] ) ) : ?>
								<input class="pxlbsadminify-deactivate-feedback-text" type="text" name="reason_<?php echo esc_attr( $reason_key ); ?>" placeholder="<?php echo esc_attr( $reason['input_placeholder'] ); ?>" />
							<?php endif; ?>
						</div>
					<?php } ?>
					<div class="pxlbsadminify-deactivate-footer">
						<button id="pxlbsadminify-dialog-lightbox-submit" class="pxlbsadminify-dialog-lightbox-submit"><?php echo esc_html__( 'Submit &amp; Deactivate', 'adminify' ); ?></button>
						<button id="pxlbsadminify-dialog-lightbox-skip" class="pxlbsadminify-dialog-lightbox-skip"><?php echo esc_html__( 'Skip & Deactivate', 'adminify' ); ?></button>
					</div>
				</form>
			</div>
		</div>

		<script>
			var deactivate_url = '#';

			jQuery(document).on('click', '#deactivate-adminify', function(e) {
				e.preventDefault();
				deactivate_url = e.target.href;
				jQuery('#pxlbsadminify-deactivate-survey-overlay').addClass('pxlbsadminify-deactivate-survey-is-visible');
				jQuery('#pxlbsadminify-deactivate-survey-modal').addClass('pxlbsadminify-deactivate-survey-is-visible');
			});

			jQuery('#pxlbsadminify-dialog-lightbox-skip').on('click', function (e) {
				e.preventDefault();
				window.location.replace(deactivate_url);
			});


			jQuery(document).on('click', '#pxlbsadminify-dialog-lightbox-submit', async function(e) {
				e.preventDefault();

				jQuery('#pxlbsadminify-dialog-lightbox-submit').addClass('pxlbsadminify-loading');

				var $dialogModal = jQuery('.pxlbsadminify-deactivate-input-wrapper'),
					radioSelector = '.pxlbsadminify-deactivate-feedback-dialog-input';
				$dialogModal.find(radioSelector).on('change', function () {
					$dialogModal.attr('data-feedback-selected', jQuery(this).val());
				});
				$dialogModal.find(radioSelector + ':checked').trigger('change');


				// Reasons for deactivation
				var deactivation_reason = '';
				var reasonData = jQuery('.pxlbsadminify-deactivate-form-wrapper').serializeArray();

				jQuery.each(reasonData, function (reason_index, reason_value) {
					if ('reason_key' == reason_value.name && reason_value.value != '') {
						const reason_input_id = '#pxlbsadminify-deactivate-feedback-' + reason_value.value,
							reason_title = jQuery(reason_input_id).siblings('label').text(),
							reason_placeholder_input = jQuery(reason_input_id).siblings('input').val(),
							format_title_with_key = reason_value.value + ' - '  + reason_placeholder_input,
							format_title = reason_title + ' - '  + reason_placeholder_input;

						deactivation_reason = reason_value.value;

						if ('found_a_better_plugin' == reason_value.value ) {
							deactivation_reason = format_title_with_key;
						}

						if ('need_better_design' == reason_value.value ) {
							deactivation_reason = format_title_with_key;
						}

						if ('other' == reason_value.value) {
							deactivation_reason = format_title_with_key;
						}
					}
				});

				await jQuery.ajax({
						url: '<?php echo esc_url( admin_url( 'admin-ajax.php' ) ); ?>',
						method: 'POST',
						// crossDomain: true,
						async: true,
						// dataType: 'jsonp',
						data: {
							action: 'pxlbsadminify_deactivation_survey',
							_wpnonce: '<?php echo esc_js( wp_create_nonce( 'pxlbsadminify_deactivation_survey_nonce' ) ); ?>',
							deactivation_reason: deactivation_reason
						},
						success:function(response){
							window.location.replace(deactivate_url);
						}
				});
				return true;
			});

			jQuery('#pxlbsadminify-deactivate-survey-overlay').on('click', function () {
				jQuery('#pxlbsadminify-deactivate-survey-overlay').removeClass('pxlbsadminify-deactivate-survey-is-visible');
				jQuery('#pxlbsadminify-deactivate-survey-modal').removeClass('pxlbsadminify-deactivate-survey-is-visible');
			});
		</script>
		<?php
	}
}
