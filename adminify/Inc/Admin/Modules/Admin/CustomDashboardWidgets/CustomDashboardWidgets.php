<?php
/**
 * Custom Dashboard Widgets module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\CustomDashboardWidgets
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\CustomDashboardWidgets;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Admin\Shared\Boot;
use PXLBSAdminify\Inc\Admin\Shared\IconPicker;
use PXLBSAdminify\Inc\Admin\Shared\ViteManifest;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Custom Dashboard Widgets: your own widgets on the Dashboard, stored as one `widgets` setting.
 * Free stores Editor widgets only; Pro adds its types, fields and limit through the filters below.
 */
class CustomDashboardWidgets extends BaseModule {

	/** Submenu slug under the Adminify menu. */
	const SLUG = 'wp-adminify-custom-dashboard-widgets';

	/** Entry source path — the key this module's bundle has in the manifest. */
	const ENTRY = 'dev/admin/modules/custom-dashboard-widgets/index.tsx';

	/** Global the entry reads its boot data from. */
	const BOOT_GLOBAL = 'PXLBSAdminifyCustomDashboardWidgets';

	/** Widgets a free site shows. */
	const FREE_LIMIT = 2;

	/** One widget's free fields, as stored. Pro adds its own in `pxlbsadminify_module/admin/custom_dashboard_widgets/clean_widget`. */
	const WIDGET = array(
		'id'         => '',
		'title'      => '',
		'position'   => 'normal',
		'type'       => 'editor',
		'content'    => '',
		'user_roles' => array(),
	);

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array( 'widgets' => array() );
	}

	/**
	 * {@inheritDoc}
	 *
	 * `widgets` holds HTML and code, so it is cleaned here, per field.
	 */
	public function clean_setting( string $key, $value ) {
		if ( 'widgets' !== $key ) {
			return null;
		}

		// Stored widgets by id: what an untrusted user left unchanged is kept as is.
		$stored = array();
		foreach ( (array) $this->settings()['widgets'] as $widget ) {
			if ( is_array( $widget ) && ! empty( $widget['id'] ) ) {
				$stored[ (string) $widget['id'] ] = $widget;
			}
		}

		$widgets = array();
		$limit   = self::limit();
		$types   = self::types();

		foreach ( (array) $value as $widget ) {
			if ( ! is_array( $widget ) ) {
				continue;
			}
			$id  = isset( $widget['id'] ) ? sanitize_key( (string) $widget['id'] ) : '';
			$old = $stored[ $id ] ?? array();

			// Past the limit only widgets already stored are kept.
			if ( $limit && count( $widgets ) >= $limit && ! $old ) {
				continue;
			}

			if ( in_array( $widget['type'] ?? 'editor', $types, true ) ) {
				$widgets[] = self::clean_widget( $widget, $old );
				continue;
			}

			// A Pro type without Pro: only the free fields save; type and Pro fields stay as stored (Editor if new).
			$free      = self::clean_widget( array( 'type' => 'editor' ) + $widget, $old );
			$widgets[] = $old ? array_merge( $old, $free, array( 'type' => $old['type'] ) ) : $free;
		}

		return $widgets;
	}

	/**
	 * Content types that can be saved.
	 *
	 * @return string[]
	 */
	public static function types(): array {
		/**
		 * Filter the widget content types; free has only `editor`.
		 *
		 * @param string[] $types Type slugs.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/custom_dashboard_widgets/types', array( 'editor' ) );
	}

	/**
	 * How many widgets are saved and shown; 0 means no limit.
	 *
	 * @return int
	 */
	public static function limit(): int {
		/**
		 * Filter the widget limit; 0 for none.
		 *
		 * @param int $limit Widgets allowed.
		 */
		return max( 0, (int) apply_filters( 'pxlbsadminify_module/admin/custom_dashboard_widgets/limit', self::FREE_LIMIT ) );
	}

	/**
	 * {@inheritDoc}
	 */
	public function boot(): void {
		// MenuManager owns the menu: contribute an entry to the modules band.
		add_filter( 'pxlbsadminify_admin_menu_module_items', array( $this, 'menu_item' ) );
		add_action( 'pxlbsadminify_admin_menu_page', array( $this, 'bind_assets' ), 10, 2 );

		add_action( 'wp_dashboard_setup', array( $this, 'register_widgets' ), 999 );
	}

	/**
	 * This module's entry in the menu's "modules" band.
	 *
	 * @param array $items Entries collected so far.
	 * @return array
	 */
	public function menu_item( $items ) {
		$items['custom-dashboard-widgets'] = array(
			'title'      => esc_html__( 'Dashboard Widgets', 'adminify' ),
			'page_title' => $this->name(),
			'slug'       => self::SLUG,
			'callback'   => array( $this, 'render_page' ),
			'position'   => 10,
		);

		return $items;
	}

	/**
	 * Load this module's assets on its own screen and nowhere else.
	 *
	 * @param string $hook Page hook suffix MenuManager just registered.
	 * @param array  $item The menu item it registered.
	 * @return void
	 */
	public function bind_assets( $hook, array $item ): void {
		if ( self::SLUG !== ( isset( $item['slug'] ) ? $item['slug'] : '' ) ) {
			return;
		}

		add_action(
			'load-' . $hook,
			function () {
				add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
			}
		);
	}

	/** The mount point index.tsx looks for. */
	public function render_page(): void {
		echo '<div id="pxlbsadminify-root"></div>';
	}

	/** Enqueue the built bundle and localize this module's boot data. */
	public function enqueue_assets(): void {
		$entry = ViteManifest::entry( self::ENTRY );
		if ( ! $entry ) {
			return;
		}

		// The Editor type's classic editor, its Add Media button, and the
		// video picker; the Icon type's fonts.
		wp_enqueue_editor();
		wp_enqueue_media();
		IconPicker::enqueue_fonts();

		// WordPress's code editor, for the shared CodeField.
		wp_enqueue_code_editor( array( 'type' => 'text/html' ) );
		Utils::editor_scripts_to_footer();

		ViteManifest::enqueue_styles( 'pxlbsadminify-custom-dashboard-widgets', $entry );

		$roles = SettingsOptions::collect( array( SettingsOptions::ROLES ) );

		$boot                   = Boot::common();
		$boot['title']          = $this->name();
		$boot['moduleId']       = $this->id();
		$boot['freeLimit']      = self::FREE_LIMIT;
		$boot['roles']          = $roles[ SettingsOptions::ROLES ] ?? array();
		$boot['unfilteredHtml'] = current_user_can( 'unfiltered_html' );
		$boot['iconPickerLogo'] = IconPicker::logo_url();

		$src = ViteManifest::base_url() . $entry['js'];

		add_action(
			'admin_print_footer_scripts',
			function () use ( $src, $boot ) {
				Boot::print_entry( self::BOOT_GLOBAL, $boot, $src );
			}
		);
	}

	/**
	 * Add the widgets to the Dashboard, for the roles each allows.
	 *
	 * @return void
	 */
	public function register_widgets() {
		$widgets = (array) $this->settings()['widgets'];
		if ( self::limit() ) {
			$widgets = array_slice( $widgets, 0, self::limit() );
		}

		$user_roles = wp_get_current_user()->roles;
		$types      = self::types();

		foreach ( $widgets as $widget ) {
			$widget = array_merge( self::WIDGET, (array) $widget );
			$roles  = array_filter( (array) $widget['user_roles'] );

			if ( ! in_array( $widget['type'], $types, true ) || ( $roles && ! array_intersect( $user_roles, $roles ) ) ) {
				continue;
			}

			add_meta_box(
				'adminify_widget_' . sanitize_key( $widget['id'] ),
				esc_html( $widget['title'] ),
				array( $this, 'render_widget' ),
				'dashboard',
				'side' === $widget['position'] ? 'side' : 'normal',
				'high',
				$widget
			);
		}
	}

	/**
	 * One widget's content. Editor is rendered here; the other types by Pro.
	 *
	 * @param mixed $object Unused.
	 * @param array $box    Meta box, its widget in `args`.
	 * @return void
	 */
	public function render_widget( $object, $box ) {
		$widget = (array) $box['args'];

		if ( 'editor' === $widget['type'] ) {
			echo wp_kses_post( wpautop( $widget['content'] ) );
			return;
		}

		/**
		 * Render a Pro content type.
		 *
		 * @param array $widget The widget, as stored.
		 */
		do_action( 'pxlbsadminify_module/admin/custom_dashboard_widgets/render_widget_' . sanitize_key( $widget['type'] ), $widget );
	}

	/**
	 * One widget's free fields cleaned; Pro cleans its own through `pxlbsadminify_module/admin/custom_dashboard_widgets/clean_widget`.
	 * Raw HTML is saved only for unfiltered_html users; for others, unchanged content stays.
	 *
	 * @param array $widget Incoming widget.
	 * @param array $stored The same widget as stored, if it was.
	 * @return array
	 */
	public static function clean_widget( array $widget, array $stored = array() ) {
		$incoming = $widget;
		$widget   = array_merge( self::WIDGET, array_intersect_key( $widget, self::WIDGET ) );

		$content = (string) $widget['content'];
		if ( ! current_user_can( 'unfiltered_html' ) ) {
			$content = isset( $stored['content'] ) && $content === (string) $stored['content'] ? $content : wp_kses_post( $content );
		}

		$clean = array(
			'id'         => sanitize_key( (string) $widget['id'] ) ?: uniqid( 'w' ),
			'title'      => sanitize_text_field( (string) $widget['title'] ),
			'position'   => 'side' === $widget['position'] ? 'side' : 'normal',
			'type'       => in_array( $widget['type'], self::types(), true ) ? $widget['type'] : 'editor',
			'content'    => $content,
			'user_roles' => array_values( array_map( 'sanitize_key', array_filter( (array) $widget['user_roles'], 'is_string' ) ) ),
		);

		/**
		 * Add a widget's Pro fields, cleaned. Without Pro nothing else is stored.
		 *
		 * @param array $clean    The free fields, cleaned.
		 * @param array $incoming The widget as sent.
		 * @param array $stored   The same widget as stored, if it was.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/custom_dashboard_widgets/clean_widget', $clean, $incoming, $stored );
	}
}
