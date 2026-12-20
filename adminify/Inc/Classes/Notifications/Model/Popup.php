<?php
/**
 * Base for popup notifications.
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
 * Abstract class for Popup
 *
 * Jewel Theme <support@jeweltheme.com>
 */
abstract class Popup extends Notification {

	public $type = 'popup';

	/**
	 * Get Key
	 *
	 * @author Pixar Labs <support@pixarlabs.com>
	 */
	final public function get_key() {
		return 'pxlbsadminify_popup_' . $this->get_id();
	}
}
