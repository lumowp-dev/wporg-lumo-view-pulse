<?php
/**
 * WP_Query orderby bridge.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Query;

use LumoViewPulse\Storage\Period;
use LumoViewPulse\Storage\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Join hits for orderby=lumovipu_views (and post_views when aliases are on).
 */
class WpQueryBridge {

	/**
	 * Register filters.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_filter( 'posts_join', array( __CLASS__, 'join' ), 10, 2 );
		add_filter( 'posts_orderby', array( __CLASS__, 'orderby' ), 10, 2 );
		add_filter( 'posts_groupby', array( __CLASS__, 'groupby' ), 10, 2 );
		add_filter( 'posts_fields', array( __CLASS__, 'fields' ), 10, 2 );
		add_filter( 'rest_post_collection_params', array( __CLASS__, 'rest_params' ) );
		add_filter( 'rest_post_query', array( __CLASS__, 'rest_query' ), 10, 2 );
	}

	/**
	 * Whether this query wants view sorting.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Query $query Query.
	 * @return bool
	 */
	private static function wants( $query ): bool {
		if ( ! $query instanceof \WP_Query ) {
			return false;
		}
		$orderby = $query->get( 'orderby' );
		if ( is_string( $orderby ) && in_array( $orderby, array( 'lumovipu_views', 'post_views', 'views' ), true ) ) {
			return true;
		}
		if ( is_array( $orderby ) && ( isset( $orderby['lumovipu_views'] ) || isset( $orderby['post_views'] ) ) ) {
			return true;
		}
		return false;
	}

	/**
	 * JOIN.
	 *
	 * @since 1.0.0
	 *
	 * @param string    $join  Join.
	 * @param \WP_Query $query Query.
	 * @return string
	 */
	public static function join( $join, $query ) {
		if ( ! self::wants( $query ) ) {
			return $join;
		}
		global $wpdb;
		$table  = Schema::hits_table();
		$parsed = self::period( $query );
		$join  .= $wpdb->prepare(
			' LEFT JOIN %i AS lumovipu_hits ON (lumovipu_hits.object_id = %i.ID AND lumovipu_hits.object_kind = 1 AND lumovipu_hits.grain = %d AND lumovipu_hits.bucket = %s) ',
			$table,
			$wpdb->posts,
			(int) $parsed['grain'],
			(string) $parsed['bucket']
		);
		return $join;
	}

	/**
	 * ORDER BY.
	 *
	 * @since 1.0.0
	 *
	 * @param string    $orderby Orderby.
	 * @param \WP_Query $query   Query.
	 * @return string
	 */
	public static function orderby( $orderby, $query ) {
		if ( ! self::wants( $query ) ) {
			return $orderby;
		}
		$dir = $query->get( 'order' );
		$dir = is_string( $dir ) && 'ASC' === strtoupper( $dir ) ? 'ASC' : 'DESC';

		$primary = "lumovipu_hits.hits {$dir}";
		$raw     = $query->get( 'orderby' );
		if ( is_array( $raw ) ) {
			$extra = array();
			foreach ( $raw as $key => $d ) {
				if ( in_array( $key, array( 'lumovipu_views', 'post_views', 'views' ), true ) ) {
					continue;
				}
				if ( 'date' === $key ) {
					$extra[] = "{$GLOBALS['wpdb']->posts}.post_date " . ( 'ASC' === strtoupper( (string) $d ) ? 'ASC' : 'DESC' );
				}
			}
			if ( ! empty( $extra ) ) {
				return $primary . ', ' . implode( ', ', $extra );
			}
		}
		return $primary;
	}

	/**
	 * GROUP BY.
	 *
	 * @since 1.0.0
	 *
	 * @param string    $groupby Group.
	 * @param \WP_Query $query   Query.
	 * @return string
	 */
	public static function groupby( $groupby, $query ) {
		if ( ! self::wants( $query ) ) {
			return $groupby;
		}
		global $wpdb;
		if ( '' === $groupby ) {
			return "{$wpdb->posts}.ID";
		}
		return $groupby;
	}

	/**
	 * Select hits.
	 *
	 * @since 1.0.0
	 *
	 * @param string    $fields Fields.
	 * @param \WP_Query $query  Query.
	 * @return string
	 */
	public static function fields( $fields, $query ) {
		if ( ! self::wants( $query ) ) {
			return $fields;
		}
		return $fields . ', COALESCE(lumovipu_hits.hits,0) AS lumovipu_views';
	}

	/**
	 * REST enum.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $params Params.
	 * @return array<string, mixed>
	 */
	public static function rest_params( array $params ): array {
		if ( isset( $params['orderby']['enum'] ) && is_array( $params['orderby']['enum'] ) ) {
			$params['orderby']['enum'][] = 'lumovipu_views';
			$params['orderby']['enum'][] = 'views';
		}
		return $params;
	}

	/**
	 * REST query map.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $args    Args.
	 * @param \WP_REST_Request     $request Request.
	 * @return array<string, mixed>
	 */
	public static function rest_query( array $args, $request ): array {
		$orderby = $request->get_param( 'orderby' );
		if ( in_array( $orderby, array( 'lumovipu_views', 'views', 'post_views' ), true ) ) {
			$args['orderby'] = 'lumovipu_views';
		}
		return $args;
	}

	/**
	 * Period from query.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Query $query Query.
	 * @return array<string, mixed>
	 */
	private static function period( $query ): array {
		$token  = (string) $query->get( 'lumovipu_period' );
		$parsed = Period::parse( '' === $token ? 'total' : $token );
		if ( null === $parsed || null === $parsed['bucket'] ) {
			return array(
				'grain'  => Period::GRAIN_TOTAL,
				'bucket' => 'total',
			);
		}
		return $parsed;
	}
}
