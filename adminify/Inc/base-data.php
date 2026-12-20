<?php
/**
 * Base for data objects with defaults.
 *
 * @package PXLBSAdminify\Inc
 * @since 1.0.1
 */

namespace PXLBSAdminify\Inc;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Base for data objects with defaults.
 */
abstract class Base_Data {

	private $data;

	final public function get( $data = null ) {
		$this->ensure_data();

		return self::get_items( $this->data, $data );
	}

	final public function set( $key, $value = null ) {
		if ( is_array( $key ) ) {
			$this->data = array_merge( $this->get_defaults(), $key );
		} else {
			$this->ensure_data();
			$this->data[ $key ] = $value;
		}
	}

	public function delete( $key = null ) {
		if ( $key ) {
			unset( $this->data[ $key ] );
		} else {
			$this->data = array();
		}
	}

	final protected static function get_items( array $haystack, $needle = null ) {
		if ( $needle ) {
			return isset( $haystack[ $needle ] ) ? $haystack[ $needle ] : null;
		}

		return $haystack;
	}

	protected function get_defaults() {
		return array();
	}

	private function ensure_data() {
		if ( null === $this->data ) {
			$this->data = $this->get_defaults();
		}
	}

}
