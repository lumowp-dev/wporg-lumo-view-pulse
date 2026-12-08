<?php
/**
 * Optional Post Views Counter aliases.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedFunctionFound -- Optional Post Views Counter compatibility aliases.

if ( class_exists( 'Post_Views_Counter' ) || function_exists( 'pvc_get_post_views' ) ) {
	return;
}

if ( ! function_exists( 'pvc_get_post_views' ) ) {
	/**
	 * Alias for lumovipu_get_views.
	 *
	 * @param int|array $post_id Post ID.
	 * @return int
	 */
	function pvc_get_post_views( $post_id = 0 ) {
		$id = is_array( $post_id ) ? (int) reset( $post_id ) : (int) $post_id;
		if ( $id < 1 ) {
			$id = (int) get_the_ID();
		}
		return lumovipu_get_views( $id, 'total' );
	}
}

if ( ! function_exists( 'pvc_post_views' ) ) {
	/**
	 * Echo alias.
	 *
	 * @param int $post_id Post ID.
	 */
	function pvc_post_views( $post_id = 0 ) {
		lumovipu_render_views( (int) $post_id, true, 'total' );
	}
}

if ( ! function_exists( 'pvc_most_viewed_posts' ) ) {
	/**
	 * Render top alias.
	 *
	 * @param array<string, mixed> $args Args.
	 */
	function pvc_most_viewed_posts( $args = array() ) {
		lumovipu_render_top( (array) $args, true );
	}
}

if ( ! function_exists( 'pvc_get_most_viewed_posts' ) ) {
	/**
	 * Get top alias.
	 *
	 * @param array<string, mixed> $args Args.
	 * @return array<int, array<string, mixed>>
	 */
	function pvc_get_most_viewed_posts( $args = array() ) {
		return lumovipu_get_top( (array) $args );
	}
}

if ( ! function_exists( 'pvc_update_post_views' ) ) {
	/**
	 * Set total alias.
	 *
	 * @param int $post_id Post ID.
	 * @param int $count   Count.
	 */
	function pvc_update_post_views( $post_id, $count ) {
		lumovipu_set_total( (int) $post_id, (int) $count );
	}
}

if ( ! function_exists( 'pvc_view_post' ) ) {
	/**
	 * Queue / hit alias.
	 *
	 * @param int $post_id Post ID.
	 */
	function pvc_view_post( $post_id ) {
		lumovipu_hit( (int) $post_id, 'post', true );
	}
}

add_shortcode(
	'post-views',
	static function ( $atts ) {
		return lumovipu_render_views( isset( $atts['id'] ) ? (int) $atts['id'] : (int) get_the_ID(), false, isset( $atts['period'] ) ? (string) $atts['period'] : '' );
	}
);
