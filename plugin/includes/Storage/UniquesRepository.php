<?php
/**
 * Hashed unique visits.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * lumovipu_uniques store. Raw IPs are never written.
 */
class UniquesRepository {

	/**
	 * Record a unique hash. Returns true if this is a new visit window.
	 *
	 * @since 1.0.0
	 *
	 * @param string $visit_hash  SHA-256 hex.
	 * @param int    $object_kind Kind.
	 * @param int    $object_id   Object ID.
	 * @param string $expires_gmt GMT datetime.
	 * @return bool
	 */
	public static function claim( string $visit_hash, int $object_kind, int $object_id, string $expires_gmt ): bool {
		global $wpdb;
		$table = Schema::uniques_table();

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$result = $wpdb->query(
			$wpdb->prepare(
				'INSERT IGNORE INTO %i (visit_hash, object_kind, object_id, expires_gmt) VALUES (%s, %d, %d, %s)',
				$table,
				$visit_hash,
				$object_kind,
				$object_id,
				$expires_gmt
			)
		);

		return (bool) $result;
	}

	/**
	 * Drop expired hashes.
	 *
	 * @since 1.0.0
	 */
	public static function purge_expired(): void {
		global $wpdb;
		$table = Schema::uniques_table();
		$now   = gmdate( 'Y-m-d H:i:s' );

		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$wpdb->query(
			$wpdb->prepare(
				'DELETE FROM %i WHERE expires_gmt < %s',
				$table,
				$now
			)
		);
	}
}
