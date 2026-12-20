<?php
/**
 * Custom Welcome Panel module: metadata in module.json, behaviour here.
 * ModuleRegistry reads only the manifest, so a switched-off module is never loaded.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\CustomWelcomePanel
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\CustomWelcomePanel;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\BaseModule;
use PXLBSAdminify\Inc\Admin\Modules\SettingsOptions;
use PXLBSAdminify\Inc\Admin\Shared\EmbedFrame;
use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * Custom Welcome Panel: replace the Dashboard's Welcome panel with a page or builder template.
 * Dismissing uses WordPress's own show_welcome_panel switch; making it non-dismissible is Pro.
 */
class CustomWelcomePanel extends BaseModule {

	/** What the panel can show. The builder ones are offered only while that builder is active. */
	const TYPES = array( 'specific_page', 'elementor_template', 'elementor_section', 'elementor_container', 'elementor_widget', 'oxygen_template' );

	/** Elementor's saved-container template types: the classic Container and the atomic ones. */
	const ELEMENTOR_CONTAINER_TYPES = array( 'container', 'e-div-block', 'e-flexbox', 'e-grid' );

	/** The template type → the setting holding its post id. */
	const ID_KEYS = array(
		'specific_page'      => 'page_id',
		'elementor_template' => 'elementor_template_id',
		'elementor_section'   => 'elementor_section_id',
		'elementor_container' => 'elementor_container_id',
		'elementor_widget'    => 'elementor_widget_id',
		'oxygen_template'    => 'oxygen_template_id',
	);

	/**
	 * {@inheritDoc}
	 */
	public function settings_defaults(): array {
		return array(
			// Keep in step with
			// dev/admin/settings/modules/admin/custom-welcome-panel/index.tsx.
			'template_type'         => 'specific_page',
			'page_id'               => 0,
			'panel_height'          => 600,
			'elementor_template_id' => 0,
			'elementor_section_id'   => 0,
			'elementor_container_id' => 0,
			'elementor_widget_id'    => 0,
			'oxygen_template_id'    => 0,
			// Empty: every role that sees the Dashboard.
			'user_roles'            => array(),
		);
	}

	/**
	 * {@inheritDoc}
	 *
	 * Roles are shared; everything else only this panel needs.
	 */
	public function settings_options(): array {
		$elementor = Utils::is_plugin_active( 'elementor/elementor.php' );
		$oxygen    = Utils::is_plugin_active( 'oxygen/functions.php' );

		$types = array(
			array(
				'slug'  => 'specific_page',
				'label' => __( 'Page', 'adminify' ),
			),
		);
		if ( $elementor ) {
			$types[] = array(
				'slug'  => 'elementor_template',
				'label' => __( 'Elementor Page Template', 'adminify' ),
			);
			$types[] = array(
				'slug'  => 'elementor_section',
				'label' => __( 'Elementor Saved Section', 'adminify' ),
			);
			$types[] = array(
				'slug'  => 'elementor_container',
				'label' => __( 'Elementor Saved Container', 'adminify' ),
			);
			$types[] = array(
				'slug'  => 'elementor_widget',
				'label' => __( 'Elementor Saved Widget', 'adminify' ),
			);
		}
		if ( $oxygen ) {
			$types[] = array(
				'slug'  => 'oxygen_template',
				'label' => __( 'Oxygen Template', 'adminify' ),
			);
		}
		$types = self::template_types( $types );

		$pages = array();
		foreach ( get_pages( array( 'post_status' => 'publish' ) ) as $page ) {
			$pages[] = array(
				'slug'  => (string) $page->ID,
				'label' => $page->post_title,
			);
		}

		$oxygen_templates = array();
		if ( $oxygen ) {
			foreach ( get_posts(
				array(
					'post_type'   => 'ct_template',
					'numberposts' => -1,
				)
			) as $post ) {
				$oxygen_templates[] = array(
					'slug'  => (string) $post->ID,
					'label' => $post->post_title,
				);
			}
		}

		return array(
			SettingsOptions::ROLES,
			SettingsOptions::CUSTOM => array(
				'templateTypes'       => $types,
				'pages'               => $pages,
				'elementorTemplates'  => $elementor ? self::elementor_list( 'page' ) : array(),
				'elementorSections'   => $elementor ? self::elementor_list( 'section' ) : array(),
				'elementorContainers' => $elementor ? self::elementor_list( self::ELEMENTOR_CONTAINER_TYPES ) : array(),
				'elementorWidgets'    => $elementor ? self::elementor_list( 'widget' ) : array(),
				'oxygenTemplates'     => $oxygen_templates,
			),
		);
	}

	/**
	 * Keep `template_type` to a type this site offers.
	 *
	 * @param string $key   Setting key.
	 * @param mixed  $value Incoming value.
	 * @return mixed|null
	 */
	public function clean_setting( string $key, $value ) {
		if ( 'template_type' !== $key ) {
			return null;
		}
		$offered = array_merge( array_keys( self::ID_KEYS ), wp_list_pluck( self::template_types( array() ), 'slug' ) );

		return in_array( $value, $offered, true ) ? $value : 'specific_page';
	}

	/**
	 * Template types beyond the free ones.
	 *
	 * @param array<int, array{slug: string, label: string}> $types Types offered so far.
	 * @return array<int, array{slug: string, label: string}>
	 */
	private static function template_types( array $types ): array {
		/**
		 * Filter the template types the panel offers; Pro adds Custom Post Type.
		 *
		 * @param array $types `{slug, label}` each.
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/custom_welcome_panel/template_types', $types );
	}

	/**
	 * {@inheritDoc}
	 *
	 * Runs only while the module is switched on.
	 */
	public function boot(): void {
		// The framed page is a front-end request, so this is outside load-index.php.
		EmbedFrame::register();

		// The Dashboard only.
		add_action( 'load-index.php', array( $this, 'setup' ) );
	}

	/**
	 * Swap the Welcome panel for ours, for the roles allowed.
	 *
	 * @return void
	 */
	public function setup() {
		if ( ! $this->allowed() || ! $this->content_id() ) {
			return;
		}

		add_action( 'admin_enqueue_scripts', array( $this, 'enqueue' ) );

		if ( ! $this->dismissible() ) {
			// WordPress hides the panel for users who dismissed it; not this one.
			add_filter( 'get_user_metadata', array( $this, 'force_show' ), 10, 3 );
		}

		if ( current_user_can( 'edit_theme_options' ) ) {
			remove_action( 'welcome_panel', 'wp_welcome_panel' );
			add_action( 'welcome_panel', array( $this, 'render' ) );
		} else {
			// WordPress prints the Welcome panel only for edit_theme_options;
			// everyone else gets it as a notice, moved into place by the script.
			add_action( 'admin_notices', array( $this, 'render_fallback' ) );
		}
	}

	/**
	 * @return void
	 */
	public function enqueue() {
		$base = PXLBSADMINIFY_ASSETS . 'admin/modules/custom-welcome-panel/custom-welcome-panel';

		wp_enqueue_style( 'pxlbsadminify-custom-welcome-panel', $base . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
		wp_enqueue_script( 'pxlbsadminify-custom-welcome-panel', $base . Utils::assets_ext( '.js' ), array(), PXLBSADMINIFY_VER, true );
	}

	/**
	 * Keep show_welcome_panel on while the panel cannot be dismissed.
	 *
	 * @param mixed  $value    Short-circuit value.
	 * @param int    $user_id  User id.
	 * @param string $meta_key Meta key.
	 * @return mixed
	 */
	public function force_show( $value, $user_id, $meta_key ) {
		return 'show_welcome_panel' === $meta_key ? array( '1' ) : $value;
	}

	/**
	 * Inside WordPress's Welcome panel container.
	 *
	 * @return void
	 */
	public function render() {
		echo '<div class="adminify-welcome-panel">';

		// dashboard.js hides the panel and saves show_welcome_panel on click.
		if ( $this->dismissible() ) {
			printf(
				'<a class="welcome-panel-close" href="%s">%s</a>',
				esc_url( admin_url( '?welcome=0' ) ),
				esc_html__( 'Dismiss', 'adminify' )
			);
		}

		$this->render_content();

		echo '</div>';
	}

	/**
	 * As a notice, for users WordPress shows no Welcome panel to.
	 *
	 * @return void
	 */
	public function render_fallback() {
		echo '<div class="welcome-panel adminify-welcome-panel adminify-welcome-panel--fallback">';
		$this->render_content();
		echo '</div>';
	}

	/**
	 * The chosen page or template.
	 *
	 * @return void
	 */
	private function render_content() {
		$settings = $this->settings();
		$id       = $this->content_id();

		switch ( $settings['template_type'] ) {
			case 'elementor_template':
			case 'elementor_section':
			case 'elementor_container':
			case 'elementor_widget':
				if ( class_exists( '\Elementor\Plugin' ) ) {
					$frontend = \Elementor\Plugin::$instance->frontend;
					$frontend->register_styles();
					$frontend->enqueue_styles();
					echo Utils::kses_custom( $frontend->get_builder_content_for_display( $id, true ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses_custom() is a wp_kses() wrapper.
					$frontend->register_scripts();
					$frontend->enqueue_scripts();
				}
				break;

			case 'oxygen_template':
				echo Utils::kses_custom( do_shortcode( (string) get_post_meta( $id, 'ct_builder_shortcodes', true ) ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kses_custom() is a wp_kses() wrapper.
				break;

			// A page, or any post another type resolves to: shown in a frame.
			default:
				// ?bknd=1 drops the admin bar, header and footer (Shared\EmbedFrame).
				printf(
					'<iframe class="adminify-welcome-panel__frame" src="%s" style="height:%dpx" title="%s"></iframe>',
					esc_url( add_query_arg( 'bknd', 1, get_permalink( $id ) ) ),
					absint( max( 100, (int) $settings['panel_height'] ) ),
					esc_attr( get_the_title( $id ) )
				);
				break;
		}
	}

	/**
	 * Post id behind the chosen type, 0 when none is set or it is gone.
	 *
	 * @return int
	 */
	private function content_id() {
		$settings = $this->settings();
		$type     = (string) $settings['template_type'];

		if ( isset( self::ID_KEYS[ $type ] ) ) {
			$id = (int) $settings[ self::ID_KEYS[ $type ] ];
		} else {
			/**
			 * The post id for a template type the free module does not know; 0 for none.
			 *
			 * @param int    $id       Post id.
			 * @param string $type     Template type.
			 * @param array  $settings The module's settings.
			 */
			$id = (int) apply_filters( 'pxlbsadminify_module/admin/custom_welcome_panel/content_id', 0, $type, $settings );
		}

		return $id > 0 && 'publish' === get_post_status( $id ) ? $id : 0;
	}

	/**
	 * Whether the current user has one of the chosen roles (any, when none are chosen).
	 *
	 * @return bool
	 */
	private function allowed() {
		$roles = array_filter( (array) $this->settings()['user_roles'] );

		return ! $roles || (bool) array_intersect( wp_get_current_user()->roles, $roles );
	}

	/**
	 * Whether the panel shows a Dismiss link. Always, unless Pro turns it off.
	 *
	 * @return bool
	 */
	private function dismissible() {
		return (bool) apply_filters( 'pxlbsadminify_module/admin/custom_welcome_panel/dismissible', true );
	}

	/**
	 * Saved Elementor templates of one type.
	 *
	 * @param string|string[] $type page, section, widget, or several template types.
	 * @return array<int, array<string, string>>
	 */
	private static function elementor_list( $type ) {
		$list = array();

		foreach ( self::get_page_templates( $type ) as $id => $name ) {
			$list[] = array(
				'slug'  => (string) $id,
				'label' => (string) $name,
			);
		}

		return $list;
	}

	private static function get_page_templates( $type = '' ) {
		$args = array(
			'post_type'      => 'elementor_library',
			'posts_per_page' => -1,
		);

		if ( $type ) {
			$args['tax_query'] = array( // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_tax_query -- intentional taxonomy filter on an admin-side query.
				array(
					'taxonomy' => 'elementor_library_type',
					'field'    => 'slug',
					'terms'    => $type,
				),
			);
		}

		$page_templates = get_posts( $args );

		$options = array();

		if ( ! empty( $page_templates ) && ! is_wp_error( $page_templates ) ) {
			foreach ( $page_templates as $post ) {
				$options[ $post->ID ] = $post->post_title;
			}
		}
		return $options;
	}
}
