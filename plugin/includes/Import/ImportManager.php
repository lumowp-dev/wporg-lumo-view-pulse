<?php
/**
 * Import manager.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Import;

use LumoViewPulse\Storage\HitsRepository;

defined( 'ABSPATH' ) || exit;

/**
 * Analyse and import third-party totals.
 */
class ImportManager {

	/**
	 * Analyse a provider.
	 *
	 * Hook: lumovipu/import/providers
	 *
	 * @since 1.0.0
	 *
	 * @param string $provider Provider slug.
	 * @return array<string, mixed>
	 */
	public static function analyse( string $provider ): array {
		$rows = self::collect( $provider );
		return array(
			'provider' => $provider,
			'found'    => count( $rows ),
			'message'  => sprintf(
				/* translators: %d: row count */
				__( 'Found %d totals ready to import.', 'lumo-view-pulse' ),
				count( $rows )
			),
		);
	}

	/**
	 * Run import.
	 *
	 * @since 1.0.0
	 *
	 * @param string $provider Provider.
	 * @param string $strategy Strategy.
	 * @return array<string, mixed>
	 */
	public static function run( string $provider, string $strategy ): array {
		$rows   = self::collect( $provider );
		$done   = 0;
		foreach ( $rows as $id => $total ) {
			$id    = (int) $id;
			$total = (int) $total;
			$current = lumovipu_get_views( $id, 'total' );
			$write   = $total;
			if ( 'skip' === $strategy && $current > 0 ) {
				continue;
			}
			if ( 'fill-empty' === $strategy && $current > 0 ) {
				continue;
			}
			if ( 'keep-higher' === $strategy ) {
				$write = max( $current, $total );
			}
			if ( 'merge' === $strategy ) {
				$write = $current + $total;
			}
			HitsRepository::set_total( $id, HitsRepository::KIND_POST, $write );
			++$done;
		}
		return array(
			'imported' => $done,
			'message'  => sprintf(
				/* translators: %d: imported count */
				__( 'Imported %d totals.', 'lumo-view-pulse' ),
				$done
			),
		);
	}

	/**
	 * Collect id => total.
	 *
	 * @since 1.0.0
	 *
	 * @param string $provider Provider.
	 * @return array<int, int>
	 */
	private static function collect( string $provider ): array {
		global $wpdb;
		$map = apply_filters( 'lumovipu/import/providers', array() );
		if ( isset( $map[ $provider ] ) && is_callable( $map[ $provider ] ) ) {
			$data = call_user_func( $map[ $provider ] );
			return is_array( $data ) ? $data : array();
		}

		if ( 'pvc' === $provider ) {
			$table = $wpdb->prefix . 'post_views';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
				return array();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT id, count FROM %i WHERE type = 4 AND period = %s',
					$table,
					'total'
				),
				ARRAY_A
			);
			$out  = array();
			foreach ( (array) $rows as $row ) {
				$out[ (int) $row['id'] ] = (int) $row['count'];
			}
			return $out;
		}

		if ( 'cdn' === $provider ) {
			$table = $wpdb->prefix . 'lumo_post_views';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
				return array();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare( 'SELECT post_id, views FROM %i', $table ),
				ARRAY_A
			);
			$out  = array();
			foreach ( (array) $rows as $row ) {
				$out[ (int) $row['post_id'] ] = (int) $row['views'];
			}
			return $out;
		}

		if ( 'wppostviews' === $provider ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT post_id, meta_value FROM %i WHERE meta_key = %s',
					$wpdb->postmeta,
					'views'
				),
				ARRAY_A
			);
			$out  = array();
			foreach ( (array) $rows as $row ) {
				$out[ (int) $row['post_id'] ] = (int) $row['meta_value'];
			}
			return $out;
		}

		if ( 'statify' === $provider ) {
			$table = $wpdb->prefix . 'statify';
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			if ( $table !== $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $table ) ) ) {
				return array();
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT target, COUNT(*) AS views FROM %i GROUP BY target',
					$table
				),
				ARRAY_A
			);
			$out  = array();
			foreach ( (array) $rows as $row ) {
				$id = url_to_postid( home_url( (string) $row['target'] ) );
				if ( $id > 0 ) {
					$out[ $id ] = (int) $row['views'];
				}
			}
			return $out;
		}

		if ( 'pvc_meta' === $provider ) {
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$rows = $wpdb->get_results(
				$wpdb->prepare(
					'SELECT post_id, meta_value FROM %i WHERE meta_key IN (%s, %s)',
					$wpdb->postmeta,
					'post_views_count',
					'views'
				),
				ARRAY_A
			);
			$out  = array();
			foreach ( (array) $rows as $row ) {
				$out[ (int) $row['post_id'] ] = (int) $row['meta_value'];
			}
			return $out;
		}

		return array();
	}
}
