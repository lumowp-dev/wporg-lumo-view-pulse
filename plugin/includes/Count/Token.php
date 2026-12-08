<?php
/**
 * HMAC hit tokens for cached pages.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

defined( 'ABSPATH' ) || exit;

/**
 * Time-limited HMAC token bound to one object. Do not use wp_rest nonces in cached HTML.
 */
class Token {

	public const TTL = 12 * HOUR_IN_SECONDS;

	/**
	 * Issue a token for one countable object.
	 *
	 * @since 1.0.0
	 * @since 1.12.0 Bound to object ID and kind.
	 *
	 * @param int    $object_id Object ID.
	 * @param string $kind      Kind slug.
	 * @return string
	 */
	public static function issue( int $object_id, string $kind = 'post' ): string {
		$kind   = sanitize_key( $kind );
		$issued = time();
		$sig    = hash_hmac( 'sha256', self::payload( $object_id, $kind, $issued ), wp_salt( 'auth' ) );
		return $issued . '.' . $sig;
	}

	/**
	 * Validate a token for the claimed object.
	 *
	 * @since 1.0.0
	 * @since 1.12.0 Requires matching object ID and kind.
	 *
	 * @param string $token     Token.
	 * @param int    $object_id Object ID.
	 * @param string $kind      Kind slug.
	 * @return bool
	 */
	public static function validate( string $token, int $object_id, string $kind = 'post' ): bool {
		$parts = explode( '.', $token, 2 );
		if ( 2 !== count( $parts ) || $object_id < 1 ) {
			return false;
		}

		$issued = (int) $parts[0];
		$sig    = $parts[1];
		if ( $issued < 1 || ( time() - $issued ) > self::TTL ) {
			return false;
		}

		$kind     = sanitize_key( $kind );
		$expected = hash_hmac( 'sha256', self::payload( $object_id, $kind, $issued ), wp_salt( 'auth' ) );
		return hash_equals( $expected, $sig );
	}

	/**
	 * HMAC payload.
	 *
	 * @since 1.12.0
	 *
	 * @param int    $object_id Object ID.
	 * @param string $kind      Kind slug.
	 * @param int    $issued    Unix issued time.
	 * @return string
	 */
	private static function payload( int $object_id, string $kind, int $issued ): string {
		return (string) get_current_blog_id() . '|' . $kind . '|' . $object_id . '|' . $issued;
	}
}
