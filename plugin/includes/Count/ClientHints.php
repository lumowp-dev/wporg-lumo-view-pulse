<?php
/**
 * Client dimension hints.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

defined( 'ABSPATH' ) || exit;

/**
 * Device / browser / referrer class (no raw IP).
 */
class ClientHints {

	/**
	 * Build dimension map from the current request.
	 *
	 * @since 1.0.0
	 * @return array<string, string>
	 */
	public static function collect(): array {
		$ua  = self::user_agent();
		$ref = isset( $_SERVER['HTTP_REFERER'] ) ? esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) ) : '';

		return array(
			'device'  => self::device( $ua ),
			'browser' => self::browser( $ua ),
			'os'      => self::os( $ua ),
			'ref'     => self::ref_class( $ref ),
			'lang'    => self::lang(),
		);
	}

	/**
	 * Sanitized UA.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function user_agent(): string {
		if ( empty( $_SERVER['HTTP_USER_AGENT'] ) ) {
			return '';
		}
		return sanitize_text_field( wp_unslash( $_SERVER['HTTP_USER_AGENT'] ) );
	}

	/**
	 * Device class.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ua UA.
	 * @return string
	 */
	private static function device( string $ua ): string {
		$ua = strtolower( $ua );
		if ( preg_match( '/tablet|ipad/', $ua ) ) {
			return 'tablet';
		}
		if ( preg_match( '/mobi|android|iphone/', $ua ) ) {
			return 'mobile';
		}
		return 'desktop';
	}

	/**
	 * Browser class.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ua UA.
	 * @return string
	 */
	private static function browser( string $ua ): string {
		$ua = strtolower( $ua );
		if ( false !== strpos( $ua, 'edg/' ) ) {
			return 'edge';
		}
		if ( false !== strpos( $ua, 'firefox' ) ) {
			return 'firefox';
		}
		if ( false !== strpos( $ua, 'safari' ) && false === strpos( $ua, 'chrome' ) ) {
			return 'safari';
		}
		if ( false !== strpos( $ua, 'chrome' ) ) {
			return 'chrome';
		}
		return 'other';
	}

	/**
	 * OS class.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ua UA.
	 * @return string
	 */
	private static function os( string $ua ): string {
		$ua = strtolower( $ua );
		if ( false !== strpos( $ua, 'windows' ) ) {
			return 'windows';
		}
		if ( false !== strpos( $ua, 'mac os' ) || false !== strpos( $ua, 'macintosh' ) ) {
			return 'macos';
		}
		if ( false !== strpos( $ua, 'android' ) ) {
			return 'android';
		}
		if ( false !== strpos( $ua, 'iphone' ) || false !== strpos( $ua, 'ipad' ) ) {
			return 'ios';
		}
		if ( false !== strpos( $ua, 'linux' ) ) {
			return 'linux';
		}
		return 'other';
	}

	/**
	 * Referrer class.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ref Referrer URL.
	 * @return string
	 */
	private static function ref_class( string $ref ): string {
		if ( '' === $ref ) {
			return 'other';
		}
		$host = wp_parse_url( $ref, PHP_URL_HOST );
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( is_string( $host ) && is_string( $home ) && 0 === strcasecmp( $host, $home ) ) {
			return 'internal';
		}
		$search = array( 'google.', 'bing.', 'yahoo.', 'duckduckgo.', 'baidu.', 'yandex.' );
		$social = array( 'facebook.', 'instagram.', 't.co', 'twitter.', 'x.com', 'linkedin.', 'pinterest.', 'reddit.', 'telegram.', 'whatsapp.' );
		$hay    = strtolower( (string) $host );
		foreach ( $search as $needle ) {
			if ( false !== strpos( $hay, $needle ) ) {
				return 'search';
			}
		}
		foreach ( $social as $needle ) {
			if ( false !== strpos( $hay, $needle ) ) {
				return 'social';
			}
		}
		return 'other';
	}

	/**
	 * Accept-Language short tag.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	private static function lang(): string {
		if ( empty( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) ) {
			return 'und';
		}
		$raw = sanitize_text_field( wp_unslash( $_SERVER['HTTP_ACCEPT_LANGUAGE'] ) );
		$tag = strtolower( substr( $raw, 0, 2 ) );
		return preg_match( '/^[a-z]{2}$/', $tag ) ? $tag : 'und';
	}
}
