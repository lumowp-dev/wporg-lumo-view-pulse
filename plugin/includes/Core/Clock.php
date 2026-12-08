<?php
/**
 * Shared clock.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Core;

defined( 'ABSPATH' ) || exit;

/**
 * DateTimeImmutable helper using the plugin timezone setting.
 */
class Clock {

	/**
	 * Current instant in the counting timezone.
	 *
	 * @since 1.0.0
	 * @return \DateTimeImmutable
	 */
	public static function now(): \DateTimeImmutable {
		return new \DateTimeImmutable( 'now', self::timezone() );
	}

	/**
	 * Timezone object from settings.
	 *
	 * @since 1.0.0
	 * @return \DateTimeZone
	 */
	public static function timezone(): \DateTimeZone {
		if ( 'gmt' === Settings::get( 'timezone', 'local' ) ) {
			return new \DateTimeZone( 'UTC' );
		}
		return wp_timezone();
	}

	/**
	 * Instant from a unix timestamp.
	 *
	 * @since 1.0.0
	 *
	 * @param int $timestamp Unix timestamp.
	 * @return \DateTimeImmutable
	 */
	public static function from_timestamp( int $timestamp ): \DateTimeImmutable {
		return ( new \DateTimeImmutable( '@' . $timestamp ) )->setTimezone( self::timezone() );
	}
}
