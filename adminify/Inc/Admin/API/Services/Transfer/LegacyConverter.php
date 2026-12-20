<?php
/**
 * v4 settings → v5 bundle.
 *
 * @package PXLBSAdminify\Inc\Admin\API\Services\Transfer
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\API\Services\Transfer;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Converts a v4 settings array (option or export file) into a v5 bundle for migration and import.
 * Only keys v4 actually saved are converted, so applying it never resets anything to a default.
 */
class LegacyConverter {

	/**
	 * v4 top-level keys this converter understands. A file carrying none of
	 * them is not a v4 export.
	 */
	/** v4's logo sizes as it shipped them: not customised, so v5's own size is kept. */
	const LOGO_SIZES = array(
		'light' => array( 120, 32 ),
		'dark'  => array( 150, 45 ),
	);

	const KNOWN_KEYS = array( 'white_label', 'folders', 'post_duplicator', 'menu_duplicator', 'admin_pages', 'disable_gutenberg', 'screen_help_tab', 'admin_menu_editor', 'admin_ui', 'adminify_theme', 'hide_notices', 'hide_notices_non_admin', 'other_notices', 'post_status_bg_colors', 'post_types_order', 'security_feed', 'disable_comments', 'users_security', 'custom_admin_columns', 'custom_gravatar', 'media_attachments', 'security_head', 'security_rest_api', 'disable_embeds', 'heartbeat_api', 'performance', 'post_archives', 'menu_layout_settings', 'remove_widgets', 'dashboard_widget_types', 'admin_favicon_logo', 'admin_general_google_font', 'light_dark_mode', 'admin_bar_dark_light_btn', 'devtools_tabs', 'redirect_urls_fields', 'body_fields' );

	/** v4 white label defaults: copying them would read as a rebrand. */
	const DEFAULT_NAMES   = array( 'Adminify', 'Adminify Pro', 'WP Adminify' );
	const DEFAULT_AUTHOR  = 'Jewel Theme';
	const DEFAULT_URL     = 'wpadminify.com';
	const DEFAULT_HOWDY   = 'Howdy';
	const DEFAULT_DESC_AT = 'Adminify is a powerful plugin';

	/** Ids v5 accepts for the white label list fields. */
	const ADMINBAR_ITEMS = array( 'wp_logo', 'site_name', 'comments', 'updates', 'new_content' );
	const FOOTER_ITEMS   = array( 'ip_address', 'php_version', 'wp_version', 'memory_usage', 'memory_limit', 'memory_available' );
	const ACTION_LINKS   = array( 'upgrade', 'activate_license', 'settings', 'account' );

	/**
	 * Whether an array looks like v4 settings.
	 *
	 * @param mixed $data Decoded file or option.
	 * @return bool
	 */
	public static function is_v4( $data ) {
		return is_array( $data ) && (bool) array_intersect( self::KNOWN_KEYS, array_keys( $data ) );
	}

	/**
	 * Convert v4 settings.
	 *
	 * @param array $v4 v4 settings array.
	 * @return array Bundle (modules, white_label) — see Bundle::build().
	 */
	public static function convert( array $v4 ) {
		$bundle = Bundle::envelope( array( 'modules', 'white_label' ), '4.x' );

		$bundle['modules'] = self::modules( $v4 );

		$white_label = isset( $v4['white_label'] ) && is_array( $v4['white_label'] ) ? self::white_label( $v4['white_label'] ) : null;
		if ( $white_label ) {
			$bundle['white_label'] = $white_label;
		} else {
			$bundle['scopes'] = array( 'modules' );
		}

		return $bundle;
	}

	/**
	 * One v4 logo mode (admin_ui_light_mode / admin_ui_dark_mode) as ThemeSchema::logo_mode() keeps it.
	 * Only what v4 has set: the light mode's image and text are logo_image / logo_text already.
	 *
	 * @param array  $mode v4 mode.
	 * @param string $name 'light' or 'dark'.
	 * @return array<string, mixed>
	 */
	private static function logo_mode( array $mode, string $name ): array {
		$out   = array();
		$media = static function ( $value ): array {
			return is_array( $value ) && ! empty( $value['url'] ) ? array( absint( $value['id'] ?? 0 ), esc_url_raw( (string) $value['url'] ) ) : array();
		};

		if ( 'dark' === $name ) {
			$image = $media( $mode['admin_ui_dark_logo'] ?? null );
			if ( $image ) {
				[$out['id'], $out['url']] = $image;
			}
			if ( isset( $mode['admin_ui_dark_logo_text'] ) && is_string( $mode['admin_ui_dark_logo_text'] ) ) {
				$out['text'] = sanitize_text_field( $mode['admin_ui_dark_logo_text'] );
			}
		}

		$mini = $media( $mode[ 'mini_admin_ui_' . $name . '_logo' ] ?? null );
		if ( $mini ) {
			[$out['mini_id'], $out['mini_url']] = $mini;
		}

		$size = $mode[ $name . '_logo_size' ] ?? null;
		if ( is_array( $size ) && 'px' === ( $size['unit'] ?? 'px' ) ) {
			$width  = absint( $size['width'] ?? 0 );
			$height = absint( $size['height'] ?? 0 );
			if ( array( $width, $height ) !== self::LOGO_SIZES[ $name ] ) {
				$out['width']  = $width;
				$out['height'] = $height;
			}
		}

		// v4's typography field: font-family, font-weight, font-size, letter-spacing, color.
		$typo = $mode[ 'admin_ui_' . $name . '_logo_text_typo' ] ?? null;
		if ( is_array( $typo ) ) {
			$keys = array(
				'font-family'    => 'font_family',
				'font-weight'    => 'font_weight',
				'font-size'      => 'font_size',
				'letter-spacing' => 'letter_spacing',
				'color'          => 'color',
			);
			// v4's typography field also saved weights as words.
			$words = array(
				'normal' => '400',
				'bold'   => '700',
			);
			foreach ( $keys as $from => $to ) {
				if ( isset( $typo[ $from ] ) && '' !== $typo[ $from ] ) {
					$out[ $to ] = sanitize_text_field( (string) $typo[ $from ] );
				}
			}
			if ( isset( $out['font_weight'] ) ) {
				$out['font_weight'] = $words[ $out['font_weight'] ] ?? $out['font_weight'];
			}
		}

		// ThemeSchema::logo_mode() checks each value once the theme is made (UiBuilderMigration).
		return $out;
	}

	/**
	 * Admin Menu Editor: the v4 menu editor's menu, or [] when v4 left it as
	 * WordPress has it.
	 *
	 * @param array $v4 v4 settings.
	 * @return array{enabled?:bool,settings?:array}
	 */
	private static function admin_menu_editor( array $v4 ) {
		// The menu: slug => {name, link, icon, order, separator, external_link,
		// hidden_for[], submenu: {slug => {name, link, order, …}}}.
		$menu = $v4['admin_menu_editor'] ?? null;
		if ( ! is_array( $menu ) || ! $menu || array_key_exists( 0, $menu ) ) {
			return array();
		}

		// v4 had no switch — the editor always applied — so the module is on
		// when it holds a menu.
		$entries = self::menu_entries( $menu, true );

		return $entries ? array(
			'enabled'  => true,
			'settings' => array( 'menu' => $entries ),
		) : array();
	}

	/**
	 * Admin UI Builder's Default UI: v4's menu layout settings — type, mode,
	 * submenu style and menu_styles — as v5 settings, v4 keys only.
	 *
	 * @param array $v4 v4 settings.
	 * @return array<string, mixed>
	 */
	private static function default_ui( array $v4 ) {
		$settings = array();

		$layout = isset( $v4['menu_layout_settings'] ) && is_array( $v4['menu_layout_settings'] ) ? $v4['menu_layout_settings'] : array();

		if ( isset( $layout['layout_type'] ) ) {
			$settings['menu_type'] = 'horizontal' === $layout['layout_type'] ? 'horizontal' : 'vertical';
		}
		if ( isset( $layout['menu_mode'] ) ) {
			$modes                 = array(
				'icon_menu' => 'folded',
				'rounded'   => 'rounded',
			);
			$settings['menu_mode'] = $modes[ $layout['menu_mode'] ] ?? 'default';
		}
		if ( isset( $layout['menu_hover_submenu'] ) ) {
			$settings['submenu_style'] = in_array( $layout['menu_hover_submenu'], array( 'accordion', 'toggle', 'two_step' ), true ) ? $layout['menu_hover_submenu'] : 'default';
		}

		$styles = isset( $layout['menu_styles'] ) && is_array( $layout['menu_styles'] ) ? $layout['menu_styles'] : array();
		$typo   = isset( $styles['menu_typography'] ) && is_array( $styles['menu_typography'] ) ? $styles['menu_typography'] : array();
		foreach ( array(
			'font-size'      => 'font_size',
			'line-height'    => 'line_height',
			'letter-spacing' => 'letter_spacing',
		) as $old => $new ) {
			if ( isset( $typo[ $old ] ) && is_numeric( $typo[ $old ] ) ) {
				$settings[ $new ] = (string) (float) $typo[ $old ];
			}
		}
		foreach ( array(
			'menu_vertical_padding'  => 'parent_vertical_padding',
			'submenu_vertical_space' => 'sub_vertical_padding',
		) as $old => $new ) {
			if ( isset( $styles[ $old ] ) && is_numeric( $styles[ $old ] ) ) {
				$settings[ $new ] = (string) (float) $styles[ $old ];
			}
		}
		foreach ( array(
			'menu_wrapper_padding'    => 'wrapper_padding',
			'submenu_wrapper_padding' => 'sub_wrapper_padding',
		) as $old => $new ) {
			$padding = self::px_padding( $styles[ $old ] ?? null );
			if ( $padding ) {
				$settings[ $new ] = $padding;
			}
		}
		$colors = array(
			'parent_menu_colors' => array(
				'parent_colors',
				array(
					'wrap_bg'      => 'wrap_bg',
					'hover_bg'     => 'hover_bg',
					'text_color'   => 'text_color',
					'text_hover'   => 'text_hover',
					'active_bg'    => 'active_bg',
					'active_color' => 'active_color',
				),
			),
			'sub_menu_colors'    => array(
				'sub_colors',
				array(
					'wrap_bg'      => 'wrap_bg',
					'hover_bg'     => 'hover_bg',
					'text_color'   => 'text_color',
					'text_hover'   => 'text_hover',
					'active_bg'    => 'active_bg',
					'active_color' => 'active_color',
				),
			),
			'notif_colors'       => array(
				'notification_colors',
				array(
					'notif_bg'    => 'bg',
					'notif_color' => 'color',
				),
			),
		);
		foreach ( $colors as $old => list($new, $keys) ) {
			$group = array();
			foreach ( $keys as $from => $to ) {
				$color = sanitize_hex_color( (string) ( $styles[ $old ][ $from ] ?? '' ) );
				if ( $color ) {
					$group[ $to ] = $color;
				}
			}
			if ( $group ) {
				$settings[ $new ] = $group;
			}
		}

		return $settings;
	}

	/**
	 * v4 menu editor groups as v5 entries, in v4's order.
	 *
	 * @param array $groups   slug => settings.
	 * @param bool  $top_level Whether these are top-level items.
	 * @return array<int, array<string, mixed>>
	 */
	private static function menu_entries( array $groups, $top_level ) {
		$rows = array();
		$i    = 0;
		foreach ( $groups as $slug => $group ) {
			if ( is_array( $group ) ) {
				$order  = isset( $group['order'] ) && is_numeric( $group['order'] ) ? (float) $group['order'] : PHP_INT_MAX;
				$rows[] = array( $order, $i++, (string) $slug, $group );
			}
		}
		usort(
			$rows,
			function ( $a, $b ) {
				return array( $a[0], $a[1] ) <=> array( $b[0], $b[1] );
			}
		);

		$entries = array();
		foreach ( $rows as list(, , $slug, $group) ) {
			$entry = array(
				'id'         => sanitize_text_field( $slug ),
				'name'       => sanitize_text_field( (string) ( $group['name'] ?? '' ) ),
				'url'        => sanitize_text_field( (string) ( $group['link'] ?? '' ) ),
				'hidden'     => false,
				'hidden_for' => self::menu_rules( $group['hidden_for'] ?? array() ),
				'new_window' => ! empty( $group['external_link'] ),
				'custom'     => 0 === strpos( $slug, $top_level ? 'adminify-custom-menu-' : 'adminify-custom-submenu' ),
			);

			if ( $top_level ) {
				$entry += array(
					'type'            => 'item',
					'icon'            => sanitize_text_field( (string) ( $group['icon'] ?? '' ) ),
					'separator_below' => ! empty( $group['separator'] ),
					'submenu'         => isset( $group['submenu'] ) && is_array( $group['submenu'] ) ? self::menu_entries( $group['submenu'], false ) : array(),
				);
			}

			$entries[] = $entry;
		}

		return $entries;
	}

	/**
	 * v4 "hidden for" values — role names ("Editor") or user logins — as v5
	 * rules: role slugs, and `user:<login>`.
	 *
	 * @param mixed $values v4 list.
	 * @return string[]
	 */
	private static function menu_rules( $values ) {
		$names = function_exists( 'wp_roles' ) ? array_change_key_case( array_flip( array_map( 'strtolower', wp_roles()->get_names() ) ) ) : array();
		$rules = array();

		foreach ( (array) $values as $value ) {
			$value = trim( (string) $value );
			$lower = strtolower( $value );
			if ( '' === $value || 'super admin' === $lower ) {
				continue;
			}
			if ( isset( $names[ $lower ] ) ) {
				$rules[] = (string) $names[ $lower ];
			} elseif ( in_array( $lower, $names, true ) ) {
				$rules[] = $lower;
			} else {
				$rules[] = 'user:' . sanitize_user( $value, true );
			}
		}

		return array_values( array_unique( $rules ) );
	}

	/**
	 * A v4 padding {top, right, bottom, left, unit} in px, or [] when unset or
	 * in a unit v5 does not offer.
	 *
	 * @param mixed $padding v4 value.
	 * @return array<string, string>
	 */
	private static function px_padding( $padding ) {
		if ( ! is_array( $padding ) || ( ! empty( $padding['unit'] ) && 'px' !== $padding['unit'] ) ) {
			return array();
		}

		$sides = array();
		foreach ( array( 'top', 'right', 'bottom', 'left' ) as $side ) {
			$sides[ $side ] = isset( $padding[ $side ] ) && is_numeric( $padding[ $side ] ) ? (string) (float) $padding[ $side ] : '';
		}

		return array_filter( $sides, 'strlen' ) ? $sides : array();
	}

	/**
	 * Module toggles and settings.
	 *
	 * @param array $v4 v4 settings.
	 * @return array<string, array{enabled?:bool,settings?:array}>
	 */
	private static function modules( array $v4 ) {
		$modules = array();

		// Folders — folders.enable_folders, .enable_for, .media.
		if ( isset( $v4['folders'] ) && is_array( $v4['folders'] ) ) {
			$folders = $v4['folders'];
			$entry   = array();
			if ( array_key_exists( 'enable_folders', $folders ) ) {
				$entry['enabled'] = ! empty( $folders['enable_folders'] );
			}
			if ( isset( $folders['enable_for'] ) && is_array( $folders['enable_for'] ) ) {
				$entry['settings']['enable_for'] = array_values( array_map( 'sanitize_key', $folders['enable_for'] ) );
			}
			if ( array_key_exists( 'media', $folders ) ) {
				$entry['settings']['media'] = ! empty( $folders['media'] );
			}
			$modules['productivity/folders'] = $entry;
		}

		// Post Duplicator — post_duplicator.enable_post_duplicator, .post_types, .taxonomies (Pro).
		if ( isset( $v4['post_duplicator'] ) && is_array( $v4['post_duplicator'] ) ) {
			$duplicator = $v4['post_duplicator'];
			$entry      = array();
			if ( array_key_exists( 'enable_post_duplicator', $duplicator ) ) {
				$entry['enabled'] = ! empty( $duplicator['enable_post_duplicator'] );
			}
			foreach ( array( 'post_types', 'taxonomies' ) as $key ) {
				if ( isset( $duplicator[ $key ] ) && is_array( $duplicator[ $key ] ) ) {
					$entry['settings'][ $key ] = array_values( array_map( 'sanitize_key', $duplicator[ $key ] ) );
				}
			}
			$modules['productivity/post-duplicator'] = $entry;
		}

		// Plain v4 toggles.
		foreach ( array(
			'menu_duplicator' => 'productivity/menu-duplicator',
			'admin_pages'     => 'admin/admin-pages',
			'security_feed'   => 'content/disable-feed-links',
			'disable_embeds'  => 'performance/disable-embeds',
		) as $key => $id ) {
			if ( array_key_exists( $key, $v4 ) && ! is_array( $v4[ $key ] ) ) {
				$modules[ $id ] = array( 'enabled' => ! empty( $v4[ $key ] ) );
			}
		}

		// Disable Gutenberg — .disable_gutenberg_enable, .disable_for[] of
		// 'block_editor' / 'remove_gutenberg_scripts'.
		if ( isset( $v4['disable_gutenberg'] ) && is_array( $v4['disable_gutenberg'] ) ) {
			$gutenberg = $v4['disable_gutenberg'];
			$entry     = array();
			if ( array_key_exists( 'disable_gutenberg_enable', $gutenberg ) ) {
				$entry['enabled'] = ! empty( $gutenberg['disable_gutenberg_enable'] );
			}
			if ( isset( $gutenberg['disable_for'] ) && is_array( $gutenberg['disable_for'] ) ) {
				$entry['settings'] = array(
					'disable_block_editor'   => in_array( 'block_editor', $gutenberg['disable_for'], true ),
					'remove_frontend_assets' => in_array( 'remove_gutenberg_scripts', $gutenberg['disable_for'], true ),
				);
			}
			$modules['content/disable-gutenberg'] = $entry;
		}

		// Hide Screen Options & Help Tab (Pro): v4's screen_help_tab list becomes two switches.
		if ( isset( $v4['screen_help_tab'] ) && is_array( $v4['screen_help_tab'] ) ) {
			$screen = $v4['screen_help_tab'];
			$entry  = array();
			if ( array_key_exists( 'enable_for_screen', $screen ) ) {
				$entry['enabled'] = ! empty( $screen['enable_for_screen'] );
			}
			// Always written: v5 hides both by default, v4 hid neither until ticked.
			$picked            = isset( $screen['screen_help_data'] ) && is_array( $screen['screen_help_data'] ) ? $screen['screen_help_data'] : array();
			$entry['settings'] = array(
				'hide_screen_options' => in_array( 'hide_screen_options', $picked, true ),
				'hide_help_tab'       => in_array( 'hide_help_tab', $picked, true ),
			);
			$modules['admin/hide-screen-options-help-tab'] = $entry;
		}

		// Hide Admin Notices (Pro): hide_notices or other_notices switches it on.
		// v4's "non-admin" checkbox becomes a role list, where empty means every role.
		if ( array_key_exists( 'hide_notices', $v4 ) || array_key_exists( 'other_notices', $v4 ) ) {
			$other = isset( $v4['other_notices'] ) && is_array( $v4['other_notices'] ) ? $v4['other_notices'] : array();
			$entry = array( 'enabled' => ! empty( $v4['hide_notices'] ) || ! empty( $other ) );
			if ( isset( $v4['other_notices'] ) && is_array( $v4['other_notices'] ) ) {
				$entry['settings'] = array(
					'remove_welcome_panel'      => in_array( 'welcome_panel', $other, true ),
					'remove_php_nag'            => in_array( 'php_nag', $other, true ),
					'hide_core_update_notice'   => in_array( 'core_update_notice', $other, true ),
					'hide_plugin_update_notice' => in_array( 'plugin_update_notice', $other, true ),
					'hide_theme_update_notice'  => in_array( 'theme_update_notice', $other, true ),
					'disable_site_health'       => in_array( 'site_health', $other, true ),
				);
			}
			if ( array_key_exists( 'hide_notices', $v4 ) ) {
				$entry['settings']['hide_notices'] = ! empty( $v4['hide_notices'] );
			}
			// "Notifications Icon" was the Adminify UI's (Customize): the same
			// icon, now the module's own.
			if ( array_key_exists( 'admin_bar_notif', $v4 ) ) {
				$entry['settings']['notification_icon'] = ! empty( $v4['admin_bar_notif'] );
			}
			if ( array_key_exists( 'hide_notices_non_admin', $v4 ) ) {
				$entry['settings']['user_roles'] = ! empty( $v4['hide_notices_non_admin'] ) ? array() : array( 'administrator' );
			}
			$modules['admin/hide-admin-notices'] = $entry;
		}

		// Featured Images in RSS Feed: v4's runtime read only thumbnails_rss_feed, so it alone decides.
		if ( isset( $v4['media_attachments'] ) && is_array( $v4['media_attachments'] ) && array_key_exists( 'thumbnails_rss_feed', $v4['media_attachments'] ) ) {
			$modules['media/featured-images-in-rss-feed'] = array( 'enabled' => ! empty( $v4['media_attachments']['thumbnails_rss_feed'] ) );
		}

		// Replace Media (Pro): v4 needed enable_media and media_replace both on, so this block decides.
		if ( isset( $v4['media_attachments'] ) && is_array( $v4['media_attachments'] ) ) {
			$media = $v4['media_attachments'];
			$entry = array();
			if ( array_key_exists( 'enable_media', $media ) || array_key_exists( 'media_replace', $media ) ) {
				$entry['enabled'] = ! empty( $media['enable_media'] ) && ! empty( $media['media_replace'] );
			}
			if ( isset( $media['media_replace_backup_limit'] ) && is_numeric( $media['media_replace_backup_limit'] ) ) {
				$entry['settings']['backup_limit'] = max( 1, (int) $media['media_replace_backup_limit'] );
			}
			$modules['media/replace-media'] = $entry;
		}

		// Custom Default Gravatars: v4's empty default row ("Avatar Name") is skipped.
		if ( isset( $v4['custom_gravatar'] ) && is_array( $v4['custom_gravatar'] ) ) {
			$gravatar = $v4['custom_gravatar'];
			$entry    = array();
			if ( array_key_exists( 'enable', $gravatar ) ) {
				$entry['enabled'] = ! empty( $gravatar['enable'] );
			}
			if ( isset( $gravatar['image'] ) && is_array( $gravatar['image'] ) ) {
				$avatars = array();
				foreach ( $gravatar['image'] as $row ) {
					$image = isset( $row['avatar_image'] ) && is_array( $row['avatar_image'] ) ? $row['avatar_image'] : array();
					if ( empty( $image['id'] ) && empty( $image['url'] ) ) {
						continue;
					}
					$avatars[] = array(
						'id'   => isset( $image['id'] ) ? (string) absint( $image['id'] ) : '',
						'url'  => isset( $image['url'] ) ? esc_url_raw( (string) $image['url'] ) : '',
						'name' => isset( $row['avatar_name'] ) ? sanitize_text_field( (string) $row['avatar_name'] ) : '',
					);
				}
				$entry['settings']['avatars'] = $avatars;
			}
			$modules['users_management/custom-default-gravatars'] = $entry;
		}

		// Custom admin columns: one v5 module per columns_data entry, on only when v4's enable was too.
		if ( isset( $v4['custom_admin_columns'] ) && is_array( $v4['custom_admin_columns'] ) ) {
			$columns = $v4['custom_admin_columns'];
			if ( array_key_exists( 'enable', $columns ) || array_key_exists( 'columns_data', $columns ) ) {
				$chosen = isset( $columns['columns_data'] ) && is_array( $columns['columns_data'] ) ? $columns['columns_data'] : array();
				foreach ( array(
					'last_login_column'  => 'users_management/last-login-column',
					'post_thumb_column'  => 'media/featured-image-column',
					'comment_id_column'  => 'admin/show-comments-id-column',
					'taxonomy_id_column' => 'admin/show-taxonomy-id-column',
					'posts_slug_column'  => 'admin/show-post-url-column',
				) as $key => $id ) {
					$modules[ $id ] = array( 'enabled' => ! empty( $columns['enable'] ) && in_array( $key, $chosen, true ) );
				}
			}
			// The URL Path column's post types — .slug_column_post_types.
			if ( isset( $columns['slug_column_post_types'] ) && is_array( $columns['slug_column_post_types'] ) ) {
				$modules['admin/show-post-url-column']['settings']['post_types'] = array_values( array_map( 'sanitize_key', $columns['slug_column_post_types'] ) );
			}
		}

		// Change Username (Pro): v4 needed both switches on, so this block decides.
		if ( isset( $v4['users_security'] ) && is_array( $v4['users_security'] ) ) {
			$security = $v4['users_security'];
			if ( array_key_exists( 'enable_users_security', $security ) || array_key_exists( 'change_username', $security ) ) {
				$modules['users_management/change-username'] = array(
					'enabled' => ! empty( $security['enable_users_security'] ) && ! empty( $security['change_username'] ),
				);
			}
		}

		// Disable Comments — disable_comments.enable_disable_comments, .post_types,
		// .apply_for[] of switches v5 keeps one key each (the last three Pro).
		if ( isset( $v4['disable_comments'] ) && is_array( $v4['disable_comments'] ) ) {
			$comments = $v4['disable_comments'];
			$entry    = array();
			if ( array_key_exists( 'enable_disable_comments', $comments ) ) {
				$entry['enabled'] = ! empty( $comments['enable_disable_comments'] );
			}
			if ( isset( $comments['post_types'] ) && is_array( $comments['post_types'] ) ) {
				$entry['settings']['post_types'] = array_values( array_map( 'sanitize_key', $comments['post_types'] ) );
			}
			if ( isset( $comments['apply_for'] ) && is_array( $comments['apply_for'] ) ) {
				$map = array(
					'admin_bar'            => 'remove_admin_bar',
					'menu_redirect'        => 'redirect_comments_page',
					'admin_menu'           => 'remove_admin_menu',
					'discussion_menu'      => 'remove_discussion_menu',
					'close_front'          => 'close_front',
					'comments_notes'       => 'remove_comment_notes',
					'comments_url_field'   => 'remove_url_field',
					'recentcomments'       => 'remove_recent_comments_style',
					'replace_author_link'  => 'author_link_to_js',
					'replace_comment_link' => 'comment_links_to_js',
					'hide_existing'        => 'hide_existing',
				);
				foreach ( $map as $old => $new ) {
					$entry['settings'][ $new ] = in_array( $old, $comments['apply_for'], true );
				}
			}
			$modules['content/disable-comments'] = $entry;
		}

		// Post Types Order — post_types_order.enable_pto, .pto_posts, .pto_media,
		// .pto_taxonomies (Pro).
		if ( isset( $v4['post_types_order'] ) && is_array( $v4['post_types_order'] ) ) {
			$order = $v4['post_types_order'];
			$entry = array();
			if ( array_key_exists( 'enable_pto', $order ) ) {
				$entry['enabled'] = ! empty( $order['enable_pto'] );
			}
			foreach ( array(
				'pto_posts'      => 'post_types',
				'pto_taxonomies' => 'taxonomies',
			) as $old => $new ) {
				if ( isset( $order[ $old ] ) && is_array( $order[ $old ] ) ) {
					$entry['settings'][ $new ] = array_values( array_map( 'sanitize_key', $order[ $old ] ) );
				}
			}
			if ( array_key_exists( 'pto_media', $order ) ) {
				$entry['settings']['media'] = ! empty( $order['pto_media'] );
			}
			$modules['productivity/post-types-order'] = $entry;
		}

		// Security head: one v5 module per security_head_data entry, on only when v4's enable was too.
		if ( isset( $v4['security_head'] ) && is_array( $v4['security_head'] ) ) {
			$head = $v4['security_head'];
			if ( array_key_exists( 'enable_security_head', $head ) || array_key_exists( 'security_head_data', $head ) ) {
				$chosen = isset( $head['security_head_data'] ) && is_array( $head['security_head_data'] ) ? $head['security_head_data'] : array();
				foreach ( array(
					'xmlrpc'               => 'security/disable-xml-rpc',
					'generator_wp_version' => 'security/hide-wp-version',
					'rsd'                  => 'performance/remove-rsd-link',
					'shortlink'            => 'performance/remove-shortlink',
					'canonical'            => 'seo/remove-canonical-url',
					'self_ping'            => 'performance/disable-self-pings',
				) as $key => $id ) {
					$modules[ $id ] = array( 'enabled' => ! empty( $head['enable_security_head'] ) && in_array( $key, $chosen, true ) );
				}
			}
			// Disable Self Pings' extra URLs — .self_ping_sites, one per line.
			if ( isset( $head['self_ping_sites'] ) && is_string( $head['self_ping_sites'] ) ) {
				$urls = array_filter( array_map( 'trim', preg_split( '/\R/', $head['self_ping_sites'] ) ), 'strlen' );
				$modules['performance/disable-self-pings']['settings']['extra_urls'] = array_values( array_map( 'esc_url_raw', $urls ) );
			}
		}

		// REST API and X-Powered-By: on only when v4's enable and the matching data entry were both set.
		if ( isset( $v4['security_rest_api'] ) && is_array( $v4['security_rest_api'] ) ) {
			$rest = $v4['security_rest_api'];
			if ( array_key_exists( 'security_rest_api_enable', $rest ) || array_key_exists( 'security_rest_api_data', $rest ) ) {
				$chosen = isset( $rest['security_rest_api_data'] ) && is_array( $rest['security_rest_api_data'] ) ? $rest['security_rest_api_data'] : array();
				foreach ( array( 'rest_api' => 'security/disable-rest-api' ) as $key => $id ) {
					$modules[ $id ] = array( 'enabled' => ! empty( $rest['security_rest_api_enable'] ) && in_array( $key, $chosen, true ) );
				}
				// X-Powered-By is Header Security's one switch, on by default, so
				// the module being on says all v4 did.
				$modules['security/header-security'] = array( 'enabled' => ! empty( $rest['security_rest_api_enable'] ) && in_array( 'powered', $chosen, true ) );
			}
		}

		// Heartbeat Control (Pro) — heartbeat_api.enabled, and per location an
		// action (default|modify|disable) plus an interval in seconds.
		if ( isset( $v4['heartbeat_api'] ) && is_array( $v4['heartbeat_api'] ) ) {
			$heartbeat = $v4['heartbeat_api'];
			$entry     = array();
			if ( array_key_exists( 'enabled', $heartbeat ) ) {
				$entry['enabled'] = ! empty( $heartbeat['enabled'] );
			}
			foreach ( array(
				'backend'        => 'dashboard',
				'on_post_create' => 'editor',
				'on_frontend'    => 'frontend',
			) as $old => $new ) {
				if ( isset( $heartbeat[ $old ] ) && in_array( $heartbeat[ $old ], array( 'default', 'modify', 'disable' ), true ) ) {
					$entry['settings'][ $new ] = $heartbeat[ $old ];
				}
				if ( isset( $heartbeat[ $old . '_modify' ] ) && is_numeric( $heartbeat[ $old . '_modify' ] ) ) {
					$entry['settings'][ $new . '_interval' ] = absint( $heartbeat[ $old . '_modify' ] );
				}
			}
			$modules['performance/heartbeat-control'] = $entry;
		}

		// Performance: one v5 module per performance_data entry, on only when v4's enable was too.
		if ( isset( $v4['performance'] ) && is_array( $v4['performance'] ) ) {
			$performance = $v4['performance'];
			if ( array_key_exists( 'performance_enable', $performance ) || array_key_exists( 'performance_data', $performance ) ) {
				$chosen = isset( $performance['performance_data'] ) && is_array( $performance['performance_data'] ) ? $performance['performance_data'] : array();
				foreach ( array(
					'dashicons'              => 'performance/remove-dashicons',
					'gravatar_query_strings' => 'performance/remove-gravatar-query-strings',
					'emoji'                  => 'performance/disable-emojis',
				) as $key => $id ) {
					$modules[ $id ] = array( 'enabled' => ! empty( $performance['performance_enable'] ) && in_array( $key, $chosen, true ) );
				}
				// Disable jQuery Migrate — two entries, one module: on when either
				// was chosen, each becoming its own switch.
				$front = ! empty( $performance['performance_enable'] ) && in_array( 'jquery_migrate_front', $chosen, true );
				$back  = ! empty( $performance['performance_enable'] ) && in_array( 'jquery_migrate_back', $chosen, true );
				$modules['performance/disable-jquery-migrate'] = array( 'enabled' => $front || $back );
				if ( $front || $back ) {
					$modules['performance/disable-jquery-migrate']['settings'] = array(
						'frontend' => $front,
						'backend'  => $back,
					);
				}
			}
		}

		// Post archives: one v5 module per post_archives_data entry, on only when v4's enable was too.
		if ( isset( $v4['post_archives'] ) && is_array( $v4['post_archives'] ) ) {
			$archives = $v4['post_archives'];
			if ( array_key_exists( 'post_archives_enable', $archives ) || array_key_exists( 'post_archives_data', $archives ) ) {
				$chosen = isset( $archives['post_archives_data'] ) && is_array( $archives['post_archives_data'] ) ? $archives['post_archives_data'] : array();
				foreach ( array(
					'capital_p_dangit'   => 'content/disable-capital-p-dangit',
					'last_modified_date' => 'content/last-updated-date',
				) as $key => $id ) {
					$modules[ $id ] = array( 'enabled' => ! empty( $archives['post_archives_enable'] ) && in_array( $key, $chosen, true ) );
				}
				// Redirect Archives — six entries, one module: on when any was
				// chosen, each becoming its own switch.
				$redirects = array();
				foreach ( array(
					'archives_date'       => 'date',
					'archives_author'     => 'author',
					'archives_tag'        => 'tag',
					'archives_category'   => 'category',
					'archives_postformat' => 'post_format',
					'archives_search'     => 'search',
				) as $old => $new ) {
					$redirects[ $new ] = ! empty( $archives['post_archives_enable'] ) && in_array( $old, $chosen, true );
				}
				$modules['seo/redirect-archives'] = array( 'enabled' => in_array( true, $redirects, true ) );
				if ( $modules['seo/redirect-archives']['enabled'] ) {
					$modules['seo/redirect-archives']['settings'] = $redirects;
				}
			}
		}

		// Wider Admin Menu: v4 had no switch, so the module is on exactly when a width was set.
		$menu_width = $v4['menu_layout_settings']['menu_styles']['menu_width']['width'] ?? null;
		if ( is_numeric( $menu_width ) && (int) $menu_width > 0 ) {
			$modules['admin/wider-admin-menu'] = array(
				'enabled'  => true,
				'settings' => array( 'width' => (int) $menu_width ),
			);
		}

		// Admin UI Builder: v4's admin_ui switch, theme preset and custom colours (Pro).
		// With admin_ui off, it is on as Default UI when v4's menu_layout_settings differ from WordPress.
		$default_ui = self::default_ui( $v4 );
		if ( array_key_exists( 'admin_ui', $v4 ) || array_key_exists( 'adminify_theme', $v4 ) || $default_ui ) {
			$entry = array();
			if ( $default_ui ) {
				$entry['settings'] = $default_ui;
			}
			// admin_ui was off unless saved on.
			$admin_ui = ! empty( $v4['admin_ui'] );
			$stock    = array(
				'menu_type'     => 'vertical',
				'menu_mode'     => 'default',
				'submenu_style' => 'default',
			);
			$changed  = (bool) array_diff_assoc( array_intersect_key( $default_ui, $stock ), $stock ) || (bool) array_diff_key( $default_ui, $stock );
			if ( array_key_exists( 'admin_ui', $v4 ) || $changed ) {
				$entry['enabled']        = $admin_ui || $changed;
				$entry['settings']['ui'] = $admin_ui ? 'adminify' : 'default';
			}
			$presets = array( 'preset1', 'preset2', 'preset3', 'preset4', 'preset5', 'preset6', 'preset7', 'preset8', 'preset9', 'custom' );
			if ( isset( $v4['adminify_theme'] ) && in_array( $v4['adminify_theme'], $presets, true ) ) {
				$entry['settings']['color_preset'] = $v4['adminify_theme'];
			}
			if ( isset( $v4['adminify_theme_custom_colors'] ) && is_array( $v4['adminify_theme_custom_colors'] ) ) {
				$colors = array();
				foreach ( $v4['adminify_theme_custom_colors'] as $name => $color ) {
					$color = sanitize_hex_color( (string) $color );
					if ( $color && preg_match( '/^--adminify-[a-z0-9-]+$/', (string) $name ) ) {
						$colors[ str_replace( '--adminify-', '--pxlbsadminify-', $name ) ] = $color;
					}
				}
				if ( $colors ) {
					$entry['settings']['custom_colors'] = $colors;
				}
			}
			if ( $entry ) {
				$modules['admin/admin-ui-builder'] = $entry;
			}
		}

		// Admin UI Builder: v4's custom admin background (Pro), body_fields.adminify_custom_bg and its gradient or image.
		$body = isset( $v4['body_fields'] ) && is_array( $v4['body_fields'] ) ? $v4['body_fields'] : array();
		if ( array_key_exists( 'adminify_custom_bg', $body ) ) {
			$gradient = isset( $body['admin_general_bg_gradient'] ) && is_array( $body['admin_general_bg_gradient'] ) ? $body['admin_general_bg_gradient'] : array();
			$image    = isset( $body['admin_general_bg_image'] ) && is_array( $body['admin_general_bg_image'] ) ? $body['admin_general_bg_image'] : array();
			$type     = 'image' === ( $body['admin_general_bg'] ?? 'gradient' ) ? 'image' : 'gradient';
			$attached = 'image' === $type ? ( $image['background-attachment'] ?? '' ) : ( $gradient['background-attachment'] ?? '' );

			$modules['admin/admin-ui-builder']['settings']['background'] = array(
				'type'     => empty( $body['adminify_custom_bg'] ) ? 'none' : $type,
				'from'     => sanitize_hex_color( (string) ( $gradient['background-color'] ?? '' ) ),
				'to'       => sanitize_hex_color( (string) ( $gradient['background-gradient-color'] ?? '' ) ),
				'angle'    => (int) ( $gradient['background-gradient-direction'] ?? 135 ),
				'image'    => array(
					'id'  => absint( $image['background-image']['id'] ?? 0 ),
					'url' => esc_url_raw( (string) ( $image['background-image']['url'] ?? '' ) ),
				),
				'size'     => sanitize_text_field( (string) ( $image['background-size'] ?? '' ) ),
				'position' => sanitize_text_field( (string) ( $image['background-position'] ?? '' ) ),
				'repeat'   => sanitize_key( (string) ( $image['background-repeat'] ?? '' ) ),
				'fixed'    => 'fixed' === $attached,
			);
		}

		// Admin UI Builder's sidebar logo, which v4 kept beside the dark mode options.
		$ldm  = isset( $v4['light_dark_mode'] ) && is_array( $v4['light_dark_mode'] ) ? $v4['light_dark_mode'] : array();
		$lm   = isset( $ldm['admin_ui_light_mode'] ) && is_array( $ldm['admin_ui_light_mode'] ) ? $ldm['admin_ui_light_mode'] : array();
		$logo = array();
		if ( isset( $ldm['admin_ui_logo_type'] ) && in_array( $ldm['admin_ui_logo_type'], array( 'image_logo', 'text_logo' ), true ) ) {
			$logo['logo_type'] = 'text_logo' === $ldm['admin_ui_logo_type'] ? 'text' : 'image';
		}
		if ( ! empty( $lm['admin_ui_light_logo']['url'] ) ) {
			$logo['logo_image'] = array(
				'id'  => isset( $lm['admin_ui_light_logo']['id'] ) ? absint( $lm['admin_ui_light_logo']['id'] ) : 0,
				'url' => esc_url_raw( (string) $lm['admin_ui_light_logo']['url'] ),
			);
		}
		if ( array_key_exists( 'admin_ui_light_logo_text', $lm ) ) {
			$logo['logo_text'] = sanitize_text_field( (string) $lm['admin_ui_light_logo_text'] );
		}
		// The rest of each mode — size, mini logo, text typography — and the dark mode's own logo.
		$light = self::logo_mode( $lm, 'light' );
		$dark  = self::logo_mode( isset( $ldm['admin_ui_dark_mode'] ) && is_array( $ldm['admin_ui_dark_mode'] ) ? $ldm['admin_ui_dark_mode'] : array(), 'dark' );
		if ( $light || $dark ) {
			$logo['logo'] = $light + ( $dark ? array( 'dark' => $dark ) : array() );
		}
		if ( $logo ) {
			$modules['admin/admin-ui-builder']['settings'] = array_merge( $modules['admin/admin-ui-builder']['settings'] ?? array(), $logo );
		}

		// Admin Menu Editor — v4's own pxlbsadminify_menu_settings (folded in as
		// admin_menu_editor by LegacyMigration). See admin_menu_editor().
		$menu_editor = self::admin_menu_editor( $v4 );
		if ( $menu_editor ) {
			$modules['admin/admin-menu-editor'] = $menu_editor;
		}

		// Admin Menu Search (Pro) — menu_layout_settings.menu_search.
		if ( isset( $v4['menu_layout_settings'] ) && is_array( $v4['menu_layout_settings'] ) && array_key_exists( 'menu_search', $v4['menu_layout_settings'] ) ) {
			$modules['productivity/admin-menu-search'] = array( 'enabled' => ! empty( $v4['menu_layout_settings']['menu_search'] ) );
		}

		// Disable Dashboard Widgets: v4 had no switch, so the module is on when anything was ticked.
		if ( isset( $v4['remove_widgets']['dashboard_widgets_list'] ) && is_array( $v4['remove_widgets']['dashboard_widgets_list'] ) ) {
			$widgets                                    = array_values( array_filter( array_map( 'sanitize_text_field', $v4['remove_widgets']['dashboard_widgets_list'] ), 'strlen' ) );
			$modules['admin/disable-dashboard-widgets'] = array(
				'enabled'  => (bool) $widgets,
				'settings' => array( 'widgets' => $widgets ),
			);
		}

		// Custom Welcome Panel, from v4's own dashboard widgets option; .dismissible is Pro.
		if ( isset( $v4['dashboard_widget_types']['welcome_dash_widget'] ) && is_array( $v4['dashboard_widget_types']['welcome_dash_widget'] ) ) {
			$welcome = $v4['dashboard_widget_types']['welcome_dash_widget'];
			$entry   = array();
			if ( array_key_exists( 'enable_custom_welcome_dash_widget', $welcome ) ) {
				$entry['enabled'] = ! empty( $welcome['enable_custom_welcome_dash_widget'] );
			}
			if ( isset( $welcome['widget_template_type'] ) && in_array( $welcome['widget_template_type'], array( 'specific_page', 'elementor_template', 'elementor_section', 'elementor_widget', 'oxygen_template' ), true ) ) {
				$entry['settings']['template_type'] = $welcome['widget_template_type'];
			}
			foreach ( array(
				'custom_page'           => 'page_id',
				'panel_height'          => 'panel_height',
				'elementor_template_id' => 'elementor_template_id',
				'elementor_section_id'  => 'elementor_section_id',
				'elementor_widget_id'   => 'elementor_widget_id',
				'oxygen_template_id'    => 'oxygen_template_id',
			) as $old => $new ) {
				// v4's "Select" entry was -1; skip it and empty values.
				if ( isset( $welcome[ $old ] ) && is_numeric( $welcome[ $old ] ) && (int) $welcome[ $old ] > 0 ) {
					$entry['settings'][ $new ] = absint( $welcome[ $old ] );
				}
			}
			if ( array_key_exists( 'dismissible', $welcome ) ) {
				$entry['settings']['dismissible'] = ! empty( $welcome['dismissible'] );
			}
			if ( isset( $welcome['user_roles'] ) && is_array( $welcome['user_roles'] ) ) {
				$entry['settings']['user_roles'] = array_values( array_map( 'sanitize_key', $welcome['user_roles'] ) );
			}
			$modules['admin/custom-welcome-panel'] = $entry;
		}

		// Custom Dashboard Widgets: v4 had no switch, so the list simply applied.
		// Only the shape is mapped here; clean_setting() cleans each field.
		if ( isset( $v4['dashboard_widget_types']['dashboard_widgets'] ) && is_array( $v4['dashboard_widget_types']['dashboard_widgets'] ) ) {
			$widgets = array();
			foreach ( array_values( $v4['dashboard_widget_types']['dashboard_widgets'] ) as $i => $old ) {
				if ( ! is_array( $old ) || '' === trim( (string) ( $old['title'] ?? '' ) ) ) {
					continue;
				}
				$video      = isset( $old['dashw_video'] ) && is_array( $old['dashw_video'] ) ? $old['dashw_video'] : array();
				$video_type = (string) ( $video['dashw_type_video_type'] ?? 'youtube' );
				$video_url  = $video[ 'dashw_type_video_type_' . $video_type ] ?? '';
				$link       = isset( $old['dashw_type_icon_link'] ) && is_array( $old['dashw_type_icon_link'] ) ? $old['dashw_type_icon_link'] : array();
				$widgets[]  = array(
					'id'           => 'v4w' . $i,
					'title'        => (string) $old['title'],
					'position'     => (string) ( $old['widget_pos'] ?? 'normal' ),
					'type'         => (string) ( $old['widget_type'] ?? 'editor' ),
					'content'      => (string) ( $old['dashw_type_editor'] ?? '' ),
					'icon'         => (string) ( $old['dashw_type_icon'] ?? '' ),
					'icon_text'    => (string) ( $old['dashw_type_icon_tooltip'] ?? '' ),
					'icon_url'     => (string) ( $link['url'] ?? '' ),
					'icon_new_tab' => '_blank' === ( $link['target'] ?? '' ),
					'video_type'   => $video_type,
					// Self hosted was a media field, { url, id, … }.
					'video_url'    => (string) ( is_array( $video_url ) ? ( $video_url['url'] ?? '' ) : $video_url ),
					'shortcode'    => (string) ( $old['dashw_type_shortcode'] ?? '' ),
					'rss_url'      => (string) ( $old['dashw_type_rss_feed'] ?? '' ),
					'rss_count'    => (int) ( $old['dashw_type_rss_count'] ?? 5 ),
					'rss_excerpt'  => ! empty( $old['dashw_type_rss_excerpt'] ),
					'rss_date'     => ! empty( $old['dashw_type_rss_date'] ),
					'rss_author'   => ! empty( $old['dashw_type_rss_author'] ),
					// v4 prefilled every widget with a script template; only a Script widget's counts.
					'script'       => 'script' === ( $old['widget_type'] ?? '' ) ? (string) ( $old['dashw_type_script'] ?? '' ) : '',
					'user_roles'   => isset( $old['user_roles'] ) && is_array( $old['user_roles'] ) ? array_values( $old['user_roles'] ) : array(),
				);
			}
			$modules['admin/custom-dashboard-widgets'] = array(
				'enabled'  => (bool) $widgets,
				'settings' => array( 'widgets' => $widgets ),
			);
		}

		// Admin Favicon (Pro) — admin_favicon_logo, a v4 media field { id, url, … }.
		// v4 had no switch: an image simply applied, so the module is on when one was set.
		if ( isset( $v4['admin_favicon_logo'] ) && is_array( $v4['admin_favicon_logo'] ) ) {
			$favicon = $v4['admin_favicon_logo'];
			$url     = isset( $favicon['url'] ) ? esc_url_raw( (string) $favicon['url'] ) : '';
			if ( '' !== $url ) {
				$modules['admin/admin-favicon'] = array(
					'enabled'  => true,
					'settings' => array(
						'favicon_id'  => isset( $favicon['id'] ) ? absint( $favicon['id'] ) : 0,
						'favicon_url' => $url,
					),
				);
			}
		}

		// Admin Body Font (Pro): on when v4 set a family; weight and style become one variant ("700italic").
		if ( isset( $v4['admin_general_google_font'] ) && is_array( $v4['admin_general_google_font'] ) ) {
			$font   = $v4['admin_general_google_font'];
			$family = isset( $font['font-family'] ) ? sanitize_text_field( (string) $font['font-family'] ) : '';
			if ( '' !== $family ) {
				$weight                           = isset( $font['font-weight'] ) && preg_match( '/^\d{3}$/', (string) $font['font-weight'] ) ? (string) $font['font-weight'] : '400';
				$italic                           = isset( $font['font-style'] ) && 'italic' === $font['font-style'];
				$variant                          = '400' === $weight ? ( $italic ? 'italic' : 'normal' ) : $weight . ( $italic ? 'italic' : '' );
				$modules['admin/admin-body-font'] = array(
					'enabled'  => true,
					'settings' => array(
						'font_family' => $family,
						'variant'     => $variant,
					),
				);
			}
		}

		// Light/Dark Mode: on when v4 showed the switcher, defaulted to dark, or scheduled (Pro).
		// Each user's choice stays in the color_mode meta, which v5 reads as is.
		$ldm      = isset( $v4['light_dark_mode'] ) && is_array( $v4['light_dark_mode'] ) ? $v4['light_dark_mode'] : array();
		$schedule = $ldm['admin_ui_dark_mode']['schedule_dark_mode'] ?? null;
		if ( $ldm || array_key_exists( 'admin_bar_dark_light_btn', $v4 ) ) {
			$entry = array( 'settings' => array() );
			if ( isset( $ldm['admin_ui_mode'] ) && in_array( $ldm['admin_ui_mode'], array( 'light', 'dark' ), true ) ) {
				$entry['settings']['default_mode'] = $ldm['admin_ui_mode'];
			}
			if ( array_key_exists( 'admin_bar_dark_light_btn', $v4 ) ) {
				$entry['settings']['show_switcher'] = ! empty( $v4['admin_bar_dark_light_btn'] );
			}
			if ( is_array( $schedule ) ) {
				$entry['settings']['schedule_enabled'] = ! empty( $schedule['enable_schedule_dark_mode'] );
				// v5's schedule is custom hours only: v4's "system" type is Default
				// Mode's System — v4's default when no type was saved.
				if ( $entry['settings']['schedule_enabled'] && 'custom' !== ( $schedule['schedule_dark_mode_type'] ?? 'system' ) ) {
					$entry['settings']['schedule_enabled'] = false;
					$entry['settings']['default_mode']     = 'system';
				}
				foreach ( array(
					'schedule_dark_mode_start_time' => 'schedule_start',
					'schedule_dark_mode_end_time'   => 'schedule_end',
				) as $old => $new ) {
					if ( ! empty( $schedule[ $old ] ) && preg_match( '/^(\d{1,2}):(\d{1,2})$/', trim( (string) $schedule[ $old ] ), $t ) ) {
						$entry['settings'][ $new ] = sprintf( '%02d:%02d', (int) $t[1], (int) $t[2] );
					}
				}
			}
			$entry['enabled']                 = ! empty( $entry['settings']['show_switcher'] )
				|| 'dark' === ( $entry['settings']['default_mode'] ?? '' )
				|| ! empty( $schedule['enable_schedule_dark_mode'] );
			$modules['admin/light-dark-mode'] = $entry;
		}

		// Post Status Background Colors (Pro): on when any status had a colour other than 'transparent'.
		if ( isset( $v4['post_status_bg_colors'] ) && is_array( $v4['post_status_bg_colors'] ) ) {
			$colors = array();
			foreach ( $v4['post_status_bg_colors'] as $status => $color ) {
				$color                                      = sanitize_text_field( (string) $color );
				$colors[ sanitize_key( (string) $status ) ] = 'transparent' === strtolower( $color ) ? '' : $color;
			}
			$modules['content/post-status-colors'] = array(
				'enabled'  => (bool) array_filter( $colors ),
				'settings' => array( 'colors' => $colors ),
			);
		}

		// Code Snippets: v4's admin custom_css / custom_js; on when either has code.
		// Frontend snippets come from the Header & Footer Scripts add-on via AddonAbsorber instead.
		if ( isset( $v4['devtools_tabs'] ) && is_array( $v4['devtools_tabs'] ) ) {
			$tabs     = $v4['devtools_tabs'];
			$snippets = array();

			if ( '' !== trim( (string) ( $tabs['custom_css'] ?? '' ) ) ) {
				$snippets[] = self::snippet( 'v4css', __( 'Admin CSS', 'adminify' ), 'css', (string) $tabs['custom_css'], 'header' );
			}
			if ( '' !== trim( (string) ( $tabs['custom_js'] ?? '' ) ) ) {
				// v4 decoded the stored script when it printed it.
				$snippets[] = self::snippet( 'v4js', __( 'Admin JavaScript', 'adminify' ), 'js', html_entity_decode( (string) $tabs['custom_js'] ), 'footer' );
			}

			if ( $snippets ) {
				$modules['developer/code-snippets'] = array(
					'enabled'  => true,
					'settings' => array( 'snippets' => $snippets ),
				);
			}
		}

		// Login Redirect: v4's four URLs plus the login/logout rules (Pro).
		// An untouched v4 rule list was stored as a single record, not a list.
		if ( isset( $v4['redirect_urls_fields'] ) && is_array( $v4['redirect_urls_fields'] ) ) {
			$old   = $v4['redirect_urls_fields'];
			$tabs  = $old['redirect_urls_options']['redirect_urls_tabs'] ?? array();
			$tabs  = is_array( $tabs ) ? $tabs : array();
			$entry = array();

			if ( array_key_exists( 'enable_redirect_urls', $old ) ) {
				$entry['enabled'] = ! empty( $old['enable_redirect_urls'] );
			}

			foreach ( array( 'new_login_url', 'redirect_admin_url', 'new_register_url', 'new_logout_url' ) as $key ) {
				if ( array_key_exists( $key, $tabs ) ) {
					$entry['settings'][ $key ] = (string) $tabs[ $key ];
				}
			}

			$types = array(
				'user_role' => array( 'role', 'redirect_role' ),
				'user_name' => array( 'user', 'redirect_user' ),
				'user_cap'  => array( 'cap', 'redirect_cap' ),
			);
			foreach ( array( 'login_redirects', 'logout_redirects' ) as $list ) {
				if ( ! isset( $tabs[ $list ] ) || ! is_array( $tabs[ $list ] ) ) {
					continue;
				}
				$rules = isset( $tabs[ $list ]['user_types'] ) ? array( $tabs[ $list ] ) : array_values( $tabs[ $list ] );
				$clean = array();
				foreach ( $rules as $i => $rule ) {
					$type = is_array( $rule ) ? ( $types[ $rule['user_types'] ?? '' ] ?? null ) : null;
					if ( ! $type || '' === trim( (string) ( $rule['redirect_url'] ?? '' ) ) || '' === (string) ( $rule[ $type[1] ] ?? '' ) ) {
						continue;
					}
					$clean[] = array(
						'id'    => 'v4' . substr( $list, 0, 2 ) . $i,
						'type'  => $type[0],
						'value' => sanitize_text_field( (string) $rule[ $type[1] ] ),
						'url'   => sanitize_text_field( (string) $rule['redirect_url'] ),
					);
				}
				$entry['settings'][ $list ] = $clean;
			}

			$modules['users_management/login-redirect'] = $entry;
		}

		return array_filter( $modules );
	}

	/**
	 * v4 `white_label` to v5 `panel_white_label`, switched on when v4 held anything non-default.
	 *
	 * @param array $v4 v4 white_label group.
	 * @return array|null Null when nothing was customised.
	 */
	private static function white_label( array $v4 ) {
		$wp  = isset( $v4['wordpress'] ) && is_array( $v4['wordpress'] ) ? $v4['wordpress'] : array();
		$adm = isset( $v4['adminify'] ) && is_array( $v4['adminify'] ) ? $v4['adminify'] : array();

		$wordpress = array();

		if ( array_key_exists( 'remove_howdy_msg', $wp ) ) {
			$wordpress['remove_howdy'] = ! empty( $wp['remove_howdy_msg'] );
		}
		if ( isset( $wp['change_howdy_text'] ) && self::DEFAULT_HOWDY !== trim( (string) $wp['change_howdy_text'] ) ) {
			$wordpress['howdy_text'] = sanitize_text_field( (string) $wp['change_howdy_text'] );
		}
		if ( isset( $wp['admin_bar_cleanup'] ) && is_array( $wp['admin_bar_cleanup'] ) ) {
			$wordpress['adminbar_cleanup'] = array_values( array_intersect( $wp['admin_bar_cleanup'], self::ADMINBAR_ITEMS ) );
		}
		if ( isset( $wp['admin_footer'] ) && is_array( $wp['admin_footer'] ) ) {
			$wordpress['admin_footer'] = array_values( array_intersect( $wp['admin_footer'], self::FOOTER_ITEMS ) );
		}
		if ( array_key_exists( 'show_footer_credit', $wp ) ) {
			$wordpress['footer_credit'] = ! empty( $wp['show_footer_credit'] );
		}
		// v4 pre-filled the field with the plugin's own credit; that is the
		// default, not something the site wrote.
		if ( isset( $wp['footer_text'] ) && ! self::is_default_credit( (string) $wp['footer_text'] ) ) {
			$wordpress['footer_text'] = wp_kses_post( (string) $wp['footer_text'] );
		}

		$adminify = array();

		foreach ( array(
			'plugin_logo'      => 'light_logo',
			'plugin_logo_dark' => 'dark_logo',
			'menu_icon'        => 'menu_icon',
		) as $from => $to ) {
			if ( array_key_exists( $from, $adm ) ) {
				$adminify[ $to ] = self::image( $adm[ $from ] );
			}
		}

		$texts = array(
			'plugin_name' => fn( $v ) => ! in_array( $v, self::DEFAULT_NAMES, true ),
			'menu_label'  => fn( $v ) => ! in_array( $v, self::DEFAULT_NAMES, true ),
			'author_name' => fn( $v ) => self::DEFAULT_AUTHOR !== $v,
			'plugin_url'  => fn( $v ) => false === strpos( $v, self::DEFAULT_URL ),
			'plugin_desc' => fn( $v ) => 0 !== strpos( $v, self::DEFAULT_DESC_AT ),
		);
		foreach ( $texts as $key => $is_custom ) {
			if ( ! isset( $adm[ $key ] ) ) {
				continue;
			}
			$value = trim( (string) $adm[ $key ] );
			if ( '' !== $value && $is_custom( $value ) ) {
				$adminify[ $key ] = 'plugin_url' === $key ? esc_url_raw( $value ) : sanitize_text_field( $value );
			}
		}

		if ( array_key_exists( 'row_links', $adm ) ) {
			$adminify['hide_meta_links'] = ! empty( $adm['row_links'] );
		}
		if ( isset( $adm['remove_action_links'] ) && is_array( $adm['remove_action_links'] ) ) {
			$adminify['remove_action_links'] = array_values( array_intersect( $adm['remove_action_links'], self::ACTION_LINKS ) );
		}

		if ( ! $wordpress && ! $adminify ) {
			return null;
		}

		$white_label = array_filter(
			array(
				'wordpress' => $wordpress,
				'adminify'  => $adminify,
			)
		);
		return $white_label;
	}

	/**
	 * A v5 Code Snippets admin snippet, switched on.
	 *
	 * @param string $id       Snippet id.
	 * @param string $title    Title.
	 * @param string $type     css or js.
	 * @param string $code     The code.
	 * @param string $location header or footer.
	 * @return array
	 */
	private static function snippet( $id, $title, $type, $code, $location ) {
		return array(
			'id'       => $id,
			'title'    => $title,
			'active'   => true,
			'type'     => $type,
			'code'     => $code,
			'location' => $location,
		);
	}

	/**
	 * A v4 media field ({id, url, …}) as a v5 image ({id, url, filename}).
	 *
	 * @param mixed $media v4 value.
	 * @return array|null
	 */
	private static function image( $media ) {
		if ( ! is_array( $media ) || empty( $media['url'] ) ) {
			return null;
		}

		$url = esc_url_raw( (string) $media['url'] );

		return array(
			'id'       => isset( $media['id'] ) ? (int) $media['id'] : 0,
			'url'      => $url,
			'filename' => sanitize_file_name( wp_basename( (string) wp_parse_url( $url, PHP_URL_PATH ) ) ),
		);
	}

	/**
	 * Whether footer text is v4's pre-filled "Developed by … Powered by
	 * WordPress" credit rather than the site's own words.
	 *
	 * @param string $html Footer text.
	 * @return bool
	 */
	private static function is_default_credit( $html ) {
		$text = wp_strip_all_tags( $html );

		return '' === trim( $text )
			|| ( false !== stripos( $text, 'Developed by' ) && false !== stripos( $text, 'Powered by' ) && false !== stripos( $html, self::DEFAULT_URL ) );
	}
}
