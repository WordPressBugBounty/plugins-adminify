<?php
/**
 * WordPress's own Dashboard boxes, as UI Builder widgets.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Classes\Pro_Upgrade;

/**
 * Every box registered on the Dashboard, core's and plugins', offered as a builder widget.
 * snapshot() stands a Dashboard up to list them elsewhere; they are `trusted`, so only previews kses.
 */
final class WpDashboard {

	/** Vendor prefix for these widgets' types. */
	const VENDOR = 'wp';

	/**
	 * The grid's own box, which is not a widget; the Google Analytics box, whose parts the
	 * library already offers as the GA widgets; and the deal promo, which Runtime\Dashboard keeps.
	 */
	const SKIP = array( 'pxlbsadminify_dashboard', 'pxlbsadminify_google_analytics', Pro_Upgrade::WIDGET_ID );

	/** Where the boxes seen on the real Dashboard are remembered. */
	const OPTION = 'adminify_ui_builder_wp_boxes';

	/** The Welcome panel's slug; it is not a meta box. See welcome(). */
	const WELCOME = 'welcome-panel';

	/** WordPress's Dashboard columns, by the context a box registers in. */
	const COLUMNS = array(
		'normal'  => 1,
		'side'    => 2,
		'column3' => 3,
		'column4' => 4,
	);

	/**
	 * Before Runtime\Dashboard takes the boxes away at PHP_INT_MAX, and after
	 * everyone else has added theirs.
	 */
	const CAPTURE_PRIORITY = PHP_INT_MAX - 1;

	/**
	 * @var array<string, array<string, mixed>>|null Type slug => box, once taken.
	 */
	private static $boxes = null;

	/**
	 * @var bool Whether snapshot() is standing up a Dashboard screen.
	 */
	private static $enumerating = false;

	/**
	 * Core's boxes: the icon and the order they are offered in. A box that is
	 * not here — a plugin's — keeps the default icon and sorts after these.
	 *
	 * @var array<string, string>
	 */
	private static $core = array(
		'dashboard_right_now'   => 'gauge',
		'dashboard_activity'    => 'activity',
		'dashboard_quick_press' => 'pencil-line',
		'dashboard_site_health' => 'heart-pulse',
		'dashboard_primary'     => 'newspaper',
		'dashboard_php_nag'     => 'triangle-alert',
	);

	/**
	 * Remember which boxes the real Dashboard registers while it is being built.
	 * Some plugins (WooCommerce) add boxes only on that screen, so a REST-time pass cannot see them.
	 *
	 * @return void
	 */
	public static function boot(): void {
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'capture' ), self::CAPTURE_PRIORITY );
		// A plugin switched on or off adds or takes away boxes: the next Dashboard visit remembers them again.
		add_action( 'activated_plugin', array( __CLASS__, 'forget' ) );
		add_action( 'deactivated_plugin', array( __CLASS__, 'forget' ) );
	}

	/**
	 * Drop the remembered boxes; until the Dashboard is shown again, the library lists the live ones.
	 *
	 * @return void
	 */
	public static function forget(): void {
		delete_option( self::OPTION );
	}

	/**
	 * Store the boxes the Dashboard was built with, when they have changed.
	 *
	 * @return void
	 */
	public static function capture(): void {
		if ( self::$enumerating ) {
			return;
		}

		$screen = function_exists( 'get_current_screen' ) ? get_current_screen() : null;
		if ( ! $screen || 'dashboard' !== $screen->id ) {
			return;
		}

		$seen = array();
		foreach ( self::walk() as $slug => $box ) {
			$seen[ $slug ] = array(
				'id'      => $box['id'],
				'title'   => $box['title'],
				'context' => $box['context'],
			);
		}

		if ( $seen && get_option( self::OPTION ) !== $seen ) {
			// autoload = false: only the builder and the Dashboard read it.
			update_option( self::OPTION, $seen, false );
		}
	}

	/**
	 * A plugin's box in the library category Adminify already has for that plugin; any other, Third Party.
	 *
	 * @param string $id The box's Dashboard id.
	 * @return string
	 */
	private static function plugin_category( string $id ): string {
		// WooCommerce's: woocommerce_dashboard_status, woocommerce_dashboard_recent_reviews, wc_admin_dashboard_setup.
		if ( str_starts_with( $id, 'woocommerce_' ) || str_starts_with( $id, 'wc_' ) ) {
			return 'woocommerce';
		}

		return 'third-party';
	}

	/**
	 * Hooked to `pxlbsadminify_module/admin/admin_ui_builder/register_widgets` at priority 7 —
	 * after Adminify's own, so the library lists ours first.
	 *
	 * @param Registry $registry The registry.
	 * @return void
	 */
	public static function register( Registry $registry ): void {
		foreach ( self::boxes() as $slug => $box ) {
			$id = (string) $box['id'];

			$registry->register(
				self::VENDOR . '/' . $slug,
				array(
					'title'        => (string) $box['title'],
					'description'  => isset( self::$core[ $id ] )
						/* translators: %s: dashboard widget title. */
						? sprintf( __( 'WordPress\'s own “%s” box.', 'adminify' ), $box['title'] )
						/* translators: %s: dashboard widget title. */
						: sprintf( __( 'The “%s” box, as it is registered on the Dashboard.', 'adminify' ), $box['title'] ),
					'category'     => ( isset( self::$core[ $id ] ) || self::WELCOME === $slug ) ? 'wordpress' : self::plugin_category( $id ),
					'icon'         => self::WELCOME === $slug ? 'hand' : ( self::$core[ $id ] ?? 'layout-dashboard' ),
					'source'       => ( isset( self::$core[ $id ] ) || self::WELCOME === $slug ) ? __( 'WordPress', 'adminify' ) : __( 'Dashboard widget', 'adminify' ),
					'capability'   => 'read',
					'default_span' => isset( $box['span'] ) ? (int) $box['span'] : 6,
					'trusted'      => true,
					// Its header's title; empty keeps the box's own. The Welcome panel has no header.
					'fields'       => self::WELCOME === $slug ? array() : array(
						'title' => array(
							'type'        => 'text',
							'label'       => __( 'Title', 'adminify' ),
							'default'     => '',
							'placeholder' => (string) $box['title'],
						),
					),
					'render'       => static function ( $settings, $ctx ) use ( $slug ) {
						return self::render( $slug, (array) $ctx, trim( (string) ( $settings['title'] ?? '' ) ) );
					},
				)
			);
		}
	}

	/**
	 * Whether a Dashboard screen is being stood up to enumerate the boxes, in
	 * which case nothing should rearrange them.
	 *
	 * @return bool
	 */
	public static function enumerating(): bool {
		return self::$enumerating;
	}

	/**
	 * The boxes the Dashboard has, keyed by the slug their type uses.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	public static function boxes(): array {
		if ( null === self::$boxes ) {
			self::$boxes = self::welcome() + self::collect();
		}

		return self::$boxes;
	}

	/**
	 * Take the boxes as the Dashboard has them right now.
	 * Runtime\Dashboard calls this before removing them, while every box still has its callback.
	 *
	 * @return void
	 */
	public static function prime(): void {
		$live = self::walk();
		if ( $live ) {
			self::$boxes = self::welcome() + $live;
		}
	}

	/**
	 * The Welcome panel, as a box.
	 * Not a meta box, but it belongs in the library; listed first so it seeds to the top.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function welcome(): array {
		return array(
			self::WELCOME => array(
				'id'       => 'welcome_panel',
				'title'    => __( 'Welcome', 'adminify' ),
				'callback' => 'wp_welcome_panel',
				'args'     => null,
				/** Full width, as core prints it. */
				'span'     => 12,
			),
		);
	}

	/**
	 * What a theme with no dashboard of its own, or Restore Defaults, starts from: WordPress's
	 * Dashboard as a fresh install lays it out. The Welcome panel across the top, then four
	 * columns with each box in the one its context puts it in, in registration order.
	 *
	 * @return array<int, array<string, mixed>> Widget nodes.
	 */
	public static function seed(): array {
		$nodes    = array();
		$children = array();

		$index = 0;
		foreach ( self::boxes() as $slug => $box ) {
			++$index;
			$node = array(
				'id'       => 'w' . $index . substr( md5( $slug ), 0, 6 ),
				'type'     => self::VENDOR . '/' . $slug,
				'span'     => 12,
				'rows'     => 1,
				'settings' => array(),
				'meta'     => array(),
				'children' => array(),
			);

			if ( self::WELCOME === $slug ) {
				$nodes[] = $node;
				continue;
			}

			$node['meta']['column'] = (string) ( self::COLUMNS[ $box['context'] ?? '' ] ?? 1 );
			$children[]             = $node;
		}

		if ( $children ) {
			$nodes[] = array(
				'id'       => 'wcolumns' . substr( md5( 'columns' ), 0, 6 ),
				'type'     => 'adminify/columns',
				'span'     => 12,
				'rows'     => 1,
				'settings' => array(
					'columns' => '4',
					'gap'     => 16,
				),
				'meta'     => array(),
				'children' => $children,
			);
		}

		return $nodes;
	}

	/**
	 * One box's HTML, from the callback that registered it.
	 *
	 * @param string               $slug  The slug in its type.
	 * @param array<string, mixed> $ctx   Render context.
	 * @param string               $title Its header's title, when set in the builder.
	 * @return string
	 */
	private static function render( string $slug, array $ctx, string $title = '' ): string {
		$boxes = self::boxes();
		$box   = $boxes[ $slug ] ?? null;

		if ( ! $box ) {
			return BuiltIn::wrap(
				'wp-box',
				BuiltIn::note( __( 'This Dashboard box is no longer registered.', 'adminify' ) )
			);
		}

		// A box registered only on an admin screen has no callable here (see boot()).
		// Away from the Dashboard, say so rather than show an empty card.
		if ( ! is_callable( $box['callback'] ) ) {
			return BuiltIn::wrap(
				'wp-box',
				BuiltIn::note( __( 'This box draws itself on the Dashboard; it cannot be previewed here.', 'adminify' ) ),
				' data-wp-box="' . esc_attr( (string) $box['id'] ) . '"'
			);
		}

		// A Dashboard box expects its file's functions, which a REST request has not loaded.
		if ( ! function_exists( 'wp_dashboard_setup' ) ) {
			require_once ABSPATH . 'wp-admin/includes/dashboard.php';
		}

		ob_start();
		try {
			// How do_meta_boxes() calls it on the Dashboard: no object, the box.
			call_user_func( $box['callback'], '', $box );
		} catch ( \Throwable $error ) {
			ob_end_clean();

			return BuiltIn::wrap(
				'wp-box',
				BuiltIn::note( __( 'This Dashboard box could not be rendered.', 'adminify' ) )
			);
		}
		$inner = (string) ob_get_clean();

		// Core's markup around each box, which its own and plugins' styles hang off: index.php's
		// Welcome wrapper, do_meta_boxes()'s postbox. On the canvas the card is the postbox.
		if ( self::WELCOME === $slug ) {
			$inner = '<div class="welcome-panel">' . $inner . '</div>';
		} elseif ( ! empty( $ctx['preview'] ) ) {
			if ( 'dashboard_site_health' === $box['id'] ) {
				$inner = self::site_health_ring( $inner );
			} elseif ( 'dashboard_primary' === $box['id'] ) {
				$inner = self::community_events( $inner );
			}
			$inner = sprintf( '<div id="%1$s"><div class="inside">%2$s</div></div>', esc_attr( (string) $box['id'] ), $inner );
		} else {
			$inner = sprintf(
				// No `hndle`: postbox.js makes every .postbox .hndle a drag handle and a collapse toggle.
				'<div id="%1$s" class="postbox"><div class="postbox-header"><h2>%2$s</h2></div><div class="inside">%3$s</div></div>',
				esc_attr( (string) $box['id'] ),
				esc_html( '' !== $title ? $title : (string) $box['title'] ),
				$inner
			);
		}

		return BuiltIn::wrap(
			'wp-box',
			'<div class="pxlbsadminify-widget__wp-inside">' . $inner . '</div>',
			' data-wp-box="' . esc_attr( (string) $box['id'] ) . '"'
		);
	}

	/**
	 * Site Health's ring, drawn as site-health.js's recalculateProgression() draws it on the
	 * Dashboard, from the same stored counts: the canvas runs no scripts.
	 *
	 * @param string $html The box's markup.
	 * @return string
	 */
	private static function site_health_ring( string $html ): string {
		$counts = json_decode( (string) get_transient( 'health-check-site-status-result' ), true );
		if ( ! is_array( $counts ) ) {
			return $html;
		}

		$good     = (int) ( $counts['good'] ?? 0 );
		$advised  = (int) ( $counts['recommended'] ?? 0 );
		$critical = (int) ( $counts['critical'] ?? 0 );
		$total    = $good + $advised + $critical * 1.5;
		if ( $total <= 0 ) {
			return $html;
		}

		$score   = max( 0, min( 100, 100 - (int) ceil( ( $advised * 0.5 + $critical * 1.5 ) / $total * 100 ) ) );
		$healthy = $score >= 80 && 0 === $critical;
		$ring    = M_PI * 180; // Its circles' r="90".

		return strtr(
			$html,
			array(
				'site-health-progress-wrapper loading'    => 'site-health-progress-wrapper ' . ( $healthy ? 'green' : 'orange' ),
				'<circle id="bar"'                        => sprintf( '<circle id="bar" style="stroke-dasharray:%1$.2fpx;stroke-dashoffset:%2$.2fpx"', $ring, ( 100 - $score ) / 100 * $ring ),
				__( 'Results are still loading&hellip;' ) => $healthy ? __( 'Good' ) : __( 'Should be improved' ), // phpcs:ignore WordPress.WP.I18n.MissingArgDomain -- core's own strings, as the box prints them.
			)
		);
	}

	/**
	 * Events and News' events part, as dashboard.js's renderEventsTemplate() fills it on the Dashboard
	 * from the same cached events: the canvas runs no scripts. Dates are in the site's time zone, not the browser's.
	 *
	 * @param string $html The box's markup.
	 * @return string
	 */
	private static function community_events( string $html ): string {
		require_once ABSPATH . 'wp-admin/includes/class-wp-community-events.php';
		$user   = get_current_user_id();
		$cache  = ( new \WP_Community_Events( $user, get_user_option( 'community-events-location', $user ) ) )->get_cached_events();
		$where  = (array) ( $cache['location'] ?? array() );
		$events = isset( $cache['events'] ) ? (array) $cache['events'] : null;
		$listed = null !== $events && ( ! empty( $where['ip'] ) || ! empty( $where['description'] ) );

		// phpcs:disable WordPress.WP.I18n.MissingArgDomain -- core's own strings, as its templates print them.
		if ( ! $listed ) {
			$message = esc_html__( 'Enter your closest city to find nearby events.' );
		} elseif ( ! empty( $where['ip'] ) ) {
			$message = esc_html__( 'Attend an upcoming event near you.' );
		} else {
			/* translators: %s: The name of a city. */
			$message = sprintf( esc_html__( 'Attend an upcoming event near %s.' ), '<strong>' . esc_html( $where['description'] ) . '</strong>' );
		}

		$items = '';
		foreach ( $listed ? $events : array() as $event ) {
			$type  = (string) ( $event['type'] ?? '' );
			$start = (int) ( $event['start_unix_timestamp'] ?? 0 );
			$end   = (int) ( $event['end_unix_timestamp'] ?? 0 );

			if ( ! $end || wp_date( 'Y-m-d', $start ) === wp_date( 'Y-m-d', $end ) ) {
				/* translators: Date format for upcoming events on the dashboard. Include the day of the week. See https://www.php.net/manual/datetime.format.php */
				$date = wp_date( __( 'l, M j, Y' ), $start );
			} elseif ( wp_date( 'Y-m', $start ) === wp_date( 'Y-m', $end ) ) {
				/* translators: Date string for upcoming events. 1: Month, 2: Starting day, 3: Ending day, 4: Year. */
				$date = sprintf( __( '%1$s %2$d–%3$d, %4$d' ), wp_date( _x( 'F', 'upcoming events month format' ), $start ), wp_date( 'j', $start ), wp_date( 'j', $end ), wp_date( 'Y', $end ) );
			} else {
				/* translators: Date string for upcoming events. 1: Starting month, 2: Starting day, 3: Ending month, 4: Ending day, 5: Ending year. */
				$date = sprintf( __( '%1$s %2$d – %3$s %4$d, %5$d' ), wp_date( _x( 'F', 'upcoming events month format' ), $start ), wp_date( 'j', $start ), wp_date( _x( 'F', 'upcoming events month format' ), $end ), wp_date( 'j', $end ), wp_date( 'Y', $end ) );
			}

			$items .= sprintf(
				'<li class="event event-%1$s wp-clearfix"><div class="event-info"><div class="dashicons event-icon" aria-hidden="true"></div><div class="event-info-inner"><a class="event-title" href="%2$s">%3$s</a> %4$s <span class="event-city">%5$s</span></div></div><div class="event-date-time"><span class="event-date">%6$s</span>%7$s</div></li>',
				esc_attr( $type ),
				esc_url( (string) ( $event['url'] ?? '' ) ),
				esc_html( (string) ( $event['title'] ?? '' ) ),
				'' === $type ? '' : esc_html( 'wordcamp' === $type ? 'WordCamp' : ucwords( strtolower( $type ) ) ) . '<span class="ce-separator" aria-hidden="true"></span>',
				esc_html( (string) ( $event['location']['location'] ?? '' ) ),
				esc_html( $date ),
				'meetup' === $type ? '<span class="event-time">' . esc_html( wp_date( get_option( 'time_format' ), $start ) . ' ' . wp_date( 'T', $start ) ) . '</span>' : ''
			);
		}

		if ( $listed && ! $events ) {
			$items = '<li class="event-none">' . ( empty( $where['description'] )
				/* translators: %s: Meetup organization documentation URL. */
				? sprintf( __( 'There are no events scheduled near you at the moment. Would you like to <a href="%s">organize a WordPress event</a>?' ), __( 'https://make.wordpress.org/community/handbook/meetup-organizer/welcome/' ) )
				/* translators: 1: The city the user searched for, 2: Meetup organization documentation URL. */
				: sprintf( __( 'There are no events scheduled near %1$s at the moment. Would you like to <a href="%2$s">organize a WordPress event</a>?' ), esc_html( $where['description'] ), __( 'https://make.wordpress.org/community/handbook/meetup-organizer/welcome/' ) ) ) . '</li>';
		} elseif ( $listed && count( $events ) <= 2 ) {
			/* translators: %s: Localized meetup organization documentation URL. */
			$items .= '<li class="event-none">' . sprintf( __( 'Want more events? <a href="%s">Help organize the next one</a>!' ), __( 'https://make.wordpress.org/community/organize-event-landing-page/' ) ) . '</li>';
		}
		// phpcs:enable WordPress.WP.I18n.MissingArgDomain

		// The form stays open until a location is known, as the script leaves it.
		$form = ! empty( $where['ip'] ) || ! empty( $where['latitude'] ) ? 'true' : 'false';

		return strtr(
			$html,
			array(
				'community-events-errors inline hide-if-js"'             => 'community-events-errors inline" aria-hidden="true"',
				'class="community-events" aria-hidden="true"'            => 'class="community-events" aria-hidden="false"',
				'<span id="community-events-location-message"></span>'   => '<span id="community-events-location-message">' . $message . '</span>',
				'class="community-events-form" aria-hidden="true"'       => 'class="community-events-form" aria-hidden="' . $form . '"',
				'<ul class="community-events-results activity-block last"></ul>' => '<ul class="community-events-results activity-block last">' . $items . '</ul>',
			)
		);
	}

	/**
	 * Take the boxes off `$wp_meta_boxes`, standing a Dashboard screen up first
	 * when nothing has registered them yet.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function collect(): array {
		global $wp_meta_boxes;

		if ( empty( $wp_meta_boxes['dashboard'] ) ) {
			self::snapshot();
		}

		$live = self::walk();

		// What the real Dashboard had, which is the complete list; a box only
		// registered on an admin screen is here and not in $live.
		$remembered = get_option( self::OPTION );
		if ( ! is_array( $remembered ) ) {
			return $live;
		}

		$found = array();
		foreach ( $remembered as $slug => $box ) {
			if ( ! is_string( $slug ) || ! is_array( $box ) ) {
				continue;
			}

			// Remembered before it was skipped.
			if ( in_array( $box['id'] ?? '', self::SKIP, true ) ) {
				continue;
			}

			// The live pass has the callable; the remembered entry only has a name.
			$found[ $slug ] = isset( $live[ $slug ] )
				? $live[ $slug ]
				: array(
					'id'       => (string) ( $box['id'] ?? $slug ),
					'title'    => (string) ( $box['title'] ?? $slug ),
					'context'  => (string) ( $box['context'] ?? 'normal' ),
					'callback' => null,
					'args'     => null,
				);
		}

		// A box registered since, that the Dashboard has not been shown with yet.
		foreach ( $live as $slug => $box ) {
			if ( ! isset( $found[ $slug ] ) ) {
				$found[ $slug ] = $box;
			}
		}

		return $found;
	}

	/**
	 * The boxes on `$wp_meta_boxes` right now, keyed by slug.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private static function walk(): array {
		global $wp_meta_boxes;

		$found = array();

		// [context][priority][id] => box, in the order do_meta_boxes() prints them: priorities
		// high to low whatever order they were registered in, so it is the order they are offered in.
		foreach ( (array) ( $wp_meta_boxes['dashboard'] ?? array() ) as $context => $by_priority ) {
			foreach ( array( 'high', 'core', 'default', 'low' ) as $priority ) {
				$boxes = $by_priority[ $priority ] ?? array();
				foreach ( (array) $boxes as $id => $box ) {
					if ( ! is_array( $box ) || empty( $box['callback'] ) || in_array( $id, self::SKIP, true ) ) {
						continue;
					}

					$slug = self::slug( (string) $id );
					if ( '' === $slug || isset( $found[ $slug ] ) ) {
						continue;
					}

					$found[ $slug ] = array(
						'id'       => (string) $id,
						// A title can carry markup — the configure link, a count.
						'title'    => self::plain( (string) ( $box['title'] ?? $id ) ),
						'context'  => (string) $context,
						'callback' => $box['callback'],
						'args'     => isset( $box['args'] ) ? $box['args'] : null,
					);
				}
			}
		}

		return $found;
	}

	/**
	 * Let everything register its Dashboard boxes, on a screen that is put back
	 * afterwards. Runtime\Dashboard asks enumerating() and stands aside.
	 *
	 * @return void
	 */
	private static function snapshot(): void {
		if ( self::$enumerating ) {
			return;
		}

		// Over REST nothing a Dashboard needs is loaded (add_meta_box(), screen, box functions),
		// so without this every box would be only a remembered name.
		if ( ! function_exists( 'add_meta_box' ) ) {
			require_once ABSPATH . 'wp-admin/includes/admin.php';
		}

		self::$enumerating = true;

		$previous = did_action( 'admin_init' ) && function_exists( 'get_current_screen' ) ? get_current_screen() : null;

		try {
			require_once ABSPATH . 'wp-admin/includes/dashboard.php';

			set_current_screen( 'dashboard' );
			wp_dashboard_setup();
		} catch ( \Throwable $error ) {
			// Leave whatever did register; the library simply has fewer boxes.
			unset( $error );
		} finally {
			if ( $previous instanceof \WP_Screen ) {
				set_current_screen( $previous );
			}

			self::$enumerating = false;
		}
	}

	/**
	 * A box id as the slug half of a widget type: lower case, digits, hyphens.
	 *
	 * @param string $id Box id.
	 * @return string '' when nothing usable is left.
	 */
	private static function slug( string $id ): string {
		$slug = strtolower( preg_replace( '/[^A-Za-z0-9]+/', '-', $id ) ?? '' );

		return trim( $slug, '-' );
	}

	/**
	 * A box title with its markup and trailing punctuation taken off.
	 *
	 * @param string $title Title, possibly with markup.
	 * @return string
	 */
	private static function plain( string $title ): string {
		// A title's label is the text before any markup, so stop at the first tag:
		// core's Quick Draft and plugins append a heading, count or link after it.
		$pieces = preg_split( '/<[^>]*>/', $title ) ?: array();
		foreach ( $pieces as $piece ) {
			$text = trim( html_entity_decode( (string) $piece, ENT_QUOTES, 'UTF-8' ) );
			$text = trim( preg_replace( '/\s+/', ' ', $text ) ?? '' );
			if ( '' !== $text ) {
				return $text;
			}
		}

		return trim( wp_strip_all_tags( $title, true ) );
	}
}
