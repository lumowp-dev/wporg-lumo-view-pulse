<?php
/**
 * Count eligibility gate.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

use LumoViewPulse\Core\Settings;
defined( 'ABSPATH' ) || exit;

/**
 * Decide if a request may increment views.
 */
class CountGate {

	/**
	 * Evaluate a hit candidate.
	 *
	 * Hook: lumovipu/count/allow - final allow filter.
	 *
	 * @since 1.0.0
	 *
	 * @param int                  $object_id Object ID.
	 * @param string               $kind      Kind slug.
	 * @param array<string, mixed> $context   Extra context.
	 * @return true|\WP_Error
	 */
	public static function allow( int $object_id, string $kind, array $context = array() ) {
		if ( $object_id < 1 ) {
			return new \WP_Error( 'lumovipu_bad_id', 'Invalid object.' );
		}

		if ( self::is_prefetch() ) {
			return new \WP_Error( 'lumovipu_prefetch', 'Prefetch ignored.' );
		}

		if ( is_preview() || is_feed() || is_trackback() || is_customize_preview() ) {
			return new \WP_Error( 'lumovipu_context', 'Context skipped.' );
		}

		if ( is_admin() && ! wp_doing_ajax() && empty( $context['rest'] ) ) {
			return new \WP_Error( 'lumovipu_admin', 'Admin skipped.' );
		}

		$ua = ClientHints::user_agent();
		if ( Settings::get( 'exclude_bots', true ) && Crawler::is_bot( $ua ) ) {
			return new \WP_Error( 'lumovipu_bot', 'Bot skipped.' );
		}

		if ( Settings::get( 'respect_dnt', false ) && self::has_dnt() ) {
			return new \WP_Error( 'lumovipu_dnt', 'Do Not Track.' );
		}

		if ( is_user_logged_in() && Settings::get( 'exclude_logged_in', false ) ) {
			return new \WP_Error( 'lumovipu_logged_in', 'Logged-in skipped.' );
		}

		if ( ! is_user_logged_in() && Settings::get( 'exclude_guests', false ) ) {
			return new \WP_Error( 'lumovipu_guest', 'Guest skipped.' );
		}

		if ( is_user_logged_in() && self::role_excluded() ) {
			return new \WP_Error( 'lumovipu_role', 'Role skipped.' );
		}

		$ip = IpResolver::current();
		if ( IpResolver::is_excluded( $ip, (string) Settings::get( 'exclude_ips', '' ) ) ) {
			return new \WP_Error( 'lumovipu_ip', 'IP skipped.' );
		}

		if ( 'post' === $kind ) {
			$check = self::allow_post( $object_id, $context );
			if ( is_wp_error( $check ) ) {
				return $check;
			}
		}

		$allowed = apply_filters( 'lumovipu/count/allow', true, $object_id, $kind, $context );
		if ( ! $allowed ) {
			return new \WP_Error( 'lumovipu_filtered', 'Filtered out.' );
		}

		return true;
	}

	/**
	 * Post-specific checks.
	 *
	 * @since 1.0.0
	 *
	 * @param int                  $post_id Post ID.
	 * @param array<string, mixed> $context Context.
	 * @return true|\WP_Error
	 */
	private static function allow_post( int $post_id, array $context ) {
		$post = get_post( $post_id );
		if ( ! $post instanceof \WP_Post ) {
			return new \WP_Error( 'lumovipu_missing', 'Missing post.' );
		}

		$types = (array) Settings::get( 'post_types', array() );
		if ( ! in_array( $post->post_type, $types, true ) ) {
			return new \WP_Error( 'lumovipu_type', 'Type skipped.' );
		}

		if ( ! is_post_publicly_viewable( $post ) ) {
			return new \WP_Error( 'lumovipu_status', 'Status skipped.' );
		}

		if ( '' !== $post->post_password ) {
			$unlocked = isset( $context['password_ok'] ) ? (bool) $context['password_ok'] : ! post_password_required( $post );
			if ( ! $unlocked ) {
				return new \WP_Error( 'lumovipu_password', 'Password locked.' );
			}
		}

		if ( 'product_variation' === $post->post_type ) {
			return new \WP_Error( 'lumovipu_variation', 'Use parent product.' );
		}

		return true;
	}

	/**
	 * Role exclude.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function role_excluded(): bool {
		$user  = wp_get_current_user();
		$roles = (array) Settings::get( 'exclude_roles', array() );
		if ( empty( $roles ) || empty( $user->roles ) ) {
			return false;
		}
		return (bool) array_intersect( $roles, (array) $user->roles );
	}

	/**
	 * Prefetch / prerender.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	public static function is_prefetch(): bool {
		$purpose = isset( $_SERVER['HTTP_SEC_PURPOSE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_PURPOSE'] ) ) ) : '';
		$legacy  = isset( $_SERVER['HTTP_PURPOSE'] ) ? strtolower( sanitize_text_field( wp_unslash( $_SERVER['HTTP_PURPOSE'] ) ) ) : '';
		return ( false !== strpos( $purpose, 'prefetch' ) || false !== strpos( $purpose, 'prerender' ) || false !== strpos( $legacy, 'prefetch' ) );
	}

	/**
	 * DNT / GPC.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function has_dnt(): bool {
		$dnt = isset( $_SERVER['HTTP_DNT'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_DNT'] ) ) : '';
		$gpc = isset( $_SERVER['HTTP_SEC_GPC'] ) ? sanitize_text_field( wp_unslash( $_SERVER['HTTP_SEC_GPC'] ) ) : '';
		return '1' === $dnt || '1' === $gpc;
	}

	/**
	 * Map WP query to other-kind IDs.
	 *
	 * Hook: lumovipu/other/object_id
	 *
	 * @since 1.0.0
	 * @return int
	 */
	public static function other_id(): int {
		$id = 0;
		if ( is_front_page() ) {
			$id = 1;
		} elseif ( is_home() ) {
			$id = 2;
		} elseif ( function_exists( 'is_shop' ) && is_shop() ) {
			$id = 3;
		} elseif ( is_search() ) {
			$id = 4;
		} elseif ( is_404() ) {
			$id = 5;
		} elseif ( is_date() ) {
			$id = 6;
		} elseif ( function_exists( 'is_account_page' ) && is_account_page() ) {
			$id = 7;
		} elseif ( is_archive() ) {
			$id = 8;
		}
		return (int) apply_filters( 'lumovipu/other/object_id', $id );
	}

	/**
	 * Kind constant from slug.
	 *
	 * @since 1.0.0
	 *
	 * @param string $kind Kind.
	 * @return int
	 */
	public static function kind_int( string $kind ): int {
		return \LumoViewPulse\Storage\HitsRepository::kind_from_string( $kind );
	}
}
