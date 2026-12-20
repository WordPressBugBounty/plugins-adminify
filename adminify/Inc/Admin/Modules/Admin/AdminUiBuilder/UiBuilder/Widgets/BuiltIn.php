<?php
/**
 * Adminify's own widgets.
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
 * Registers the built-in widgets (in BuiltIn/) in library order, and holds their shared markup.
 */
final class BuiltIn {

	/**
	 * Hooked to `pxlbsadminify_module/admin/admin_ui_builder/register_widgets` at priority 5.
	 *
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		BuiltIn\Layout::register( $registry );
		// The order here is the order in the builder's library.
		BuiltIn\Site::register( $registry );
		BuiltIn\Premium::register( $registry );
		BuiltIn\Client::register( $registry );
		BuiltIn\Desktop::register( $registry );
		BuiltIn\Health::register( $registry );
		BuiltIn\Content::register( $registry );
		// Only when WooCommerce is running; see Woo::active().
		BuiltIn\Woo::register( $registry );
		// Last: WordPress's own Dashboard boxes, and whatever plugins added.
		WpDashboard::register( $registry );
	}

	/**
	 * A widget's root element.
	 *
	 * @param string $slug  The widget's name without the vendor: `welcome`.
	 * @param string $inner Inner HTML, already escaped.
	 * @param string $attrs Extra attributes, already escaped, with a leading space.
	 * @return string
	 */
	public static function wrap( string $slug, string $inner, string $attrs = '' ): string {
		return sprintf(
			'<div class="pxlbsadminify-widget pxlbsadminify-widget--%1$s"%2$s>%3$s</div>',
			esc_attr( $slug ),
			$attrs,
			$inner
		);
	}

	/**
	 * A widget's title, or nothing when it has none.
	 *
	 * @param string $title Title, unescaped.
	 * @return string
	 */
	public static function title( string $title ): string {
		return '' === $title ? '' : '<h3 class="pxlbsadminify-widget__title">' . esc_html( $title ) . '</h3>';
	}

	/**
	 * A Title as saved, or the widget's name when the two differ only in case: a Title saved
	 * with an earlier default ("System info") shows the name as it is now ("System Info").
	 *
	 * @param string $type  Widget type.
	 * @param string $title Title as saved.
	 * @return string
	 */
	public static function titled( string $type, string $title ): string {
		$widget = Registry::instance()->get( $type );
		$name   = $widget ? (string) $widget['title'] : '';

		return '' !== $name && mb_strtolower( $title ) === mb_strtolower( $name ) ? $name : $title;
	}

	/**
	 * A line of muted text: an empty state, or a hint.
	 *
	 * @param string $text Text, unescaped.
	 * @return string
	 */
	public static function note( string $text ): string {
		return '<p class="pxlbsadminify-widget__note">' . esc_html( $text ) . '</p>';
	}

	/**
	 * A widget's card, headed with its Title (an empty one is named by Renderer::headed()). The
	 * canvas's frame and a Dashboard box both name the widget themselves, so there it is left out.
	 *
	 * @param string               $slug     Widget name without the vendor.
	 * @param array<string, mixed> $settings Settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @param string               $body     Escaped markup.
	 * @return string
	 */
	public static function card( string $slug, array $settings, array $ctx, string $body ): string {
		$named = empty( $ctx['preview'] ) && empty( $ctx['in_box'] );
		$title = $named ? self::title( self::titled( 'adminify/' . $slug, trim( (string) ( $settings['title'] ?? '' ) ) ) ) : '';

		return self::wrap( $slug . ' pxlbsadminify-site', $title . $body );
	}

	/**
	 * @param string $label Label.
	 * @param string $value Value.
	 * @return string A row of a definition list.
	 */
	public static function row( string $label, string $value ): string {
		return '<div class="pxlbsadminify-site__row"><dt>' . esc_html( $label ) . '</dt><dd>' . esc_html( $value ) . '</dd></div>';
	}

	/**
	 * A Pro widget's render: its code is Pro's (Pro/Modules/Admin/AdminUiBuilder/Widgets), which answers the filter.
	 * Registered here all the same, so the library can show it locked.
	 *
	 * @param string $type Widget type.
	 * @return callable
	 */
	public static function pro( string $type ): callable {
		return static fn ( array $settings, array $ctx, array $children = array() ): string => (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/pro_widget', '', $type, $settings, $ctx, $children );
	}
}
