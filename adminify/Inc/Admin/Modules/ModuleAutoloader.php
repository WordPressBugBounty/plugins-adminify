<?php
/**
 * Autoloader for classes inside module folders.
 *
 * @package PXLBSAdminify\Inc\Admin\Modules
 * @since 5.0.0
 */

namespace PXLBSAdminify\Inc\Admin\Modules;

// No, Direct access Sir !!!
if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Maps a module's namespace onto its folder, which Composer's PSR-4 rules cannot reach.
 * Prefixes come from the manifests, so nothing loads until a class is referenced.
 */
class ModuleAutoloader {

	/**
	 * Namespace prefix => module directory.
	 *
	 * @var array<string, string>
	 */
	private static $prefixes = array();

	/** Whether spl_autoload_register() has run. */
	private static $registered = false;

	/**
	 * Point a namespace prefix at the folder holding it.
	 *
	 * @param string $prefix Namespace prefix, no trailing separator.
	 * @param string $dir    Absolute directory.
	 */
	public static function add( string $prefix, string $dir ): void {
		self::$prefixes[ trim( $prefix, '\\' ) . '\\' ] = rtrim( $dir, '/\\' );

		if ( ! self::$registered ) {
			self::$registered = true;
			spl_autoload_register( array( self::class, 'load' ) );
		}
	}

	/**
	 * Resolve a class to a file under one of the registered modules.
	 *
	 * @param string $class Fully-qualified class name.
	 */
	public static function load( string $class ): void {
		foreach ( self::$prefixes as $prefix => $dir ) {
			if ( 0 !== strpos( $class, $prefix ) ) {
				continue;
			}

			$relative = substr( $class, strlen( $prefix ) );
			$file     = $dir . '/' . str_replace( '\\', '/', $relative ) . '.php';

			if ( is_readable( $file ) ) {
				require_once $file;
				return;
			}
		}
	}
}
