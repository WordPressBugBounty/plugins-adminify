<?php
/**
 * Base class for widgets written as a class.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Constructing a subclass registers it, so `new My_Widget()` inside the register action is enough.
 * The type comes from $name; a container's render() may take a third `array $children` parameter.
 */
abstract class Widget {

	/**
	 * The widget type, `vendor/name`.
	 *
	 * @var string
	 */
	protected $name = '';

	/**
	 * Registers this widget.
	 */
	public function __construct() {
		Registry::instance()->register(
			(string) $this->name,
			array_merge(
				$this->definition(),
				array(
					'fields' => $this->fields(),
					'render' => array( $this, 'render' ),
				)
			)
		);
	}

	/**
	 * Title, category, icon and the other definition keys; see Registry.
	 * `fields` and `render` are supplied by this class.
	 *
	 * @return array<string, mixed>
	 */
	abstract public function definition(): array;

	/**
	 * The widget's settings fields; see FieldTypes.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public function fields(): array {
		return array();
	}

	/**
	 * The widget's HTML. Return it, escaped; never echo.
	 *
	 * @param array<string, mixed> $settings Sanitised settings, every field present.
	 * @param array<string, mixed> $ctx      theme_id, theme_version, frame, widget_id, span, user (WP_User), preview (bool).
	 * @return string
	 */
	abstract public function render( array $settings, array $ctx ): string;
}
