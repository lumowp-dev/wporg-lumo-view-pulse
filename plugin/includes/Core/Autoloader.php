<?php
/**
 * PSR-4 autoloader.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse;

defined( 'ABSPATH' ) || exit;

/**
 * Autoloader.
 */
class Autoloader {

	/**
	 * Register spl autoload.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		spl_autoload_register( array( __CLASS__, 'load' ) );
	}

	/**
	 * Load a class file.
	 *
	 * @since 1.0.0
	 *
	 * @param string $class Class name.
	 */
	public static function load( string $class ): void {
		$prefix = 'LumoViewPulse\\';
		$len    = strlen( $prefix );
		if ( 0 !== strncmp( $prefix, $class, $len ) ) {
			return;
		}

		$relative = substr( $class, $len );
		$file     = LUMOVIPU_PATH . 'includes/' . str_replace( '\\', '/', $relative ) . '.php';
		if ( is_readable( $file ) ) {
			require $file;
		}
	}
}
