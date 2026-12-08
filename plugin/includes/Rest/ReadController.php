<?php
/**
 * REST read endpoint.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Public view totals for storefront badges.
 */
class ReadController {

	/**
	 * Register routes.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		register_rest_route(
			'lumo-view-pulse/v1',
			'/views',
			array(
				'methods'             => 'GET',
				'callback'            => array( __CLASS__, 'handle' ),
				'permission_callback' => '__return_true',
				'args'                => array(
					'ids'    => array(
						'type'     => 'string',
						'required' => true,
					),
					'period' => array(
						'type'    => 'string',
						'default' => 'total',
					),
					'kind'   => array(
						'type'    => 'string',
						'default' => 'post',
					),
				),
			)
		);
	}

	/**
	 * Return totals for publicly viewable objects only.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_REST_Request $request Request.
	 * @return \WP_REST_Response
	 */
	public static function handle( \WP_REST_Request $request ) {
		$ids    = array_filter( array_map( 'absint', explode( ',', (string) $request->get_param( 'ids' ) ) ) );
		$period = sanitize_key( (string) $request->get_param( 'period' ) );
		$kind   = sanitize_key( (string) $request->get_param( 'kind' ) );
		if ( ! in_array( $kind, array( 'post', 'term', 'author', 'site', 'other' ), true ) ) {
			$kind = 'post';
		}
		$out = array();
		foreach ( array_slice( $ids, 0, 50 ) as $id ) {
			if ( ! Visibility::is_public( $id, $kind ) ) {
				continue;
			}
			$out[ (string) $id ] = lumovipu_get_views( $id, $period, array( 'kind' => $kind ) );
		}
		return new \WP_REST_Response( array( 'views' => $out ), 200 );
	}
}
