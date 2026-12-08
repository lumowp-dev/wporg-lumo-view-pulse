<?php
/**
 * REST hit endpoint.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Rest;

use LumoViewPulse\Count\Counter;
use LumoViewPulse\Count\DedupStore;
use LumoViewPulse\Count\Token;

defined( 'ABSPATH' ) || exit;

/**
 * Public hit route.
 */
class HitController {

	/**
	 * Register routes.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		register_rest_route(
			'lumo-view-pulse/v1',
			'/hit',
			array(
				'methods'             => array( 'POST', 'GET' ),
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'id'      => array(
						'type'     => 'integer',
						'required' => true,
					),
					'kind'    => array(
						'type'    => 'string',
						'default' => 'post',
					),
					'token'   => array(
						'type'     => 'string',
						'required' => true,
					),
					'storage' => array(
						'type'    => 'string',
						'default' => 'cookie',
					),
					'seen'    => array(
						'type'    => 'string',
						'default' => '',
					),
				),
			)
		);
	}

	/**
	 * Handle a hit.
	 *
	 * Hook: lumovipu/ajax/before_hit, lumovipu/ajax/response
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function handle( \WP_REST_Request $request ) {
		do_action( 'lumovipu/ajax/before_hit', $request->get_params() );

		if ( ! self::origin_ok() ) {
			return new \WP_REST_Response( array( 'ok' => false, 'code' => 'origin' ), 403 );
		}

		$id   = (int) $request->get_param( 'id' );
		$kind = sanitize_key( (string) $request->get_param( 'kind' ) );
		if ( ! in_array( $kind, array( 'post', 'term', 'author', 'site', 'other' ), true ) ) {
			$kind = 'post';
		}

		$token = (string) $request->get_param( 'token' );
		if ( ! Token::validate( $token, $id, $kind ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'code' => 'token' ), 403 );
		}

		if ( ! Visibility::is_public( $id, $kind ) ) {
			return new \WP_REST_Response( array( 'ok' => false, 'code' => 'forbidden' ), 403 );
		}

		$ip_hash  = hash( 'sha256', ( isset( $_SERVER['REMOTE_ADDR'] ) ? sanitize_text_field( wp_unslash( $_SERVER['REMOTE_ADDR'] ) ) : '' ) . wp_salt( 'auth' ) );
		$rate_key = 'lumovipu_rl_' . substr( $ip_hash, 0, 16 );
		$hits     = (int) get_transient( $rate_key );
		if ( $hits > 60 ) {
			return new \WP_REST_Response( array( 'ok' => false, 'code' => 'rate' ), 429 );
		}
		set_transient( $rate_key, $hits + 1, MINUTE_IN_SECONDS );

		$seen_raw = (string) $request->get_param( 'seen' );
		$payload  = '' !== $seen_raw ? DedupStore::decode( $seen_raw ) : DedupStore::read_cookie();

		$result = Counter::hit(
			$id,
			$kind,
			array(
				'rest'    => true,
				'storage' => sanitize_key( (string) $request->get_param( 'storage' ) ),
				'payload' => $payload,
			)
		);

		$body = array(
			'ok'    => ! is_wp_error( $result ),
			'id'    => $id,
			'total' => Visibility::is_public( $id, $kind ) ? lumovipu_get_views( $id, 'total', array( 'kind' => $kind ) ) : 0,
		);
		if ( is_wp_error( $result ) ) {
			$body['code'] = $result->get_error_code();
		}

		$body = apply_filters( 'lumovipu/ajax/response', $body, 'hit' );
		return new \WP_REST_Response( $body, 200 );
	}

	/**
	 * Same-origin check. Origin and Referer, when sent, must match the site host.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function origin_ok(): bool {
		$home = wp_parse_url( home_url(), PHP_URL_HOST );
		if ( ! is_string( $home ) || '' === $home ) {
			return false;
		}

		$candidates = array();
		if ( ! empty( $_SERVER['HTTP_ORIGIN'] ) ) {
			$candidates[] = esc_url_raw( wp_unslash( $_SERVER['HTTP_ORIGIN'] ) );
		}
		if ( ! empty( $_SERVER['HTTP_REFERER'] ) ) {
			$candidates[] = esc_url_raw( wp_unslash( $_SERVER['HTTP_REFERER'] ) );
		}
		if ( empty( $candidates ) ) {
			return true;
		}

		foreach ( $candidates as $url ) {
			$host = wp_parse_url( $url, PHP_URL_HOST );
			if ( ! is_string( $host ) || 0 !== strcasecmp( $home, $host ) ) {
				return false;
			}
		}

		return true;
	}
}
