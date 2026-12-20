<?php
/**
 * UI Builder themes REST controller.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Rest;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\AdminUiBuilder;
use PXLBSAdminify\Inc\Admin\Shared\Pro;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Resolver;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\ThemeRepository;
use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder\Widgets\WpDashboard;
use WP_Error;
use WP_REST_Request;

/**
 * REST routes under adminify/v2/ui-builder: themes CRUD, order, publish, and /resolve.
 * Validating theme data is ThemeSchema's job; storage is ThemeRepository's.
 */
class ThemesController extends BuilderController {

	const USER_COUNTS = 'pxlbsadminify_ui_builder_user_counts';

	/**
	 * {@inheritDoc}
	 */
	public function register_routes(): void {
		$permission = array( $this, 'permission_check' );

		register_rest_route(
			$this->namespace(),
			'/ui-builder/themes',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'list_themes' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'POST',
					'callback'            => array( $this, 'create_theme' ),
					'permission_callback' => $permission,
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/ui-builder/themes/order',
			array(
				'methods'             => 'PUT',
				'callback'            => array( $this, 'reorder_themes' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$this->namespace(),
			'/ui-builder/themes/(?P<id>\d+)',
			array(
				array(
					'methods'             => 'GET',
					'callback'            => array( $this, 'get_theme' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'PUT',
					'callback'            => array( $this, 'save_theme' ),
					'permission_callback' => $permission,
				),
				array(
					'methods'             => 'DELETE',
					'callback'            => array( $this, 'delete_theme' ),
					'permission_callback' => $permission,
				),
			)
		);

		register_rest_route(
			$this->namespace(),
			'/ui-builder/themes/(?P<id>\d+)/publish',
			array(
				'methods'             => 'POST',
				'callback'            => array( $this, 'publish_theme' ),
				'permission_callback' => $permission,
			)
		);

		register_rest_route(
			$this->namespace(),
			'/ui-builder/resolve',
			array(
				'methods'             => 'GET',
				'callback'            => array( $this, 'resolve' ),
				'permission_callback' => $permission,
				'args'                => array(
					'user_id' => array(
						'required'          => true,
						'sanitize_callback' => 'absint',
					),
				),
			)
		);
	}

	/**
	 * The Themes screen's data in one request.
	 */
	public function list_themes() {
		$counts  = $this->user_counts();
		$themes  = ThemeRepository::all();
		$presets = $this->presets();

		// Roles some other Live theme claims: the fallback does not reach them.
		$claimed = array();
		foreach ( $themes as $theme ) {
			if ( 'publish' === $theme['status'] && ! $theme['fallback'] && $theme['published'] ) {
				$claimed = array_merge( $claimed, $theme['published']['audience']['roles'] );
			}
		}
		$claimed = array_unique( $claimed );

		$rows = array();
		foreach ( $themes as $theme ) {
			$data = 'publish' === $theme['status'] && $theme['published'] ? $theme['published'] : $theme['draft'];

			if ( $theme['fallback'] ) {
				$users = max( 0, $counts['total'] - $this->sum_roles( $counts, $claimed ) );
			} else {
				$users = $this->sum_roles( $counts, $data['audience']['roles'] ) + count( $data['audience']['users'] );
			}

			$rows[] = array(
				'id'            => $theme['id'],
				'name'          => $theme['name'],
				'status'        => $theme['status'],
				'order'         => $theme['order'],
				'fallback'      => $theme['fallback'],
				'version'       => $theme['version'],
				'revision'      => $theme['revision'],
				// Live, with a draft that differs from what is published.
				'unpublished'   => 'publish' === $theme['status'] && null !== $theme['published'] && $theme['published'] !== $theme['draft'],
				'mode'          => $data['mode'],
				'shell'         => (string) ( $data['desktop']['shell'] ?? '' ),
				'layout'        => $data['layout'],
				'color_preset'  => $data['color_preset'],
				'custom_colors' => $data['custom_colors'],
				'palette'       => $this->palette( $data, $presets ),
				'audience'      => $data['audience'],
				'users'         => $users,
			);
		}

		$roles = array();
		foreach ( wp_roles()->roles as $slug => $role ) {
			$roles[] = array(
				'slug'  => (string) $slug,
				'label' => translate_user_role( $role['name'] ),
				'count' => (int) ( $counts['roles'][ $slug ] ?? 0 ),
			);
		}

		return $this->respond(
			array(
				'themes'      => $rows,
				'roles'       => $roles,
				'kits'        => array_values( $this->kits() ),
				'presets'     => $presets,
				'presetNames' => AdminUiBuilder::PRESETS,
				// Every preset's colours, for its tile; whether it may be used is `presets`.
				'previews'    => $this->presets( true ),
				'wpSchemes'   => $this->wp_schemes(),
				// For Visible For: the newest users, and every one a theme names. Users are Pro's to pick.
				'users'       => (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/audience_users', array(), $themes ),
			)
		);
	}

	/**
	 * WordPress's admin colour schemes, plugins' included, for the WordPress preset's tiles.
	 *
	 * @return array<int, array{slug: string, label: string, colors: string[]}>
	 */
	private function wp_schemes(): array {
		global $_wp_admin_css_colors;
		// Registered on admin_init, which a REST request skips.
		if ( empty( $_wp_admin_css_colors ) ) {
			register_admin_color_schemes();
		}

		$schemes = array();
		foreach ( (array) $_wp_admin_css_colors as $slug => $scheme ) {
			$schemes[] = array(
				'slug'   => (string) $slug,
				'label'  => (string) $scheme->name,
				'colors' => array_values( array_map( 'strval', (array) $scheme->colors ) ),
			);
		}

		return $schemes;
	}

	/**
	 * Create a theme: blank, from a starter kit (`kit`), or a copy (`from`).
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function create_theme( WP_REST_Request $request ) {
		// Free: one theme, the fallback; a second is Pro.
		if ( ! Pro::is_active() && ThemeRepository::all() ) {
			return new WP_Error( 'rest_forbidden', __( 'More than one theme is a Pro feature.', 'adminify' ), array( 'status' => 403 ) );
		}

		$body = (array) $request->get_json_params();
		$name = isset( $body['name'] ) && is_string( $body['name'] ) ? $body['name'] : '';
		$data = array();

		if ( ! empty( $body['from'] ) ) {
			$source = ThemeRepository::find( absint( $body['from'] ) );
			if ( ! $source ) {
				return new WP_Error( 'rest_not_found', __( 'Theme not found.', 'adminify' ), array( 'status' => 404 ) );
			}
			$data = $source['draft'];
			// A copy starts unassigned, so it can never take over the original's users.
			$data['audience'] = array();
			if ( '' === $name ) {
				/* translators: %s: name of the theme being copied. */
				$name = sprintf( __( '%s (copy)', 'adminify' ), $source['name'] );
			}
		} elseif ( ! empty( $body['kit'] ) && is_string( $body['kit'] ) ) {
			$kits = $this->kits();
			$kit  = $kits[ $body['kit'] ] ?? null;
			if ( $kit ) {
				$data = (array) $kit['data'];
				if ( '' === $name ) {
					$name = (string) $kit['title'];
				}
			}
		} else {
			// A blank theme starts on the Classic layout, in its first preset.
			$data = array(
				'layout'       => 'classic',
				'color_preset' => 'preset1',
			);
		}

		// Who sees a new theme, from the New Theme dialog; ThemeSchema::sanitize() cleans it.
		if ( empty( $body['from'] ) && isset( $body['audience'] ) && is_array( $body['audience'] ) ) {
			$data['audience'] = $body['audience'];
		}

		$id = ThemeRepository::create( $name, $data );
		if ( is_wp_error( $id ) ) {
			return $id;
		}

		// Seeded like a read: the builder opens a new theme on this answer,
		// without asking again.
		return $this->respond( $this->seeded( (array) ThemeRepository::find( $id ) ) );
	}

	/**
	 * One theme, draft and published.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function get_theme( WP_REST_Request $request ) {
		$theme = ThemeRepository::find( absint( $request['id'] ) );

		if ( ! $theme ) {
			return new WP_Error( 'rest_not_found', __( 'Theme not found.', 'adminify' ), array( 'status' => 404 ) );
		}

		return $this->respond( $this->seeded( $theme ) );
	}

	/**
	 * A theme with no dashboard opens on the site's current Dashboard, in the response only.
	 * The stored theme keeps its empty dashboard until the builder saves.
	 *
	 * @param array<string, mixed> $theme A theme, as ThemeRepository returns it.
	 * @return array<string, mixed>
	 */
	private function seeded( array $theme ): array {
		if ( empty( $theme['draft']['frames']['dashboard']['children'] ) ) {
			$seed = WpDashboard::seed();

			if ( $seed ) {
				$theme['draft']['frames']['dashboard']['children'] = $seed;
				$theme['seeded_dashboard']                         = true;
			}
		}

		return $theme;
	}

	/**
	 * Save a theme's name, draft data, status or fallback.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function save_theme( WP_REST_Request $request ) {
		$body = $request->get_json_params();
		if ( ! is_array( $body ) ) {
			return new WP_Error( 'rest_invalid_param', __( 'Expected a JSON object.', 'adminify' ), array( 'status' => 400 ) );
		}

		$patch = array_intersect_key(
			$body,
			array_flip( array( 'name', 'data', 'status', 'fallback', 'revision' ) )
		);
		if ( isset( $patch['data'] ) && ! is_array( $patch['data'] ) ) {
			return new WP_Error( 'rest_invalid_param', __( 'Theme data must be an object.', 'adminify' ), array( 'status' => 400 ) );
		}

		$saved = ThemeRepository::save( absint( $request['id'] ), $patch );

		return is_wp_error( $saved ) ? $saved : $this->respond( $saved );
	}

	/**
	 * Make a theme's draft Live.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function publish_theme( WP_REST_Request $request ) {
		$published = ThemeRepository::publish( absint( $request['id'] ) );

		return is_wp_error( $published ) ? $published : $this->respond( $published );
	}

	/**
	 * Delete a theme.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function delete_theme( WP_REST_Request $request ) {
		$deleted = ThemeRepository::delete( absint( $request['id'] ) );

		return is_wp_error( $deleted ) ? $deleted : $this->respond( array( 'deleted' => true ) );
	}

	/**
	 * Set the list order.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function reorder_themes( WP_REST_Request $request ) {
		$body = (array) $request->get_json_params();
		if ( empty( $body['ids'] ) || ! is_array( $body['ids'] ) ) {
			return new WP_Error( 'rest_invalid_param', __( 'Expected a list of theme ids.', 'adminify' ), array( 'status' => 400 ) );
		}

		ThemeRepository::reorder( $body['ids'] );

		return $this->respond( array( 'ordered' => true ) );
	}

	/**
	 * Which theme a user gets.
	 *
	 * @param WP_REST_Request $request Current request.
	 * @return \WP_REST_Response|WP_Error
	 */
	public function resolve( WP_REST_Request $request ) {
		$user = get_userdata( (int) $request['user_id'] );
		if ( ! $user ) {
			return new WP_Error( 'rest_not_found', __( 'User not found.', 'adminify' ), array( 'status' => 404 ) );
		}

		return $this->respond( array( 'theme' => Resolver::for_user( $user ) ) );
	}

	/**
	 * Starter kits, keyed by id.
	 *
	 * @return array<string, array<string, mixed>>
	 */
	private function kits(): array {
		$kits = array(
			'agency-minimal' => array(
				'id'     => 'agency-minimal',
				'accent' => '#5754d2',
				'title'  => __( 'Agency Minimal', 'adminify' ),
				'hint'   => __( 'Hidden menu, one page', 'adminify' ),
				'data'   => array( 'layout' => 'minimal' ),
			),
			'content-studio' => array(
				'id'     => 'content-studio',
				'accent' => '#0ea5e9',
				'title'  => __( 'Content Studio', 'adminify' ),
				'hint'   => __( 'Sidebar + editorial', 'adminify' ),
				'data'   => array( 'layout' => 'classic' ),
			),
			'store-ops'      => array(
				'id'     => 'store-ops',
				'accent' => '#a855f7',
				'title'  => __( 'Store Ops', 'adminify' ),
				'hint'   => __( 'Rail + WooCommerce', 'adminify' ),
				'data'   => array( 'layout' => 'rail' ),
			),
			'blank'          => array(
				'id'     => 'blank',
				'accent' => '#71717a',
				'title'  => __( 'Blank', 'adminify' ),
				'hint'   => __( 'Empty canvas', 'adminify' ),
				'data'   => array( 'layout' => 'default' ),
			),
		);

		/**
		 * Filter the starter kits offered on the Themes screen.
		 *
		 * @since 5.0.0
		 *
		 * @param array $kits Keyed by id; each has id, title, hint and data
		 *                    (theme data, sanitised when a theme is created from it).
		 */
		return (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/starter_kits', $kits );
	}

	/**
	 * The colour presets this site may use, reduced to the colours the builder draws with.
	 * Same filter as Admin UI Builder, so Pro presets appear exactly when they are usable there.
	 *
	 * @param bool $any_licence Every preset whose colours this build has, for drawing tiles: Pro's too.
	 * @return array<string, array<string, string>>
	 */
	private function presets( bool $any_licence = false ): array {
		$presets = (array) apply_filters( 'pxlbsadminify_module/admin/admin_ui_builder/admin_theme_presets', AdminUiBuilder::FREE_PRESETS );
		$out     = array();

		foreach ( $presets as $name => $vars ) {
			$out[ (string) $name ] = $this->palette_colours( (array) $vars );
		}

		// Every Pro preset's colours, beside the free ones: Pro presets reach the filter only with the
		// module's Pro half on, but a theme may use them with it off, and a tile is drawn from them.
		if ( $any_licence || Pro::is_active() ) {
			foreach ( AdminUiBuilder::PRESET2 as $name => $vars ) {
				$out[ $name ] = $out[ $name ] ?? $this->palette_colours( $vars );
			}

			foreach ( AdminUiBuilder::PRO_PRESET_COLOURS as $name => $colours ) {
				if ( isset( $out[ $name ] ) ) {
					continue;
				}

				list( $primary, $border, $background ) = $colours;

				// A Pro preset's table holds three colours; the rest of the
				// palette is drawn from them, as the preset's own CSS does.
				$out[ (string) $name ] = array(
					'bg'               => '#F9F9F9',
					'primary'          => (string) $primary,
					'menu'             => (string) $background,
					'text'             => '#ffffff',
					'menuHighlight'    => (string) $primary,
					'border'           => (string) $border,
					'submenu'          => (string) $background,
					'submenuText'      => '#ffffff',
					'submenuHighlight' => (string) $primary,
					'notif'            => (string) $primary,
					'link'             => (string) $primary,
					'button'           => (string) $primary,
					'input'            => '#ffffff',
				);
			}
		}

		return $out;
	}

	/**
	 * The palette a set of --pxlbsadminify-* variables draws with.
	 * Every preset defines these, so a theme naming none still gets real colours, not blanks.
	 *
	 * @param array<string, string> $vars CSS variables.
	 * @return array<string, string>
	 */
	private function palette_colours( array $vars ): array {
		$fallback = AdminUiBuilder::FREE_PRESETS['preset1'];
		// $spare: colours no preset carries (link, button, field); CSS falls back to the accent.
		$pick = static function ( string $name, string $spare = '' ) use ( $vars, $fallback ): string {
			return (string) ( $vars[ $name ] ?? $fallback[ $name ] ?? $spare );
		};

		// What the three below fall back to, exactly as the CSS does.
		$accent = $pick( '--pxlbsadminify-primary' );

		return array(
			'bg'               => $pick( '--pxlbsadminify-preset-background' ),
			'primary'          => $accent,
			'menu'             => $pick( '--pxlbsadminify-menu-bg' ),
			'text'             => $pick( '--pxlbsadminify-menu-text-color' ),
			'menuHighlight'    => $pick( '--pxlbsadminify-menu-active-bg' ),
			'border'           => $pick( '--pxlbsadminify-menu-border' ),
			'submenu'          => $pick( '--pxlbsadminify-submenu-wrapper-bg' ),
			'submenuText'      => $pick( '--pxlbsadminify-submenu-text-color' ),
			'submenuHighlight' => $pick( '--pxlbsadminify-submenu-active-bg' ),
			'notif'            => $pick( '--pxlbsadminify-notif-bg-color' ),
			'link'             => $pick( '--pxlbsadminify-link-color', $accent ),
			'button'           => $pick( '--pxlbsadminify-button-bg', $accent ),
			'input'            => $pick( '--pxlbsadminify-input-bg', '#ffffff' ),
		);
	}

	/**
	 * The colours a theme draws with: its custom colours, or its preset's.
	 *
	 * @param array<string, mixed>                 $data    Theme data.
	 * @param array<string, array<string, string>> $presets As presets() returns them.
	 * @return array<string, string>
	 */
	private function palette( array $data, array $presets ): array {
		if ( 'custom' === $data['color_preset'] ) {
			return $this->palette_colours( (array) $data['custom_colors'] );
		}

		return $presets[ $data['color_preset'] ] ?? $presets['preset1'];
	}

	/**
	 * Users per role and in total, cached for ten minutes: count_users()
	 * scans the users table.
	 *
	 * @return array{total: int, roles: array<string, int>}
	 */
	private function user_counts(): array {
		$cached = get_transient( self::USER_COUNTS );
		if ( is_array( $cached ) ) {
			return $cached;
		}

		$counted = count_users();
		$counts  = array(
			'total' => (int) $counted['total_users'],
			'roles' => array_map( 'intval', (array) $counted['avail_roles'] ),
		);

		set_transient( self::USER_COUNTS, $counts, 10 * MINUTE_IN_SECONDS );

		return $counts;
	}

	/**
	 * @param array{total: int, roles: array<string, int>} $counts Counts.
	 * @param string[]                                     $roles  Role slugs.
	 * @return int
	 */
	private function sum_roles( array $counts, array $roles ): int {
		$sum = 0;
		foreach ( $roles as $role ) {
			$sum += (int) ( $counts['roles'][ $role ] ?? 0 );
		}

		return $sum;
	}
}
