<?php
/**
 * Daily dimension aggregates.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * lumovipu_dims writer/reader.
 */
class DimsRepository {

	/**
	 * Increment a dimension for a day.
	 *
	 * @since 1.0.0
	 *
	 * @param string $day     Ymd.
	 * @param string $dim_key Key.
	 * @param string $dim_val Value.
	 * @param int    $amount  Amount.
	 */
	public static function increment( string $day, string $dim_key, string $dim_val, int $amount = 1 ): void {
		global $wpdb;
		$table    = Schema::dims_table();
		$dim_key  = substr( sanitize_key( $dim_key ), 0, 20 );
		$dim_val  = substr( sanitize_text_field( $dim_val ), 0, 64 );
		$amount   = max( 1, $amount );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'INSERT INTO %i (day, dim_key, dim_val, hits) VALUES (%s, %s, %s, %d)
				ON DUPLICATE KEY UPDATE hits = hits + %d',
				$table,
				$day,
				$dim_key,
				$dim_val,
				$amount,
				$amount
			)
		);
	}

	/**
	 * Totals for a key in a day range.
	 *
	 * @since 1.0.0
	 *
	 * @param string $dim_key Key.
	 * @param string $from    Ymd.
	 * @param string $to      Ymd.
	 * @return array<int, array<string, mixed>>
	 */
	public static function totals( string $dim_key, string $from, string $to ): array {
		global $wpdb;
		$table = Schema::dims_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = $wpdb->get_results(
			$wpdb->prepare(
				'SELECT dim_val, SUM(hits) AS hits FROM %i WHERE dim_key = %s AND day BETWEEN %s AND %s GROUP BY dim_val ORDER BY hits DESC',
				$table,
				sanitize_key( $dim_key ),
				$from,
				$to
			),
			ARRAY_A
		);

		return is_array( $rows ) ? $rows : array();
	}
}
