<?php
/**
 * Admin Columns — custom fields from the field plugins a site runs.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules\Admin\AdminColumns\Services;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Custom fields of a post type from active field plugins (ACF and its fork, Pods, Meta Box).
 * Each is asked only when its functions exist; a field none of them knows shows its raw meta.
 */
final class Fields {

	/**
	 * A post type's fields, name => label.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, string>
	 */
	public static function of( string $post_type ): array {
		return self::acf( $post_type ) + self::pods( $post_type ) + self::meta_box( $post_type );
	}

	/**
	 * A field's value for a post, ready to show.
	 *
	 * @param string $name    Field name.
	 * @param int    $post_id The post.
	 * @return mixed
	 */
	public static function value( string $name, int $post_id ) {
		if ( function_exists( 'get_field_object' ) ) {
			$field = get_field_object( $name, $post_id, false, true );
			if ( is_array( $field ) && ! empty( $field['type'] ) ) {
				return self::shown( (string) $field['type'], $field['value'] ?? null );
			}
		}

		if ( function_exists( 'rwmb_get_field_settings' ) && function_exists( 'rwmb_the_value' ) ) {
			$field = rwmb_get_field_settings( $name, array(), $post_id );
			if ( is_array( $field ) && ! empty( $field ) ) {
				return rwmb_the_value( $name, array(), $post_id, false );
			}
		}

		if ( function_exists( 'pods' ) ) {
			$pod = pods( (string) get_post_type( $post_id ), $post_id );
			if ( is_object( $pod ) && method_exists( $pod, 'fields' ) && $pod->fields( $name ) ) {
				return $pod->display( $name );
			}
		}

		return get_post_meta( $post_id, $name, true );
	}

	/**
	 * A raw field value, shown: an image as a thumbnail, a link as a link,
	 * a post or list of posts as titles, a choice list joined.
	 *
	 * @param string $type  Field type.
	 * @param mixed  $value Raw value.
	 * @return mixed
	 */
	private static function shown( string $type, $value ) {
		switch ( $type ) {
			case 'image':
				$id = is_array( $value ) ? (int) ( $value['ID'] ?? $value['id'] ?? 0 ) : (int) $value;
				return $id ? wp_get_attachment_image( $id, array( 48, 48 ), true, array( 'style' => 'width:48px;height:48px;object-fit:cover;border-radius:4px' ) ) : '';

			case 'url':
			case 'link':
				$url = is_array( $value ) ? (string) ( $value['url'] ?? '' ) : (string) $value;
				return '' !== $url ? sprintf( '<a href="%1$s" target="_blank" rel="noopener">%1$s</a>', esc_url( $url ) ) : '';

			case 'post_object':
			case 'relationship':
			case 'page_link':
				$titles = array();
				foreach ( (array) $value as $post ) {
					$titles[] = get_the_title( is_object( $post ) ? $post->ID : (int) $post );
				}
				return implode( ', ', array_filter( $titles ) );

			case 'true_false':
				return $value ? '✓' : '';
		}

		return is_array( $value ) ? implode( ', ', array_filter( array_map( static fn ( $one ) => is_scalar( $one ) ? (string) $one : '', $value ) ) ) : $value;
	}

	/**
	 * Fields of the `acf_*` API for a post type.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, string>
	 */
	private static function acf( string $post_type ): array {
		if ( ! function_exists( 'acf_get_field_groups' ) || ! function_exists( 'acf_get_fields' ) ) {
			return array();
		}

		$fields = array();
		foreach ( (array) acf_get_field_groups( array( 'post_type' => $post_type ) ) as $group ) {
			foreach ( (array) acf_get_fields( $group['key'] ?? '' ) as $field ) {
				if ( ! empty( $field['name'] ) ) {
					$fields[ (string) $field['name'] ] = (string) ( $field['label'] ?? $field['name'] );
				}
			}
		}

		return $fields;
	}

	/**
	 * Pods fields of a post type.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, string>
	 */
	private static function pods( string $post_type ): array {
		if ( ! function_exists( 'pods_api' ) ) {
			return array();
		}

		$fields = array();
		try {
			$api = pods_api();
			$ids = $api->load_pods(
				array(
					'object'      => $post_type,
					'fields'      => false,
					'return_type' => 'ids',
				)
			);
			foreach ( (array) $ids as $id ) {
				$pod = $api->load_pod( array( 'id' => $id ), false );
				foreach ( (array) ( $pod ? $pod->get_fields() : array() ) as $name => $field ) {
					$fields[ (string) $name ] = (string) ( $field['label'] ?? $name );
				}
			}
		} catch ( \Throwable $e ) {
			return $fields;
		}

		return $fields;
	}

	/**
	 * Meta Box fields of a post type.
	 *
	 * @param string $post_type Post type.
	 * @return array<string, string>
	 */
	private static function meta_box( string $post_type ): array {
		if ( ! function_exists( 'rwmb_get_object_fields' ) ) {
			return array();
		}

		$fields = array();
		foreach ( (array) rwmb_get_object_fields( $post_type ) as $id => $field ) {
			// Layout-only fields hold no value.
			if ( ! is_array( $field ) || in_array( $field['type'] ?? '', array( 'heading', 'divider', 'custom_html', 'button' ), true ) ) {
				continue;
			}
			$fields[ (string) $id ] = (string) ( ( $field['name'] ?? '' ) ?: $id );
		}

		return $fields;
	}
}
