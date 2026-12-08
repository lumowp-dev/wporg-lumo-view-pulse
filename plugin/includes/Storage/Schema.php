<?php
/**
 * Database schema.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Storage;

defined( 'ABSPATH' ) || exit;

/**
 * Table installer.
 */
class Schema {

	/**
	 * Hits table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function hits_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'lumovipu_hits';
	}

	/**
	 * Dims table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function dims_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'lumovipu_dims';
	}

	/**
	 * Uniques table name.
	 *
	 * @since 1.0.0
	 * @return string
	 */
	public static function uniques_table(): string {
		global $wpdb;
		return $wpdb->prefix . 'lumovipu_uniques';
	}

	/**
	 * Create or update tables with dbDelta.
	 *
	 * @since 1.0.0
	 */
	public static function install(): void {
		global $wpdb;

		require_once ABSPATH . 'wp-admin/includes/upgrade.php';

		$charset = $wpdb->get_charset_collate();
		$hits    = self::hits_table();
		$dims    = self::dims_table();
		$uniques = self::uniques_table();

		$sql_hits = "CREATE TABLE {$hits} (
			object_id bigint(20) unsigned NOT NULL,
			object_kind tinyint(3) unsigned NOT NULL,
			grain tinyint(3) unsigned NOT NULL,
			bucket varchar(8) NOT NULL,
			hits bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (object_kind, grain, bucket, object_id),
			KEY object_sort (object_id, object_kind, grain, hits),
			KEY grain_sort (object_kind, grain, bucket, hits)
		) {$charset};";

		$sql_dims = "CREATE TABLE {$dims} (
			day char(8) NOT NULL,
			dim_key varchar(20) NOT NULL,
			dim_val varchar(64) NOT NULL,
			hits bigint(20) unsigned NOT NULL DEFAULT 0,
			PRIMARY KEY  (day, dim_key, dim_val)
		) {$charset};";

		$sql_uniques = "CREATE TABLE {$uniques} (
			visit_hash char(64) NOT NULL,
			object_kind tinyint(3) unsigned NOT NULL,
			object_id bigint(20) unsigned NOT NULL,
			expires_gmt datetime NOT NULL,
			PRIMARY KEY  (visit_hash, object_kind, object_id),
			KEY expires_gmt (expires_gmt)
		) {$charset};";

		dbDelta( $sql_hits );
		dbDelta( $sql_dims );
		dbDelta( $sql_uniques );
	}
}
