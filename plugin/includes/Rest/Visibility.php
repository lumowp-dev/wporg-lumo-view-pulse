<?php
/**
 * Public visibility for REST totals and hits.
 *
 * @package LumoViewPulse
 * @since 1.12.0
 */

namespace LumoViewPulse\Rest;

defined( 'ABSPATH' ) || exit;

/**
 * Whether an object may be counted or have its total returned to visitors.
 */
class Visibility {

	/**
	 * Publicly readable object.
	 *
	 * @since 1.12.0
	 *
	 * @param int    $object_id Object ID.
	 * @param string $kind      Kind slug.
	 * @return bool
	 */
	public static function is_public( int $object_id, string $kind ): bool {
		if ( $object_id < 1 ) {
			return false;
		}

		switch ( $kind ) {
			case 'post':
				$post = get_post( $object_id );
				if ( ! $post instanceof \WP_Post ) {
					return false;
				}
				if ( ! is_post_publicly_viewable( $post ) ) {
					return false;
				}
				return ! post_password_required( $post );

			case 'term':
				$term = get_term( $object_id );
				if ( ! $term instanceof \WP_Term ) {
					return false;
				}
				$tax = get_taxonomy( $term->taxonomy );
				return $tax instanceof \WP_Taxonomy && $tax->public && $tax->publicly_queryable;

			case 'author':
				$user = get_userdata( $object_id );
				return $user instanceof \WP_User;

			case 'site':
			case 'other':
				return $object_id <= 20;

			default:
				return false;
		}
	}
}
