<?php
/**
 * Client IP resolver (never stored).
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

use LumoViewPulse\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Resolve and match visitor IPs.
 */
class IpResolver {

	/**
	 * Current visitor IP.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function current(): string {
		$remote = self::header( 'REMOTE_ADDR' );
		$strategy = (string) Settings::get( 'ip_strategy', 'remote_addr' );

		if ( 'remote_addr' === $strategy ) {
			return $remote;
		}

		$trusted = self::cidr_list( (string) Settings::get( 'trusted_proxy_cidrs', '' ) );
		$is_proxy = self::ip_in_list( $remote, $trusted );

		if ( 'trusted' === $strategy && ! $is_proxy ) {
			return $remote;
		}

		$forwarded = self::header( 'HTTP_X_FORWARDED_FOR' );
		if ( '' !== $forwarded ) {
			$parts = explode( ',', $forwarded );
			$first = trim( $parts[0] );
			if ( self::is_ip( $first ) ) {
				return $first;
			}
		}

		return $remote;
	}

	/**
	 * Whether the IP matches an exclude list (exact, IPv4 wildcard, CIDR).
	 *
	 * Hook: lumovipu/ip/allow_private - allow matching private IPs for excludes.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ip   IP.
	 * @param string $list Newline or comma list.
	 * @return bool
	 */
	public static function is_excluded( string $ip, string $list ): bool {
		if ( '' === $ip || '' === trim( $list ) ) {
			return false;
		}

		$allow_private = (bool) apply_filters( 'lumovipu/ip/allow_private', true, $ip );
		if ( ! $allow_private && self::is_private( $ip ) ) {
			return false;
		}

		return self::ip_in_list( $ip, self::cidr_list( $list ) );
	}

	/**
	 * Parse list of rules.
	 *
	 * @since 1.0.0
	 *
	 * @param string $raw Raw list.
	 * @return array<int, string>
	 */
	public static function cidr_list( string $raw ): array {
		$parts = preg_split( '/[\s,]+/', $raw );
		if ( ! is_array( $parts ) ) {
			return array();
		}
		$out = array();
		foreach ( $parts as $part ) {
			$part = trim( $part );
			if ( '' !== $part ) {
				$out[] = $part;
			}
		}
		return $out;
	}

	/**
	 * Match IP against rules.
	 *
	 * @since 1.0.0
	 *
	 * @param string             $ip    IP.
	 * @param array<int, string> $rules Rules.
	 * @return bool
	 */
	public static function ip_in_list( string $ip, array $rules ): bool {
		foreach ( $rules as $rule ) {
			if ( self::match_rule( $ip, $rule ) ) {
				return true;
			}
		}
		return false;
	}

	/**
	 * Match one rule.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ip   IP.
	 * @param string $rule Rule.
	 * @return bool
	 */
	private static function match_rule( string $ip, string $rule ): bool {
		if ( $ip === $rule ) {
			return true;
		}

		if ( false !== strpos( $rule, '*' ) && filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 ) ) {
			$regex = '/^' . str_replace( '\*', '[0-9]{1,3}', preg_quote( $rule, '/' ) ) . '$/';
			return (bool) preg_match( $regex, $ip );
		}

		if ( false !== strpos( $rule, '/' ) ) {
			return self::in_cidr( $ip, $rule );
		}

		return false;
	}

	/**
	 * CIDR match for IPv4/IPv6.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ip   IP.
	 * @param string $cidr CIDR.
	 * @return bool
	 */
	private static function in_cidr( string $ip, string $cidr ): bool {
		$parts = explode( '/', $cidr, 2 );
		if ( 2 !== count( $parts ) ) {
			return false;
		}
		$subnet = $parts[0];
		$mask   = (int) $parts[1];
		$ip_bin = @inet_pton( $ip );
		$net_bin = @inet_pton( $subnet );
		if ( false === $ip_bin || false === $net_bin || strlen( $ip_bin ) !== strlen( $net_bin ) ) {
			return false;
		}
		$len = strlen( $ip_bin );
		$max = 8 * $len;
		if ( $mask < 0 || $mask > $max ) {
			return false;
		}
		$bytes = intdiv( $mask, 8 );
		$bits  = $mask % 8;
		if ( $bytes > 0 && substr( $ip_bin, 0, $bytes ) !== substr( $net_bin, 0, $bytes ) ) {
			return false;
		}
		if ( 0 === $bits ) {
			return true;
		}
		$mask_byte = chr( ( 0xFF << ( 8 - $bits ) ) & 0xFF );
		return ( $ip_bin[ $bytes ] & $mask_byte ) === ( $net_bin[ $bytes ] & $mask_byte );
	}

	/**
	 * Valid IP.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public static function is_ip( string $ip ): bool {
		return (bool) filter_var( $ip, FILTER_VALIDATE_IP );
	}

	/**
	 * Private or reserved.
	 *
	 * @since 1.0.0
	 *
	 * @param string $ip IP.
	 * @return bool
	 */
	public static function is_private( string $ip ): bool {
		if ( ! self::is_ip( $ip ) ) {
			return false;
		}
		return false === filter_var( $ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE );
	}

	/**
	 * Read a server key.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key Key.
	 * @return string
	 */
	private static function header( string $key ): string {
		if ( empty( $_SERVER[ $key ] ) ) {
			return '';
		}
		return sanitize_text_field( wp_unslash( $_SERVER[ $key ] ) );
	}
}
