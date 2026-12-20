<?php
/**
 * Cleaning the saved menu.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Concerns;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Admin\Modules\Admin\AdminMenuEditor\Services\AdminMenu;

/**
 * Cleans the stored `menu` setting; every save (drawer, .json import, v4 migration) passes here.
 * Empty `name`, `url` and `icon` keep WordPress's own; `user:<login>` in `hidden_for` is Pro.
 */
trait SanitizesMenu {

	/**
	 * Clean the whole list.
	 *
	 * @param mixed $value Incoming list.
	 * @return array<int, array<string, mixed>>
	 */
	public static function clean_menu( $value ): array {
		if ( ! is_array( $value ) ) {
			return array();
		}

		$clean = array();
		foreach ( array_slice( array_values( $value ), 0, AdminMenu::MAX_ENTRIES ) as $entry ) {
			if ( is_array( $entry ) && '' !== self::clean_text( $entry, 'id' ) ) {
				$clean[] = self::clean_entry( $entry );
			}
		}

		return $clean;
	}

	/**
	 * One top-level entry.
	 *
	 * @param array $entry Incoming entry.
	 * @return array<string, mixed>
	 */
	private static function clean_entry( array $entry ): array {
		$submenu = array();
		if ( isset( $entry['submenu'] ) && is_array( $entry['submenu'] ) ) {
			foreach ( array_slice( array_values( $entry['submenu'] ), 0, AdminMenu::MAX_ENTRIES ) as $child ) {
				if ( is_array( $child ) && '' !== self::clean_text( $child, 'id' ) ) {
					$submenu[] = self::clean_child( $child );
				}
			}
		}

		return array(
			'id'              => self::clean_text( $entry, 'id' ),
			'type'            => 'separator' === ( $entry['type'] ?? '' ) ? 'separator' : 'item',
			'name'            => self::clean_text( $entry, 'name' ),
			'url'             => self::clean_url( $entry ),
			'icon'            => self::clean_text( $entry, 'icon' ),
			'hidden'          => ! empty( $entry['hidden'] ),
			'hidden_for'      => self::clean_rules( $entry ),
			'new_window'      => ! empty( $entry['new_window'] ),
			'separator_below' => ! empty( $entry['separator_below'] ),
			'custom'          => ! empty( $entry['custom'] ),
			'submenu'         => $submenu,
		);
	}

	/**
	 * One submenu entry.
	 *
	 * @param array $child Incoming entry.
	 * @return array<string, mixed>
	 */
	private static function clean_child( array $child ): array {
		return array(
			'id'         => self::clean_text( $child, 'id' ),
			'name'       => self::clean_text( $child, 'name' ),
			'url'        => self::clean_url( $child ),
			'hidden'     => ! empty( $child['hidden'] ),
			'hidden_for' => self::clean_rules( $child ),
			'new_window' => ! empty( $child['new_window'] ),
			'custom'     => ! empty( $child['custom'] ),
		);
	}

	/**
	 * One text field of a record, sanitized.
	 *
	 * @param array  $record Record.
	 * @param string $key    Field.
	 * @return string
	 */
	private static function clean_text( array $record, string $key ): string {
		return isset( $record[ $key ] ) && is_scalar( $record[ $key ] ) ? sanitize_text_field( (string) $record[ $key ] ) : '';
	}

	/**
	 * A link: an admin page slug or a full URL, with protocols WordPress disallows stripped.
	 *
	 * @param array $record Record.
	 * @return string
	 */
	private static function clean_url( array $record ): string {
		$url = self::clean_text( $record, 'url' );

		return '' === $url ? '' : trim( wp_kses_bad_protocol( $url, wp_allowed_protocols() ) );
	}

	/**
	 * "Hidden for" rules: role slugs, and `user:<login>` for single users.
	 *
	 * @param array $record Record.
	 * @return string[]
	 */
	private static function clean_rules( array $record ): array {
		if ( ! isset( $record['hidden_for'] ) || ! is_array( $record['hidden_for'] ) ) {
			return array();
		}

		$rules = array();
		foreach ( $record['hidden_for'] as $rule ) {
			if ( ! is_scalar( $rule ) ) {
				continue;
			}
			$rule = (string) $rule;
			$rule = 0 === strpos( $rule, 'user:' ) ? 'user:' . sanitize_user( substr( $rule, 5 ), true ) : sanitize_key( $rule );
			if ( '' !== $rule && 'user:' !== $rule ) {
				$rules[] = $rule;
			}
		}

		return array_values( array_unique( $rules ) );
	}
}
