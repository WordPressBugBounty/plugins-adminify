<?php
/**
 * The index of Live themes.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminUiBuilder\UiBuilder;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Which Live theme each role and user gets; one small autoloaded option, read every admin request.
 * Rebuilt on publish, offline, delete, reorder or a fallback change; only `default` counts without Pro.
 */
final class ThemeIndex {

	const OPTION = 'pxlbsadminify_theme_index';

	/**
	 * The stored index.
	 *
	 * @return array<string, mixed>
	 */
	public static function get(): array {
		$index = get_option( self::OPTION, array() );

		return is_array( $index ) ? $index : array();
	}

	/**
	 * Build an index from themes in list order. Pure: no database.
	 *
	 * @param array<int, array<string, mixed>> $themes      As ThemeRepository::all() returns them.
	 * @param int                              $fallback    Fallback theme id, or 0.
	 * @param int                              $previous_v  The current index's version.
	 * @return array<string, mixed>
	 */
	public static function build( array $themes, int $fallback, int $previous_v ): array {
		$index = array(
			'v'       => $previous_v + 1,
			'default' => 0,
			'roles'   => array(),
			'users'   => array(),
		);

		foreach ( $themes as $theme ) {
			if ( 'publish' !== $theme['status'] || empty( $theme['published'] ) ) {
				continue;
			}

			$id       = (int) $theme['id'];
			$audience = $theme['published']['audience'];

			// The fallback reaches whoever nothing else matched; its own
			// role and user lists do not narrow it.
			if ( $id === $fallback ) {
				$index['default'] = $id;
				continue;
			}

			foreach ( $audience['roles'] as $role ) {
				$index['roles'][ $role ][] = $id;
			}

			foreach ( $audience['users'] as $user_id ) {
				// First theme in list order wins a user.
				if ( ! isset( $index['users'][ $user_id ] ) ) {
					$index['users'][ $user_id ] = $id;
				}
			}
		}

		return $index;
	}

	/**
	 * Rebuild from storage and save.
	 *
	 * @return array<string, mixed>
	 */
	public static function rebuild(): array {
		$current = self::get();
		$index   = self::build(
			ThemeRepository::all(),
			ThemeRepository::fallback_id(),
			isset( $current['v'] ) ? (int) $current['v'] : 0
		);

		update_option( self::OPTION, $index, true );

		return $index;
	}
}
