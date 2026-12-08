<?php
/**
 * Object-cache write buffer.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

use LumoViewPulse\Core\Settings;
use LumoViewPulse\Storage\HitsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Crash-safe buffer: registry keys stay until DB write succeeds.
 */
class WriteBuffer {

	public const REGISTRY = 'lumovipu_buffer_keys';
	public const PREFIX   = 'lumovipu_buf_';

	/**
	 * Whether buffering is active.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function enabled(): bool {
		return (bool) Settings::get( 'object_cache', false ) && wp_using_ext_object_cache();
	}

	/**
	 * Queue an increment.
	 *
	 * @since 1.0.0
	 *
	 * @param int $object_id   ID.
	 * @param int $object_kind Kind.
	 * @param int $amount      Amount.
	 */
	public static function queue( int $object_id, int $object_kind, int $amount = 1 ): void {
		if ( ! self::enabled() ) {
			HitsRepository::increment( $object_id, $object_kind, $amount );
			return;
		}

		$key      = $object_kind . ':' . $object_id;
		$cache_id = self::PREFIX . md5( $key );
		$current  = wp_cache_get( $cache_id, 'lumovipu' );
		$current  = is_numeric( $current ) ? (int) $current : 0;
		wp_cache_set( $cache_id, $current + $amount, 'lumovipu', DAY_IN_SECONDS );

		$registry = wp_cache_get( self::REGISTRY, 'lumovipu' );
		if ( ! is_array( $registry ) ) {
			$registry = array();
		}
		$registry[ $key ] = $cache_id;
		wp_cache_set( self::REGISTRY, $registry, 'lumovipu', DAY_IN_SECONDS );
		wp_cache_set( 'lumovipu_buffer_updated', time(), 'lumovipu', DAY_IN_SECONDS );
	}

	/**
	 * Flush buffer to MySQL.
	 *
	 * @since 1.0.0
	 * @return int Rows flushed.
	 */
	public static function flush(): int {
		if ( ! wp_using_ext_object_cache() ) {
			return 0;
		}

		$registry = wp_cache_get( self::REGISTRY, 'lumovipu' );
		if ( ! is_array( $registry ) || empty( $registry ) ) {
			return 0;
		}

		$flushed = 0;
		$left    = $registry;

		foreach ( $registry as $key => $cache_id ) {
			$amount = wp_cache_get( $cache_id, 'lumovipu' );
			if ( ! is_numeric( $amount ) || (int) $amount < 1 ) {
				unset( $left[ $key ] );
				wp_cache_delete( $cache_id, 'lumovipu' );
				continue;
			}

			$parts = explode( ':', (string) $key );
			if ( 2 !== count( $parts ) ) {
				continue;
			}

			HitsRepository::increment( (int) $parts[1], (int) $parts[0], (int) $amount );
			wp_cache_delete( $cache_id, 'lumovipu' );
			unset( $left[ $key ] );
			++$flushed;
		}

		wp_cache_set( self::REGISTRY, $left, 'lumovipu', DAY_IN_SECONDS );
		wp_cache_set( 'lumovipu_last_flush', time(), 'lumovipu', DAY_IN_SECONDS );
		return $flushed;
	}
}
