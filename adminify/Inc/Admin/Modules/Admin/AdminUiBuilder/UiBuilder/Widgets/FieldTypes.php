<?php
/**
 * The field types a widget's settings may use.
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
 * The closed list of field types: the builder has one control per type.
 * Every saved value passes through sanitize(), so a render callable can trust its settings.
 */
final class FieldTypes {

	const TYPES = array( 'text', 'textarea', 'number', 'range', 'toggle', 'select', 'multiselect', 'color', 'url', 'code', 'spacing', 'border' );

	const SIDES        = array( 'top', 'right', 'bottom', 'left' );
	const BOX_UNITS    = array( 'px', 'em', 'rem' );
	const BORDERS      = array( '', 'solid', 'dashed', 'dotted', 'double' );
	const RADIUS_UNITS = array( 'px', '%', 'em' );

	/**
	 * What a field of this type holds when its definition names no default.
	 *
	 * @param string $type One of TYPES.
	 * @return mixed
	 */
	public static function blank( string $type ) {
		switch ( $type ) {
			case 'number':
			case 'range':
				return 0;
			case 'toggle':
				return false;
			case 'multiselect':
				return array();
			case 'spacing':
				return self::sides() + array( 'unit' => 'px' );
			case 'border':
				return array(
					'style'       => '',
					'width'       => self::sides(),
					'color'       => '',
					'radius'      => self::sides(),
					'radius_unit' => 'px',
				);
			default:
				return '';
		}
	}

	/**
	 * A select or multiselect field's options, with a callable resolved and every value a string.
	 * PHP turns the key '2' into the integer 2, and the builder needs one type.
	 *
	 * @param array<string, mixed> $field Field definition.
	 * @return array<string, string> Value => label.
	 */
	public static function options( array $field ): array {
		$options = $field['options'] ?? array();
		if ( is_callable( $options ) ) {
			$options = call_user_func( $options );
		}

		$out = array();
		foreach ( (array) $options as $value => $label ) {
			$out[ (string) $value ] = (string) $label;
		}

		return $out;
	}

	/**
	 * A clean value for a field, or the field's default.
	 *
	 * @param array<string, mixed> $field Field definition, as the registry normalised it.
	 * @param mixed                $value Anything.
	 * @return mixed
	 */
	public static function sanitize( array $field, $value ) {
		$default = $field['default'] ?? self::blank( (string) ( $field['type'] ?? '' ) );

		if ( 'multiselect' === $field['type'] ) {
			if ( ! is_array( $value ) ) {
				return $default;
			}

			$options = self::options( $field );
			$chosen  = array();
			foreach ( $value as $item ) {
				if ( is_scalar( $item ) && isset( $options[ (string) $item ] ) ) {
					$chosen[] = (string) $item;
				}
			}

			return array_values( array_unique( $chosen ) );
		}

		if ( 'spacing' === $field['type'] ) {
			$value = is_array( $value ) ? $value : array();
			return self::sides( $value ) + array( 'unit' => self::pick( $value['unit'] ?? '', self::BOX_UNITS ) );
		}

		if ( 'border' === $field['type'] ) {
			$value = is_array( $value ) ? $value : array();
			return array(
				'style'       => self::pick( $value['style'] ?? '', self::BORDERS ),
				'width'       => self::sides( $value['width'] ?? array() ),
				'color'       => self::sanitize( array( 'type' => 'color' ), $value['color'] ?? '' ),
				'radius'      => self::sides( $value['radius'] ?? array() ),
				'radius_unit' => self::pick( $value['radius_unit'] ?? '', self::RADIUS_UNITS ),
			);
		}

		// Every other type holds one scalar.
		if ( ! is_scalar( $value ) ) {
			return $default;
		}

		switch ( $field['type'] ) {
			case 'text':
				return sanitize_text_field( (string) $value );

			case 'textarea':
				return sanitize_textarea_field( (string) $value );

			case 'number':
			case 'range':
				if ( ! is_numeric( $value ) ) {
					return $default;
				}
				$number = $value + 0;
				if ( isset( $field['min'] ) && $number < $field['min'] ) {
					$number = $field['min'];
				}
				if ( isset( $field['max'] ) && $number > $field['max'] ) {
					$number = $field['max'];
				}
				return $number;

			case 'toggle':
				return rest_sanitize_boolean( $value );

			case 'select':
				return isset( self::options( $field )[ (string) $value ] ) ? (string) $value : $default;

			case 'color':
				return preg_match( '/^#(?:[0-9a-fA-F]{3,4}|[0-9a-fA-F]{6}|[0-9a-fA-F]{8})$/', (string) $value )
					? strtolower( (string) $value )
					: $default;

			case 'url':
				return esc_url_raw( (string) $value );

			case 'code':
				return current_user_can( 'unfiltered_html' ) ? (string) $value : wp_kses_post( (string) $value );
		}

		return $default;
	}

	/**
	 * Four sides, each a number of at least 0 as a string, or '' for unset.
	 *
	 * @param mixed $value Anything.
	 * @return array<string, string>
	 */
	public static function sides( $value = array() ): array {
		$value = is_array( $value ) ? $value : array();
		$out   = array();
		foreach ( self::SIDES as $side ) {
			$number       = $value[ $side ] ?? '';
			$out[ $side ] = is_numeric( $number ) && $number >= 0 ? (string) ( $number + 0 ) : '';
		}

		return $out;
	}

	/**
	 * `$value` when it is one of `$allowed`, else the first of them.
	 *
	 * @param mixed    $value   Anything.
	 * @param string[] $allowed Allowed values.
	 * @return string
	 */
	private static function pick( $value, array $allowed ): string {
		return is_string( $value ) && in_array( $value, $allowed, true ) ? $value : $allowed[0];
	}

	/**
	 * Values for a set of fields: every field present, unknown keys dropped.
	 *
	 * @param array<string, array<string, mixed>> $fields Field definitions, keyed by field key.
	 * @param mixed                               $input  Values, keyed the same way.
	 * @return array<string, mixed>
	 */
	public static function values( array $fields, $input ): array {
		$input = is_array( $input ) ? $input : array();
		$out   = array();

		foreach ( $fields as $key => $field ) {
			$out[ $key ] = array_key_exists( $key, $input ) && null !== $input[ $key ]
				? self::sanitize( $field, $input[ $key ] )
				: $field['default'];
		}

		return $out;
	}
}
