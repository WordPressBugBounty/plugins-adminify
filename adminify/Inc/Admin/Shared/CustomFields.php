<?php
/**
 * Custom fields — one set of field types for every builder.
 *
 * @package PXLBSAdminify\Inc\Admin\Shared
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Shared;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use PXLBSAdminify\Inc\Helpers\Utils;

/**
 * The fields a meta box or options page is built from: how each is described, drawn and cleaned.
 * The React editor that builds the list is dev/admin/shared/components/FieldsEditor.tsx.
 */
final class CustomFields {

	/** Field types. */
	const TYPES = array( 'text', 'textarea', 'number', 'email', 'url', 'color', 'date', 'select', 'radio', 'checkbox', 'image', 'editor', 'repeater' );

	/**
	 * Field types a repeater row may use: no editor (too slow per row) and no nested repeater.
	 */
	const ROW_TYPES = array( 'text', 'textarea', 'number', 'email', 'url', 'color', 'date', 'select', 'radio', 'checkbox', 'image' );

	/** Rows one repeater may hold. */
	const ROW_LIMIT = 100;

	/** Whether the shared script is queued. */
	private static $queued = false;

	/**
	 * A list of field descriptions, cleaned; fields without a key, and
	 * repeated keys, are dropped.
	 *
	 * @param mixed $fields Incoming list.
	 * @return array<int, array<string, mixed>>
	 */
	public static function clean_fields( $fields ): array {
		$clean = array();
		$seen  = array();
		foreach ( is_array( $fields ) ? $fields : array() as $field ) {
			if ( ! is_array( $field ) ) {
				continue;
			}
			$key = sanitize_key( (string) ( $field['key'] ?? '' ) );
			if ( '' === $key || isset( $seen[ $key ] ) ) {
				continue;
			}
			$seen[ $key ] = true;
			$type         = in_array( $field['type'] ?? '', self::TYPES, true ) ? $field['type'] : 'text';
			$clean[]      = array(
				'key'         => $key,
				'label'       => sanitize_text_field( (string) ( $field['label'] ?? '' ) ),
				'type'        => $type,
				'description' => sanitize_text_field( (string) ( $field['description'] ?? '' ) ),
				'default'     => sanitize_textarea_field( (string) ( $field['default'] ?? '' ) ),
				'options'     => sanitize_textarea_field( (string) ( $field['options'] ?? '' ) ),
				'required'    => ! empty( $field['required'] ),
				'width'       => 'half' === ( $field['width'] ?? '' ) ? 'half' : 'full',
				// Show this field only when another one says so. An empty
				// key means "always", which is what every field was before.
				'show_if'     => sanitize_key( (string) ( $field['show_if'] ?? '' ) ),
				'show_if_is'  => in_array( $field['show_if_is'] ?? 'is', array( 'is', 'is_not', 'filled', 'empty' ), true ) ? $field['show_if_is'] : 'is',
				'show_if_to'  => sanitize_text_field( (string) ( $field['show_if_to'] ?? '' ) ),
				'subfields'   => 'repeater' === $type ? self::clean_subfields( $field['subfields'] ?? array() ) : array(),
			);
		}

		return $clean;
	}

	/**
	 * A repeater's row fields, cleaned.
	 * Rows get no conditions, width or nested repeater: the editor has no way to show those per row.
	 *
	 * @param mixed $subfields Incoming list.
	 * @return array<int, array<string, mixed>>
	 */
	public static function clean_subfields( $subfields ): array {
		$clean = array();
		$seen  = array();

		foreach ( is_array( $subfields ) ? $subfields : array() as $sub ) {
			if ( ! is_array( $sub ) ) {
				continue;
			}

			$key = sanitize_key( (string) ( $sub['key'] ?? '' ) );

			if ( '' === $key || isset( $seen[ $key ] ) ) {
				continue;
			}

			$seen[ $key ] = true;
			$clean[]      = array(
				'key'      => $key,
				'label'    => sanitize_text_field( (string) ( $sub['label'] ?? '' ) ),
				'type'     => in_array( $sub['type'] ?? '', self::ROW_TYPES, true ) ? $sub['type'] : 'text',
				'options'  => sanitize_textarea_field( (string) ( $sub['options'] ?? '' ) ),
				'default'  => sanitize_text_field( (string) ( $sub['default'] ?? '' ) ),
				// A row field is never "required": a repeater with no rows is
				// a legitimate answer, and there is nothing to enforce it on.
				'required' => false,
			);
		}

		return $clean;
	}

	/**
	 * A repeater's rows, cleaned and renumbered in the order they arrived.
	 *
	 * @param array<string, mixed> $field The repeater field.
	 * @param mixed                $value What was sent.
	 * @return array<int, array<string, string>>
	 */
	public static function clean_rows( array $field, $value ): array {
		$rows      = array();
		$subfields = (array) ( $field['subfields'] ?? array() );

		if ( ! is_array( $value ) || array() === $subfields ) {
			return $rows;
		}

		foreach ( $value as $row ) {
			if ( ! is_array( $row ) ) {
				continue;
			}

			$clean = array();
			$any   = false;

			foreach ( $subfields as $sub ) {
				$cell                 = self::clean_value( $sub, $row[ $sub['key'] ] ?? '' );
				$clean[ $sub['key'] ] = $cell;
				$any                  = $any || '' !== $cell;
			}

			// A row where every cell is empty is the template row, or one
			// somebody added and did not fill in.
			if ( $any ) {
				$rows[] = $clean;
			}

			if ( count( $rows ) >= self::ROW_LIMIT ) {
				break;
			}
		}

		return $rows;
	}

	/**
	 * Choices from "value : Label".
	 *
	 * @param string $options The lines.
	 * @return array<string, string> value => label
	 */
	public static function choices( string $options ): array {
		$choices = array();
		foreach ( preg_split( '/[\r\n]+/', $options, -1, PREG_SPLIT_NO_EMPTY ) as $line ) {
			$parts = array_map( 'trim', explode( ':', $line, 2 ) );
			if ( '' === $parts[0] ) {
				continue;
			}
			$choices[ $parts[0] ] = isset( $parts[1] ) && '' !== $parts[1] ? $parts[1] : $parts[0];
		}

		return $choices;
	}

	/**
	 * A submitted value, cleaned for its field's type.
	 *
	 * @param array<string, mixed> $field The field.
	 * @param mixed                $value What was sent.
	 * @return string
	 */
	public static function clean_value( array $field, $value ): string {
		$value = is_scalar( $value ) ? (string) $value : '';
		switch ( $field['type'] ) {
			case 'textarea':
				return sanitize_textarea_field( $value );
			case 'editor':
				return wp_kses_post( $value );
			case 'number':
				return is_numeric( $value ) ? (string) ( 0 + $value ) : '';
			case 'email':
				return sanitize_email( $value );
			case 'url':
				return esc_url_raw( $value );
			case 'color':
				return (string) sanitize_hex_color( $value );
			case 'date':
				return preg_match( '/^\d{4}-\d{2}-\d{2}$/', $value ) ? $value : '';
			case 'select':
			case 'radio':
				return array_key_exists( $value, self::choices( (string) $field['options'] ) ) ? $value : '';
			case 'checkbox':
				return '' !== $value && '0' !== $value ? '1' : '';
			case 'image':
				return (string) absint( $value ) === $value && wp_attachment_is_image( (int) $value ) ? $value : '';
		}

		return sanitize_text_field( $value );
	}

	/**
	 * A value as HTML, as its field's type shows it.
	 *
	 * @param array<string, mixed> $field The field.
	 * @param mixed                $value The value: a string, or rows for a repeater.
	 * @return string
	 */
	public static function display( array $field, $value ): string {
		if ( 'repeater' === ( $field['type'] ?? '' ) ) {
			return self::display_rows( $field, is_array( $value ) ? $value : array() );
		}

		$value = is_scalar( $value ) ? (string) $value : '';

		if ( '' === $value ) {
			return '';
		}
		switch ( $field['type'] ) {
			case 'image':
				return (string) wp_get_attachment_image( (int) $value, 'large' );
			case 'editor':
				return wp_kses_post( wpautop( $value ) );
			case 'textarea':
				return nl2br( esc_html( $value ) );
			case 'url':
				return sprintf( '<a href="%1$s">%2$s</a>', esc_url( $value ), esc_html( $value ) );
			case 'email':
				return sprintf( '<a href="mailto:%1$s">%1$s</a>', esc_html( $value ) );
			case 'checkbox':
				return esc_html__( 'Yes', 'adminify' );
			case 'select':
			case 'radio':
				$choices = self::choices( (string) $field['options'] );
				return esc_html( $choices[ $value ] ?? $value );
		}

		return esc_html( $value );
	}

	/**
	 * Fields' values from a form post, cleaned; plus the labels of required
	 * fields left empty.
	 *
	 * @param array<int, array<string, mixed>> $fields The fields.
	 * @param array<string, mixed>             $posted The posted values, unslashed, by key.
	 * @return array{values: array<string, mixed>, missing: string[]}
	 */
	public static function collect( array $fields, array $posted ): array {
		$values  = array();
		$missing = array();
		foreach ( $fields as $field ) {
			if ( 'repeater' === $field['type'] ) {
				$rows                    = self::clean_rows( $field, $posted[ $field['key'] ] ?? array() );
				$values[ $field['key'] ] = $rows;

				if ( $field['required'] && array() === $rows ) {
					$missing[] = '' !== $field['label'] ? $field['label'] : $field['key'];
				}

				continue;
			}

			$value                   = self::clean_value( $field, $posted[ $field['key'] ] ?? '' );
			$values[ $field['key'] ] = $value;
			if ( $field['required'] && '' === $value ) {
				$missing[] = '' !== $field['label'] ? $field['label'] : $field['key'];
			}
		}

		return array(
			'values'  => $values,
			'missing' => $missing,
		);
	}

	/**
	 * Draw fields as wp-admin rows.
	 *
	 * @param array<int, array<string, mixed>> $fields The fields.
	 * @param array<string, mixed>             $values Their values, by key; a key not there shows its default.
	 * @param string                           $name   Input name prefix: "box[key]".
	 * @return void
	 */
	public static function render_all( array $fields, array $values, string $name ): void {
		self::enqueue();
		echo '<div class="pxlbsadminify-fields">';
		foreach ( $fields as $field ) {
			$stored = $values[ $field['key'] ?? '' ] ?? null;
			$value  = 'repeater' === $field['type']
				? ''
				: ( array_key_exists( $field['key'], $values ) ? (string) $stored : (string) $field['default'] );
			$id    = 'pxlbsadminify-' . sanitize_html_class( $name ) . '-' . $field['key'];
			// Conditions ship as data for the shared script; without JavaScript every field shows.
			$rule = '';

			if ( '' !== (string) ( $field['show_if'] ?? '' ) ) {
				$rule = sprintf(
					' data-show-if="%1$s" data-show-if-is="%2$s" data-show-if-to="%3$s" data-show-if-name="%4$s"',
					esc_attr( (string) $field['show_if'] ),
					esc_attr( (string) $field['show_if_is'] ),
					esc_attr( (string) $field['show_if_to'] ),
					esc_attr( $name . '[' . $field['show_if'] . ']' )
				);
			}

			printf(
				'<div class="pxlbsadminify-field pxlbsadminify-field--%1$s pxlbsadminify-field--%2$s"%6$s><label class="pxlbsadminify-field__label" for="%3$s">%4$s%5$s</label>',
				esc_attr( $field['width'] ),
				esc_attr( $field['type'] ),
				esc_attr( $id ),
				esc_html( '' !== $field['label'] ? $field['label'] : $field['key'] ),
				$field['required'] ? ' <span class="pxlbsadminify-field__required" aria-hidden="true">*</span>' : '',
				$rule // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- built from escaped parts above.
			);
			if ( 'repeater' === $field['type'] ) {
				self::render_repeater( $field, $name . '[' . $field['key'] . ']', is_array( $stored ) ? $stored : array() );
			} else {
				self::render( $field, $name . '[' . $field['key'] . ']', $id, $value );
			}
			if ( '' !== $field['description'] ) {
				printf( '<p class="description">%s</p>', esc_html( $field['description'] ) );
			}
			echo '</div>';
		}
		echo '</div>';
	}

	/**
	 * One field's control.
	 *
	 * @param array<string, mixed> $field The field.
	 * @param string               $name  Input name.
	 * @param string               $id    Input id.
	 * @param string               $value Its value.
	 * @return void
	 */
	public static function render( array $field, string $name, string $id, string $value ): void {
		$required = $field['required'] ? ' required' : '';
		switch ( $field['type'] ) {
			case 'textarea':
				printf( '<textarea class="widefat" rows="4" id="%1$s" name="%2$s"%3$s>%4$s</textarea>', esc_attr( $id ), esc_attr( $name ), $required, esc_textarea( $value ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $required is a fixed string.
				return;
			case 'editor':
				wp_editor(
					$value,
					preg_replace( '/[^a-z]/', '', strtolower( $id ) ),
					array(
						'textarea_name' => $name,
						'textarea_rows' => 6,
						'media_buttons' => true,
					)
				);
				return;
			case 'select':
				printf( '<select class="widefat" id="%1$s" name="%2$s"%3$s><option value="">%4$s</option>', esc_attr( $id ), esc_attr( $name ), $required, esc_html__( 'Choose', 'adminify' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $required is a fixed string.
				foreach ( self::choices( (string) $field['options'] ) as $choice => $label ) {
					printf( '<option value="%1$s"%2$s>%3$s</option>', esc_attr( $choice ), selected( $value, $choice, false ), esc_html( $label ) );
				}
				echo '</select>';
				return;
			case 'radio':
				echo '<fieldset id="' . esc_attr( $id ) . '">';
				foreach ( self::choices( (string) $field['options'] ) as $choice => $label ) {
					printf( '<label class="pxlbsadminify-field__choice"><input type="radio" name="%1$s" value="%2$s"%3$s%4$s> %5$s</label>', esc_attr( $name ), esc_attr( $choice ), checked( $value, $choice, false ), $required, esc_html( $label ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- $required is a fixed string.
				}
				echo '</fieldset>';
				return;
			case 'checkbox':
				printf( '<input type="hidden" name="%1$s" value=""><label class="pxlbsadminify-field__choice"><input type="checkbox" id="%2$s" name="%1$s" value="1"%3$s> %4$s</label>', esc_attr( $name ), esc_attr( $id ), checked( $value, '1', false ), esc_html__( 'Yes', 'adminify' ) );
				return;
			case 'image':
				$url = $value ? (string) wp_get_attachment_image_url( (int) $value, 'medium' ) : '';
				printf(
					'<div class="pxlbsadminify-image" data-pxlbsadminify-image><input type="hidden" id="%1$s" name="%2$s" value="%3$s"><img src="%4$s" alt=""%5$s><button type="button" class="button" data-pick>%6$s</button> <button type="button" class="button-link button-link-delete" data-clear%7$s>%8$s</button></div>',
					esc_attr( $id ),
					esc_attr( $name ),
					esc_attr( $value ),
					esc_url( $url ),
					$url ? '' : ' hidden',
					esc_html__( 'Choose image', 'adminify' ),
					$url ? '' : ' hidden',
					esc_html__( 'Remove', 'adminify' )
				);
				return;
		}

		$types = array(
			'number' => 'number',
			'email'  => 'email',
			'url'    => 'url',
			'date'   => 'date',
			'color'  => 'text',
		);
		printf(
			'<input type="%1$s" class="%2$s" id="%3$s" name="%4$s" value="%5$s"%6$s%7$s>',
			esc_attr( $types[ $field['type'] ] ?? 'text' ),
			'color' === $field['type'] ? 'pxlbsadminify-color' : 'widefat',
			esc_attr( $id ),
			esc_attr( $name ),
			esc_attr( $value ),
			'number' === $field['type'] ? ' step="any"' : '',
			$required // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- a fixed string.
		);
	}

	/**
	 * A repeater: its rows, and a hidden template row cloned when Add is pressed.
	 * Row indexes only group a row's inputs; clean_rows() renumbers on save.
	 *
	 * @param array<string, mixed>             $field The repeater.
	 * @param string                           $name  Input name prefix.
	 * @param array<int, array<string, mixed>> $rows  Stored rows.
	 * @return void
	 */
	public static function render_repeater( array $field, string $name, array $rows ): void {
		$subfields = (array) ( $field['subfields'] ?? array() );

		if ( array() === $subfields ) {
			printf( '<p class="description">%s</p>', esc_html__( 'This repeater has no fields in it yet.', 'adminify' ) );

			return;
		}

		echo '<div class="pxlbsadminify-repeater" data-pxlbsadminify-repeater data-name="' . esc_attr( $name ) . '">';
		echo '<div class="pxlbsadminify-repeater__rows" data-rows>';

		$index = 0;

		foreach ( $rows as $row ) {
			self::render_row( $subfields, $name, (int) $index, is_array( $row ) ? $row : array() );
			++$index;
		}

		echo '</div>';

		// The template, kept out of the form so its inputs are never posted,
		// with __i__ for the index the script replaces.
		echo '<template data-row-template>';
		self::render_row( $subfields, $name, '__i__', array() );
		echo '</template>';

		printf(
			'<p class="pxlbsadminify-repeater__add"><button type="button" class="button" data-add>%s</button></p>',
			esc_html__( 'Add row', 'adminify' )
		);

		echo '</div>';
	}

	/**
	 * One row of a repeater.
	 *
	 * @param array<int, array<string, mixed>> $subfields The row's fields.
	 * @param string                           $name      Input name prefix.
	 * @param int|string                       $index     Row index, or __i__ for the template.
	 * @param array<string, mixed>             $row       Stored values.
	 * @return void
	 */
	private static function render_row( array $subfields, string $name, $index, array $row ): void {
		echo '<div class="pxlbsadminify-repeater__row" data-row>';
		echo '<div class="pxlbsadminify-repeater__cells">';

		foreach ( $subfields as $sub ) {
			$cell  = array_key_exists( $sub['key'], $row ) ? (string) $row[ $sub['key'] ] : (string) $sub['default'];
			$input = $name . '[' . $index . '][' . $sub['key'] . ']';
			$id    = 'pxlbsadminify-' . sanitize_html_class( $name . '-' . $index . '-' . $sub['key'] );

			echo '<div class="pxlbsadminify-repeater__cell">';
			printf(
				'<label class="pxlbsadminify-field__label" for="%1$s">%2$s</label>',
				esc_attr( $id ),
				esc_html( '' !== $sub['label'] ? $sub['label'] : $sub['key'] )
			);
			self::render( $sub, $input, $id, $cell );
			echo '</div>';
		}

		echo '</div>';
		printf(
			'<button type="button" class="button-link button-link-delete" data-remove aria-label="%1$s">%2$s</button>',
			esc_attr__( 'Remove this row', 'adminify' ),
			esc_html__( 'Remove', 'adminify' )
		);
		echo '</div>';
	}

	/**
	 * A repeater's rows, as a table.
	 *
	 * @param array<string, mixed>             $field The repeater.
	 * @param array<int, array<string, mixed>> $rows  Its rows.
	 * @return string
	 */
	private static function display_rows( array $field, array $rows ): string {
		$subfields = (array) ( $field['subfields'] ?? array() );

		if ( array() === $rows || array() === $subfields ) {
			return '';
		}

		$out = '<table class="pxlbsadminify-repeater-table"><thead><tr>';

		foreach ( $subfields as $sub ) {
			$out .= '<th>' . esc_html( '' !== $sub['label'] ? $sub['label'] : $sub['key'] ) . '</th>';
		}

		$out .= '</tr></thead><tbody>';

		foreach ( $rows as $row ) {
			$out .= '<tr>';

			foreach ( $subfields as $sub ) {
				$out .= '<td>' . self::display( $sub, is_array( $row ) ? ( $row[ $sub['key'] ] ?? '' ) : '' ) . '</td>';
			}

			$out .= '</tr>';
		}

		return $out . '</tbody></table>';
	}

	/**
	 * The media library, the colour picker, and the script and styles the
	 * fields share — queued once.
	 *
	 * @return void
	 */
	public static function enqueue(): void {
		if ( self::$queued ) {
			return;
		}
		self::$queued = true;
		wp_enqueue_media();
		wp_enqueue_style( 'wp-color-picker' );
		wp_enqueue_script( 'wp-color-picker' );

		// Built from dev/admin/core/custom-fields/ (vite.config.js).
		wp_enqueue_style( 'pxlbsadminify-custom-fields', PXLBSADMINIFY_ASSETS . 'admin/css/custom-fields' . Utils::assets_ext( '.css' ), array(), PXLBSADMINIFY_VER );
		wp_enqueue_script( 'pxlbsadminify-custom-fields', PXLBSADMINIFY_ASSETS . 'admin/js/custom-fields' . Utils::assets_ext( '.js' ), array( 'jquery', 'wp-color-picker' ), PXLBSADMINIFY_VER, true );
	}
}
