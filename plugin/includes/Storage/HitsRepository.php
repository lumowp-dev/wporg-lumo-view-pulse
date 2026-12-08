<?php
/**
 * Hits repository.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Read and write lumovipu_hits.
 */
class HitsRepository {

	public const KIND_POST   = 1;
	public const KIND_TERM   = 2;
	public const KIND_AUTHOR = 3;
	public const KIND_SITE   = 4;
	public const KIND_OTHER  = 5;

	/**
	 * Increment all five grains for one object.
	 *
	 * @since 1.0.0
	 *
	 * @param int $object_id   Object ID.
	 * @param int $object_kind Kind constant.
	 * @param int $amount      Amount.
	 */
	public static function increment( int $object_id, int $object_kind, int $amount = 1 ): void {
		if ( $object_id < 1 || $amount < 1 ) {
			return;
		}

		global $wpdb;
		$table   = Schema::hits_table();
		$buckets = Period::buckets();

		foreach ( $buckets as $grain => $bucket ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$wpdb->query(
				$wpdb->prepare(
					'INSERT INTO %i (object_id, object_kind, grain, bucket, hits) VALUES (%d, %d, %d, %s, %d)
					ON DUPLICATE KEY UPDATE hits = hits + %d',
					$table,
					$object_id,
					$object_kind,
					$grain,
					$bucket,
					$amount,
					$amount
				)
			);
		}
	}

	/**
	 * Get hits for one object.
	 *
	 * @since 1.0.0
	 *
	 * @param int         $object_id   Object ID.
	 * @param int         $object_kind Kind.
	 * @param int         $grain       Grain.
	 * @param string|null $bucket      Bucket or null when using range.
	 * @param array|null  $range       Inclusive day range [from, to].
	 * @return int
	 */
	public static function get( int $object_id, int $object_kind, int $grain, ?string $bucket, ?array $range = null ): int {
		global $wpdb;
		$table = Schema::hits_table();

		if ( is_array( $range ) && 2 === count( $range ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$value = $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COALESCE(SUM(hits),0) FROM %i WHERE object_id = %d AND object_kind = %d AND grain = %d AND bucket BETWEEN %s AND %s',
					$table,
					$object_id,
					$object_kind,
					$grain,
					$range[0],
					$range[1]
				)
			);
			return (int) $value;
		}

		if ( null === $bucket ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$value = $wpdb->get_var(
			$wpdb->prepare(
				'SELECT hits FROM %i WHERE object_id = %d AND object_kind = %d AND grain = %d AND bucket = %s',
				$table,
				$object_id,
				$object_kind,
				$grain,
				$bucket
			)
		);

		return (int) $value;
	}

	/**
	 * Add to the all-time total only (placement weight, not a daily visit).
	 *
	 * @since 1.11.0
	 *
	 * @param int $object_id   Object ID.
	 * @param int $object_kind Kind.
	 * @param int $amount      Amount to add.
	 * @return int New total.
	 */
	public static function add_total( int $object_id, int $object_kind, int $amount ): int {
		if ( $object_id < 1 || $amount < 1 ) {
			return self::get( $object_id, $object_kind, Period::GRAIN_TOTAL, 'total' );
		}

		global $wpdb;
		$table = Schema::hits_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (object_id, object_kind, grain, bucket, hits) VALUES (%d, %d, %d, %s, %d)
				ON DUPLICATE KEY UPDATE hits = hits + %d',
				$table,
				$object_id,
				$object_kind,
				Period::GRAIN_TOTAL,
				'total',
				$amount,
				$amount
			)
		);

		return self::get( $object_id, $object_kind, Period::GRAIN_TOTAL, 'total' );
	}

	/**
	 * Set total only.
	 *
	 * @since 1.0.0
	 *
	 * @param int $object_id   Object ID.
	 * @param int $object_kind Kind.
	 * @param int $total       Total hits.
	 */
	public static function set_total( int $object_id, int $object_kind, int $total ): void {
		global $wpdb;
		$table = Schema::hits_table();
		$total = max( 0, $total );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (object_id, object_kind, grain, bucket, hits) VALUES (%d, %d, %d, %s, %d)
				ON DUPLICATE KEY UPDATE hits = %d',
				$table,
				$object_id,
				$object_kind,
				Period::GRAIN_TOTAL,
				'total',
				$total,
				$total
			)
		);
	}

	/**
	 * Recalculate total from daily rows.
	 *
	 * @since 1.0.0
	 *
	 * @param int $object_id   Object ID.
	 * @param int $object_kind Kind.
	 * @return int
	 */
	public static function recalc_total( int $object_id, int $object_kind ): int {
		global $wpdb;
		$table = Schema::hits_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$sum = (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(hits),0) FROM %i WHERE object_id = %d AND object_kind = %d AND grain = %d',
				$table,
				$object_id,
				$object_kind,
				Period::GRAIN_DAY
			)
		);

		self::set_total( $object_id, $object_kind, $sum );
		return $sum;
	}

	/**
	 * Delete all rows for an object.
	 *
	 * @since 1.0.0
	 *
	 * @param int $object_id   Object ID.
	 * @param int $object_kind Kind.
	 */
	public static function delete_object( int $object_id, int $object_kind ): void {
		global $wpdb;
		$table = Schema::hits_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE object_id = %d AND object_kind = %d',
				$table,
				$object_id,
				$object_kind
			)
		);
	}

	/**
	 * Top objects for a grain/bucket.
	 *
	 * Hook: lumovipu/hits/query_args - filter query pieces.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $args Query args.
	 * @return array<int, array<string, mixed>>
	 */
	public static function top( array $args ): array {
		global $wpdb;
		$table = Schema::hits_table();

		$defaults = array(
			'kind'    => self::KIND_POST,
			'grain'   => Period::GRAIN_TOTAL,
			'bucket'  => 'total',
			'range'   => null,
			'limit'   => 10,
			'offset'  => 0,
			'omit_ids' => array(),
		);
		$args     = wp_parse_args( $args, $defaults );
		$args     = apply_filters( 'lumovipu/hits/query_args', $args, 'top' );

		$limit  = max( 1, min( 100, (int) $args['limit'] ) );
		$offset = max( 0, (int) $args['offset'] );

		if ( is_array( $args['range'] ) && 2 === count( $args['range'] ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT object_id, SUM(hits) AS hits FROM %i
					WHERE object_kind = %d AND grain = %d AND bucket BETWEEN %s AND %s
					GROUP BY object_id ORDER BY hits DESC LIMIT %d OFFSET %d',
					$table,
					(int) $args['kind'],
					(int) $args['grain'],
					$args['range'][0],
					$args['range'][1],
					$limit,
					$offset
				),
				ARRAY_A
			);
		} else {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT object_id, hits FROM %i
					WHERE object_kind = %d AND grain = %d AND bucket = %s
					ORDER BY hits DESC LIMIT %d OFFSET %d',
					$table,
					(int) $args['kind'],
					(int) $args['grain'],
					(string) $args['bucket'],
					$limit,
					$offset
				),
				ARRAY_A
			);
		}

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Sum hits for a grain/bucket (site-wide).
	 *
	 * @since 1.0.0
	 *
	 * @param int         $kind   Kind.
	 * @param int         $grain  Grain.
	 * @param string|null $bucket Bucket.
	 * @param array|null  $range  Day range.
	 * @return int
	 */
	public static function sum( int $kind, int $grain, ?string $bucket, ?array $range = null ): int {
		global $wpdb;
		$table = Schema::hits_table();

		if ( is_array( $range ) && 2 === count( $range ) ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			return (int) $wpdb->get_var(
				$wpdb->prepare(
					'SELECT COALESCE(SUM(hits),0) FROM %i WHERE object_kind = %d AND grain = %d AND bucket BETWEEN %s AND %s',
					$table,
					$kind,
					$grain,
					$range[0],
					$range[1]
				)
			);
		}

		if ( null === $bucket ) {
			return 0;
		}

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		return (int) $wpdb->get_var(
			$wpdb->prepare(
				'SELECT COALESCE(SUM(hits),0) FROM %i WHERE object_kind = %d AND grain = %d AND bucket = %s',
				$table,
				$kind,
				$grain,
				$bucket
			)
		);
	}

	/**
	 * Daily series for one object.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $object_id   Object ID.
	 * @param int    $object_kind Kind.
	 * @param string $from        Ymd.
	 * @param string $to          Ymd.
	 * @return array<int, array<string, mixed>>
	 */
	public static function series( int $object_id, int $object_kind, string $from, string $to ): array {
		global $wpdb;
		$table = Schema::hits_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT bucket, hits FROM %i WHERE object_id = %d AND object_kind = %d AND grain = %d AND bucket BETWEEN %s AND %s ORDER BY bucket ASC',
				$table,
				$object_id,
				$object_kind,
				Period::GRAIN_DAY,
				$from,
				$to
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}

	/**
	 * Delete old daily rows only.
	 *
	 * @since 1.0.0
	 *
	 * @param string $before_ymd Exclusive upper bound.
	 */
	public static function purge_daily_before( string $before_ymd ): void {
		global $wpdb;
		$table = Schema::hits_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE grain = %d AND bucket < %s',
				$table,
				Period::GRAIN_DAY,
				$before_ymd
			)
		);
	}

	/**
	 * Reset all hits.
	 *
	 * @since 1.0.0
	 */
	public static function truncate_all(): void {
		global $wpdb;
		$table = Schema::hits_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
		$wpdb->query( $wpdb->prepare( 'TRUNCATE TABLE %i', $table ) );
	}

	/**
	 * Kind string to int.
	 *
	 * @since 1.0.0
	 *
	 * @param string $kind Kind slug.
	 * @return int
	 */
	public static function kind_from_string( string $kind ): int {
		$map = array(
			'post'   => self::KIND_POST,
			'term'   => self::KIND_TERM,
			'author' => self::KIND_AUTHOR,
			'site'   => self::KIND_SITE,
			'other'  => self::KIND_OTHER,
		);
		return $map[ $kind ] ?? self::KIND_POST;
	}
}
