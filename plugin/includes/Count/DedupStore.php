<?php
/**
 * Session deduplication.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

use LumoViewPulse\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Cookie / localStorage payload helper.
 */
class DedupStore {

	public const MAX_IDS = 200;

	/**
	 * Cookie name for this site.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function cookie_name(): string {
		$blog = get_current_blog_id();
		return 1 === $blog ? 'lumovipu_visit' : 'lumovipu_visit_' . $blog;
	}

	/**
	 * Whether consent allows storage writes.
	 *
	 * Hook: lumovipu/count/consent - visitor consent.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function has_consent(): bool {
		return (bool) apply_filters( 'lumovipu/count/consent', true );
	}

	/**
	 * Read seen IDs from request cookie.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function read_cookie(): array {
		$name = self::cookie_name();
		if ( empty( $_COOKIE[ $name ] ) ) {
			return self::empty_payload();
		}
		$raw = sanitize_text_field( wp_unslash( $_COOKIE[ $name ] ) );
		return self::decode( $raw );
	}

	/**
	 * Decode a JSON payload.
	 *
	 * @since 1.0.0
	 *
	 * @param string $raw Raw JSON.
	 * @return array<string, mixed>
	 */
	public static function decode( string $raw ): array {
		$data = json_decode( $raw, true );
		if ( ! is_array( $data ) ) {
			return self::empty_payload();
		}
		$seen = isset( $data['seen'] ) && is_array( $data['seen'] ) ? $data['seen'] : array();
		return array(
			'v'   => 1,
			'sid' => isset( $data['sid'] ) ? sanitize_text_field( (string) $data['sid'] ) : wp_generate_uuid4(),
			'exp' => isset( $data['exp'] ) ? (int) $data['exp'] : 0,
			'seen'=> $seen,
		);
	}

	/**
	 * Empty payload.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function empty_payload(): array {
		return array(
			'v'    => 1,
			'sid'  => wp_generate_uuid4(),
			'exp'  => 0,
			'seen' => array( 'post' => array() ),
		);
	}

	/**
	 * Whether this object was already counted inside the interval.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $payload Payload.
	 * @param string               $kind    Kind slug.
	 * @param int                  $id      Object ID.
	 * @return bool
	 */
	public static function already_seen( array $payload, string $kind, int $id ): bool {
		$hours = max( 1, min( 720, (int) Settings::get( 'interval_hours', 24 ) ) );
		$exp   = isset( $payload['exp'] ) ? (int) $payload['exp'] : 0;
		if ( $exp > 0 && time() > $exp ) {
			return false;
		}
		if ( $exp < 1 ) {
			return false;
		}
		$seen = isset( $payload['seen'][ $kind ] ) && is_array( $payload['seen'][ $kind ] ) ? $payload['seen'][ $kind ] : array();
		return in_array( $id, array_map( 'intval', $seen ), true );
	}

	/**
	 * Mark an ID as seen and return the encoded cookie value.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $payload Payload.
	 * @param string               $kind    Kind.
	 * @param int                  $id      ID.
	 * @return array<string, mixed>
	 */
	public static function mark( array $payload, string $kind, int $id ): array {
		$hours = max( 1, min( 720, (int) Settings::get( 'interval_hours', 24 ) ) );
		if ( empty( $payload['exp'] ) || time() > (int) $payload['exp'] ) {
			$payload['exp']  = time() + ( $hours * HOUR_IN_SECONDS );
			$payload['seen'] = array();
		}
		if ( ! isset( $payload['seen'][ $kind ] ) || ! is_array( $payload['seen'][ $kind ] ) ) {
			$payload['seen'][ $kind ] = array();
		}
		$payload['seen'][ $kind ][] = $id;
		$payload['seen'][ $kind ]   = array_values( array_unique( array_map( 'intval', $payload['seen'][ $kind ] ) ) );
		if ( count( $payload['seen'][ $kind ] ) > self::MAX_IDS ) {
			$payload['seen'][ $kind ] = array_slice( $payload['seen'][ $kind ], -1 * self::MAX_IDS );
		}
		return $payload;
	}

	/**
	 * Persist cookie if consent allows.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $payload Payload.
	 */
	public static function write_cookie( array $payload ): void {
		if ( ! self::has_consent() ) {
			return;
		}
		if ( 'cookie' !== Settings::get( 'storage', 'cookie' ) ) {
			return;
		}

		$json = wp_json_encode( $payload );
		if ( ! is_string( $json ) ) {
			return;
		}

		$chunks = str_split( $json, 3980 );
		$name   = self::cookie_name();
		$path   = COOKIEPATH ? COOKIEPATH : '/';
		if ( '/' !== substr( $path, -1 ) ) {
			$path .= '/';
		}

		$options = array(
			'expires'  => isset( $payload['exp'] ) ? (int) $payload['exp'] : time() + DAY_IN_SECONDS,
			'path'     => $path,
			'domain'   => COOKIE_DOMAIN,
			'secure'   => is_ssl(),
			'httponly' => false,
			'samesite' => 'Lax',
		);

		if ( ! headers_sent() ) {
			setcookie( $name, $chunks[0], $options );
		}
		$_COOKIE[ $name ] = $chunks[0];
	}
}
