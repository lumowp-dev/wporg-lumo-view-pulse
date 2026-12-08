<?php
/**
 * Count engine.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Count;

use LumoViewPulse\Core\Clock;
use LumoViewPulse\Core\Settings;
use LumoViewPulse\Storage\DimsRepository;
use LumoViewPulse\Storage\HitsRepository;
use LumoViewPulse\Storage\UniquesRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Record a view after gates pass.
 */
class Counter {

	/**
	 * Record a hit.
	 *
	 * Hook: lumovipu/count/before, lumovipu/count/after
	 *
	 * @since 1.0.0
	 *
	 * @param int                  $object_id Object ID.
	 * @param string               $kind      Kind slug.
	 * @param array<string, mixed> $context   Context.
	 * @return true|\WP_Error
	 */
	public static function hit( int $object_id, string $kind = 'post', array $context = array() ) {
		if ( 'post' === $kind ) {
			$post = get_post( $object_id );
			if ( $post instanceof \WP_Post && 'product_variation' === $post->post_type && $post->post_parent ) {
				$object_id = (int) $post->post_parent;
			}
		}
		$allow = CountGate::allow( $object_id, $kind, $context );
		if ( is_wp_error( $allow ) ) {
			return $allow;
		}

		$kind_int = HitsRepository::kind_from_string( $kind );
		$storage  = isset( $context['storage'] ) ? sanitize_key( (string) $context['storage'] ) : (string) Settings::get( 'storage', 'cookie' );
		if ( ! in_array( $storage, array( 'cookie', 'cookieless' ), true ) ) {
			return new \WP_Error( 'lumovipu_storage', 'Invalid storage.' );
		}

		$payload = isset( $context['payload'] ) && is_array( $context['payload'] ) ? $context['payload'] : DedupStore::read_cookie();
		if ( DedupStore::already_seen( $payload, $kind, $object_id ) ) {
			return new \WP_Error( 'lumovipu_dedup', 'Already counted.' );
		}

		if ( Settings::get( 'strict_unique', false ) ) {
			$hash = self::visit_hash( $object_id, $kind_int );
			$exp  = gmdate( 'Y-m-d H:i:s', time() + ( (int) Settings::get( 'interval_hours', 24 ) * HOUR_IN_SECONDS ) );
			if ( ! UniquesRepository::claim( $hash, $kind_int, $object_id, $exp ) ) {
				return new \WP_Error( 'lumovipu_unique', 'Unique window open.' );
			}
		}

		do_action( 'lumovipu/count/before', $object_id, $kind, $context );

		WriteBuffer::queue( $object_id, $kind_int, 1 );

		$day  = Clock::now()->format( 'Ymd' );
		$dims = ClientHints::collect();
		foreach ( $dims as $key => $val ) {
			DimsRepository::increment( $day, $key, $val, 1 );
		}

		$payload = DedupStore::mark( $payload, $kind, $object_id );
		if ( 'cookie' === $storage ) {
			DedupStore::write_cookie( $payload );
		}

		update_option( 'lumovipu_last_hit', time(), false );

		do_action( 'lumovipu/count/after', $object_id, $kind, $context );

		return true;
	}

	/**
	 * PHP mode singular count.
	 *
	 * @since 1.0.0
	 */
	public static function maybe_php_count(): void {
		if ( 'php' !== Settings::get( 'mode', 'beacon' ) ) {
			return;
		}
		if ( ! is_singular() ) {
			self::maybe_php_other();
			return;
		}
		$post = get_queried_object();
		if ( ! $post instanceof \WP_Post ) {
			return;
		}
		$id = $post->ID;
		if ( 'product_variation' === $post->post_type && $post->post_parent ) {
			$id = (int) $post->post_parent;
		}
		self::hit( $id, 'post', array( 'php' => true ) );
	}

	/**
	 * PHP mode for other pages.
	 *
	 * @since 1.0.0
	 */
	private static function maybe_php_other(): void {
		$map = array(
			'count_home'    => is_front_page(),
			'count_archive' => is_archive() && ! is_date() && ! ( function_exists( 'is_shop' ) && is_shop() ),
			'count_date'    => is_date(),
			'count_search'  => is_search(),
			'count_404'     => is_404(),
		);
		$ok  = false;
		foreach ( $map as $key => $flag ) {
			if ( $flag && Settings::get( $key, false ) ) {
				$ok = true;
				break;
			}
		}
		if ( Settings::get( 'count_authors', false ) && is_author() ) {
			$author = get_queried_object();
			if ( $author && isset( $author->ID ) ) {
				self::hit( (int) $author->ID, 'author', array( 'php' => true ) );
			}
			return;
		}
		if ( Settings::get( 'count_terms', false ) && ( is_category() || is_tag() || is_tax() ) ) {
			$term = get_queried_object();
			if ( $term && isset( $term->term_id ) ) {
				self::hit( (int) $term->term_id, 'term', array( 'php' => true ) );
			}
			return;
		}
		if ( ! $ok ) {
			return;
		}
		$other = CountGate::other_id();
		if ( $other > 0 ) {
			self::hit( $other, 'other', array( 'php' => true ) );
		}
	}

	/**
	 * Privacy-preserving visit hash.
	 *
	 * @since 1.0.0
	 *
	 * @param int $object_id Object ID.
	 * @param int $kind      Kind.
	 * @return string
	 */
	private static function visit_hash( int $object_id, int $kind ): string {
		$ip  = IpResolver::current();
		$ua  = ClientHints::user_agent();
		$day = Clock::now()->format( 'Ymd' );
		$raw = $ip . '|' . substr( md5( $ua ), 0, 8 ) . '|' . $kind . '|' . $object_id . '|' . $day;
		return hash_hmac( 'sha256', $raw, wp_salt( 'auth' ) );
	}

	/**
	 * Cron: flush buffer.
	 *
	 * @since 1.0.0
	 */
	public static function cron_flush(): void {
		WriteBuffer::flush();
	}

	/**
	 * Cron: purge daily grains and expired uniques.
	 *
	 * @since 1.0.0
	 */
	public static function cron_cleanup(): void {
		WriteBuffer::flush();
		$days = max( 30, (int) Settings::get( 'retention_days', 365 ) );
		$cut  = Clock::now()->modify( '-' . $days . ' days' )->format( 'Ymd' );
		HitsRepository::purge_daily_before( $cut );
		UniquesRepository::purge_expired();
	}

	/**
	 * Delete rows when a post is removed.
	 *
	 * @since 1.0.0
	 *
	 * @param int $post_id Post ID.
	 */
	public static function on_delete_post( int $post_id ): void {
		HitsRepository::delete_object( $post_id, HitsRepository::KIND_POST );
	}
}
