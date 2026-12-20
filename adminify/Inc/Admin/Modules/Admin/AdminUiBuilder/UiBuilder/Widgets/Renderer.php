<?php
/**
 * Renders widgets.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Shared\Pro;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Compiler;

/**
 * The one way a widget becomes HTML, for a frame and for the builder's preview.
 * node() hides what the user may not see, caches on request, and shows admins an error card on throw.
 */
final class Renderer {

	/**
	 * @var array<string, array<string, array<string, bool>>> allowed_html(), by type.
	 */
	private static $allowed = array();

	/**
	 * A frame's nodes as grid cells.
	 *
	 * @param array<int, array<string, mixed>> $nodes Nodes, as the compiled theme holds them.
	 * @param array<string, mixed>             $ctx   Render context.
	 * @return string
	 */
	public static function tree( array $nodes, array $ctx ): string {
		$html = '';

		foreach ( $nodes as $node ) {
			$inner = self::node( (array) $node, $ctx );
			if ( '' === $inner ) {
				continue;
			}

			$rows  = (int) ( $node['rows'] ?? 1 );
			$html .= sprintf(
				// data-span: dashboard-grid.css narrows it by the grid's own width.
				'<section class="pxlbsadminify-dashboard__cell%1$s" data-widget="%2$s" data-span="%3$d"%6$s style="grid-column: span %3$d%4$s">%5$s</section>',
				$rows > 1 ? ' pxlbsadminify-dashboard__cell--tall' : '',
				esc_attr( (string) ( $node['id'] ?? '' ) ),
				(int) ( $node['span'] ?? 12 ),
				$rows > 1 ? '; grid-row: span ' . $rows : '',
				$inner,
				empty( $node['tablet'] ) ? '' : sprintf( ' data-tablet="%d"', (int) $node['tablet'] )
			);
		}

		return $html;
	}

	/**
	 * One node's HTML for the user in $ctx, or '' when they are not shown it.
	 *
	 * @param array<string, mixed> $node Node: id, type, span, settings, visibility, meta, children.
	 * @param array<string, mixed> $ctx  Render context.
	 * @return string
	 */
	public static function node( array $node, array $ctx ): string {
		$type   = (string) ( $node['type'] ?? '' );
		$widget = Registry::instance()->get( $type );
		$user   = isset( $ctx['user'] ) && $ctx['user'] instanceof \WP_User ? $ctx['user'] : wp_get_current_user();

		if ( ! $widget || ( $widget['pro'] && ! Pro::is_active() ) || ! user_can( $user, $widget['capability'] ) ) {
			return '';
		}

		$roles = (array) ( $node['visibility']['roles'] ?? array() );
		if ( $roles && ! array_intersect( $roles, (array) $user->roles ) ) {
			return '';
		}

		$id  = (string) ( $node['id'] ?? '' );
		$ctx = array_merge(
			$ctx,
			array(
				'widget_id' => $id,
				'span'      => (int) ( $node['span'] ?? $widget['default_span'] ),
				'user'      => $user,
			)
		);

		$ttl = (int) $widget['cache'];
		$key = sprintf( 'w:%d:%d:%s:%d', (int) ( $ctx['theme_id'] ?? 0 ), (int) ( $ctx['theme_version'] ?? 0 ), $id, (int) $user->ID );
		if ( $ttl > 0 ) {
			$cached = wp_using_ext_object_cache() ? wp_cache_get( $key, Compiler::CACHE_GROUP ) : get_transient( Compiler::CACHE_GROUP . '_' . $key );
			if ( is_string( $cached ) ) {
				return $cached;
			}
		}

		// A container's children first; each is a node like any other.
		$children = array();
		if ( $widget['container'] ) {
			foreach ( (array) ( $node['children'] ?? array() ) as $child ) {
				$html = self::node( (array) $child, array( 'parent' => $type ) + $ctx );
				if ( '' !== $html ) {
					$children[] = array(
						'id'   => (string) $child['id'],
						'meta' => (array) ( $child['meta'] ?? array() ),
						'html' => $html,
					);
				}
			}
		}

		try {
			$html = self::output( $type, (array) ( $node['settings'] ?? array() ), $ctx, $children );
		} catch ( \Throwable $error ) {
			return self::failed( $type, $error, $user );
		}

		// Settings → Hide Heading drops the heading, whichever printed it.
		$html = empty( $node['style']['header']['hidden'] )
			? self::headed( $html, $type, $widget, (array) ( $node['settings'] ?? array() ), $ctx )
			// A WordPress box's header is WpDashboard::render()'s own, holding only the title.
			: (string) preg_replace( '#<h3 class="pxlbsadminify-widget__title">.*?</h3>|<div class="postbox-header"><h2>.*?</h2></div>#s', '', $html, 1 );

		if ( $ttl > 0 ) {
			if ( wp_using_ext_object_cache() ) {
				wp_cache_set( $key, $html, Compiler::CACHE_GROUP, $ttl );
			} else {
				set_transient( Compiler::CACHE_GROUP . '_' . $key, $html, $ttl );
			}
		}

		return $html;
	}

	/**
	 * A carded widget that prints no title is headed with its name, as the canvas heads its card
	 * (nameOf()): its Title or label, else the widget's own name.
	 *
	 * @param string               $html     The widget's markup.
	 * @param string               $type     Widget type.
	 * @param array<string, mixed> $widget   Its registration.
	 * @param array<string, mixed> $settings Its settings.
	 * @param array<string, mixed> $ctx      Render context.
	 * @return string
	 */
	private static function headed( string $html, string $type, array $widget, array $settings, array $ctx ): string {
		$carded = ! isset( $ctx['parent'] ) || 'adminify/columns' === $ctx['parent'];
		if ( ! empty( $ctx['preview'] ) || ! $carded || $widget['container'] || 0 === strpos( $type, WpDashboard::VENDOR . '/' ) || false !== strpos( $html, 'pxlbsadminify-widget__title' ) ) {
			return $html;
		}

		// Title first: a Stats card's Label names its number, not the card.
		$own  = trim( (string) ( $settings['title'] ?? '' ) );
		$own  = '' !== $own ? $own : trim( (string) ( $settings['label'] ?? '' ) );
		$name = '' !== $own ? $own : (string) $widget['title'];

		// After the card's opening tag (BuiltIn::wrap()), so it heads the card.
		$at = strpos( $html, '>' );

		return false === $at ? $html : substr_replace( $html, BuiltIn::title( $name ), $at + 1, 0 );
	}

	/**
	 * A registered widget's HTML, filtered and made safe.
	 * Checking who may see it, and catching what the render throws, are the caller's job.
	 *
	 * @param string                           $type     Widget type; must be registered.
	 * @param array<string, mixed>             $settings Sanitised settings.
	 * @param array<string, mixed>             $ctx      Render context.
	 * @param array<int, array<string, mixed>> $children A container's rendered children: id, meta, html.
	 * @return string
	 */
	public static function output( string $type, array $settings, array $ctx, array $children = array() ): string {
		$widget = Registry::instance()->get( $type );
		if ( ! $widget ) {
			return '';
		}

		/**
		 * Filter a widget's settings before it is rendered.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, mixed> $settings Sanitised settings, every field present.
		 * @param string               $type     Widget type, `vendor/name`.
		 * @param array<string, mixed> $ctx      theme_id, theme_version, frame, widget_id, span, user (WP_User), preview (bool).
		 */
		$settings = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/widget_settings', $settings, $type, $ctx );

		// Each child is already safe (made so with its own tags, or a trusted box): the container
		// renders, and is kses'd, around a token per child, and the children go back in after.
		$seal  = wp_generate_password( 16, false );
		$swaps = array();
		foreach ( $children as $at => $child ) {
			$token                   = '{{pxlbsadminify-child:' . $seal . ':' . $at . '}}';
			$swaps[ $token ]         = (string) ( $child['html'] ?? '' );
			$children[ $at ]['html'] = $token;
		}

		$html = $widget['container']
			? call_user_func( $widget['render'], $settings, $ctx, $children )
			: call_user_func( $widget['render'], $settings, $ctx );

		/**
		 * Filter a widget's HTML. It passes through wp_kses() afterwards.
		 *
		 * @since 5.0.0
		 *
		 * @param string               $html     The widget's output.
		 * @param string               $type     Widget type, `vendor/name`.
		 * @param array<string, mixed> $settings The settings it was rendered with.
		 * @param array<string, mixed> $ctx      theme_id, theme_version, frame, widget_id, span, user (WP_User), preview (bool).
		 */
		$html = (string) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/widget_html', (string) $html, $type, $settings, $ctx );

		// Core or plugin dashboard boxes are that party's privileged output; kses would break them.
		// Passed through on a real screen; the preview still kses them, leaving them inert.
		if ( ! empty( $widget['trusted'] ) && empty( $ctx['preview'] ) ) {
			return strtr( $html, $swaps );
		}

		return strtr( wp_kses( $html, self::allowed_html( $type ) ), $swaps );
	}

	/**
	 * The tags a widget's output may use: what a post may, plus form controls
	 * and simple SVG — and, for the Video widget alone, the iframe of its embed.
	 *
	 * @param string $type Widget type.
	 * @return array<string, array<string, bool>>
	 */
	public static function allowed_html( string $type ): array {
		if ( isset( self::$allowed[ $type ] ) ) {
			return self::$allowed[ $type ];
		}

		$common  = array(
			'class'       => true,
			'id'          => true,
			'style'       => true,
			'title'       => true,
			'role'        => true,
			'aria-*'      => true,
			// kses expands only `data-*`; what a box's own CSS keys visibility on is named.
			'aria-hidden' => true,
			'data-*'      => true,
			'hidden'      => true,
		);
		$control = $common + array(
			'name'        => true,
			'value'       => true,
			'disabled'    => true,
			'readonly'    => true,
			'required'    => true,
			'placeholder' => true,
		);
		// kses compares attribute names in lower case: viewBox is `viewbox`.
		$shape = $common + array(
			'fill'            => true,
			'stroke'          => true,
			'stroke-width'    => true,
			'stroke-linecap'  => true,
			'stroke-linejoin' => true,
			'transform'       => true,
		);

		$tags = array_merge(
			wp_kses_allowed_html( 'post' ),
			array(
				'form'     => $common + array(
					'action' => true,
					'method' => true,
				),
				'input'    => $control + array(
					'type'    => true,
					'checked' => true,
					'min'     => true,
					'max'     => true,
					'step'    => true,
				),
				'select'   => $control + array( 'multiple' => true ),
				'option'   => $common + array(
					'value'    => true,
					'selected' => true,
					'disabled' => true,
				),
				'textarea' => $control + array(
					'rows' => true,
					'cols' => true,
				),
				'svg'      => $shape + array(
					'xmlns'       => true,
					'viewbox'     => true,
					'width'       => true,
					'height'      => true,
					'aria-hidden' => true,
					'focusable'   => true,
				),
				'g'        => $shape,
				'path'     => $shape + array( 'd' => true ),
				'circle'   => $shape + array(
					'cx' => true,
					'cy' => true,
					'r'  => true,
				),
				'rect'     => $shape + array(
					'x'      => true,
					'y'      => true,
					'width'  => true,
					'height' => true,
					'rx'     => true,
					'ry'     => true,
				),
				'line'     => $shape + array(
					'x1' => true,
					'y1' => true,
					'x2' => true,
					'y2' => true,
				),
				'polyline' => $shape + array( 'points' => true ),
				'polygon'  => $shape + array( 'points' => true ),
				// Accordion's items: `name` groups them so one opens at a time.
				'details'  => $common + array(
					'open' => true,
					'name' => true,
				),
				'summary'  => $common,
				// HTML widget's scrolling announcements.
				'marquee'  => $common + array(
					'behavior'     => true,
					'direction'    => true,
					'loop'         => true,
					'scrollamount' => true,
					'scrolldelay'  => true,
					'width'        => true,
					'height'       => true,
				),
			)
		);
		// kses drops it, and the Tabs strip's active style is keyed on it.
		$tags['button']['aria-selected'] = true;

		// Trusted `wp/*` boxes print untouched on a real screen; only the preview kses them, so this
		// tag set lets their embeds (a video box) through, while staying narrower than the live path.
		if ( 'adminify/video' === $type || str_starts_with( $type, WpDashboard::VENDOR . '/' ) ) {
			$tags['iframe'] = $common + array(
				'src'             => true,
				'width'           => true,
				'height'          => true,
				'allow'           => true,
				'allowfullscreen' => true,
				'frameborder'     => true,
				'loading'         => true,
			);
			$tags['video']  = $common + array(
				'src'      => true,
				'width'    => true,
				'height'   => true,
				'controls' => true,
				'poster'   => true,
				'preload'  => true,
			);
		}

		/**
		 * Filter the tags and attributes a widget's output may use.
		 *
		 * @since 5.0.0
		 *
		 * @param array<string, array<string, bool>> $tags Tag => attribute => allowed, as wp_kses() takes it.
		 * @param string                             $type Widget type, `vendor/name`.
		 */
		self::$allowed[ $type ] = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/widget_allowed_html', $tags, $type );

		return self::$allowed[ $type ];
	}

	/**
	 * What is shown in place of a widget that threw: a card naming it, for
	 * users who can do something about it, and nothing for everyone else.
	 *
	 * @param string     $type  Widget type.
	 * @param \Throwable $error What it threw.
	 * @param \WP_User   $user  Who is looking.
	 * @return string
	 */
	private static function failed( string $type, \Throwable $error, \WP_User $user ): string {
		if ( defined( 'WP_DEBUG_LOG' ) && WP_DEBUG_LOG ) {
			// phpcs:ignore WordPress.PHP.DevelopmentFunctions.error_log_error_log -- only when the site asked for a log.
			error_log( sprintf( 'Adminify UI Builder: widget "%1$s" failed: %2$s in %3$s:%4$d', $type, $error->getMessage(), $error->getFile(), $error->getLine() ) );
		}

		if ( ! user_can( $user, 'manage_options' ) ) {
			return '';
		}

		return '<div class="pxlbsadminify-widget pxlbsadminify-widget--error" role="alert">'
			/* translators: %s: widget type, e.g. adminify/welcome. */
			. esc_html( sprintf( __( 'The "%s" widget could not be shown.', 'adminify' ), $type ) )
			. '</div>';
	}
}
