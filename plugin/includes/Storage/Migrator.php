<?php
/**
 * Schema migrator.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Storage;

use LumoViewPulse\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Versioned schema updates.
 */
class Migrator {

	/**
	 * Copy pre-1.14 identifiers onto the unique lumovipu prefix.
	 *
	 * @since 1.14.0
	 */
	public static function migrate_legacy_prefix(): void {
		if ( get_option( 'lumovipu_prefix_migrated' ) ) {
			return;
		}

		self::copy_legacy_options();
		self::rename_legacy_tables();
		self::reschedule_legacy_cron();
		self::migrate_legacy_widget();

		update_option( 'lumovipu_prefix_migrated', '1.14.0', false );
	}

	/**
	 * Copy settings stored under the old option names.
	 *
	 * @since 1.14.0
	 */
	private static function copy_legacy_options(): void {
		// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- One-time copy of pre-1.14 option names, then those options are deleted.
		$map = array(
			'lvp_settings'        => Settings::OPTION,
			'lvp_db_version'      => Settings::DB_VERSION_OPTION,
			'lvp_mail_status'     => Settings::MAIL_STATUS,
			'lvp_mail_last_sent'  => 'lumovipu_mail_last_sent',
			'lvp_last_hit'        => 'lumovipu_last_hit',
			'lvp_mail_lock'       => 'lumovipu_mail_lock',
		);
		foreach ( $map as $old => $new ) {
			if ( false !== get_option( $new, false ) ) {
				continue;
			}
			$stored = get_option( $old, false );
			if ( false === $stored ) {
				continue;
			}
			update_option( $new, $stored, false );
			delete_option( $old );
		}
	}

	/**
	 * Rename hit tables when the old names still exist.
	 *
	 * @since 1.14.0
	 */
	private static function rename_legacy_tables(): void {
		global $wpdb;

		$pairs = array(
			'lvp_hits'    => 'lumovipu_hits',
			'lvp_dims'    => 'lumovipu_dims',
			'lvp_uniques' => 'lumovipu_uniques',
		);
		foreach ( $pairs as $old_suffix => $new_suffix ) {
			$old = $wpdb->prefix . $old_suffix;
			$new = $wpdb->prefix . $new_suffix;
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$old_ok = $old === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $old ) );
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
			$new_ok = $new === $wpdb->get_var( $wpdb->prepare( 'SHOW TABLES LIKE %s', $new ) );
			if ( ! $old_ok ) {
				continue;
			}
			if ( $new_ok ) {
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
				$new_rows = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $new ) );
				if ( $new_rows > 0 ) {
					continue;
				}
				// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
				$wpdb->query( $wpdb->prepare( 'DROP TABLE %i', $new ) );
			}
			// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
			$wpdb->query( $wpdb->prepare( 'RENAME TABLE %i TO %i', $old, $new ) );
		}
	}

	/**
	 * Move scheduled events off the short prefix.
	 *
	 * @since 1.14.0
	 */
	private static function reschedule_legacy_cron(): void {
		$events = array(
			array( 'lvp_flush_hits', 'lumovipu_flush_hits', 'lumovipu_flush' ),
			array( 'lvp_cleanup_daily', 'lumovipu_cleanup_daily', 'daily' ),
			array( 'lvp_digest_tick', 'lumovipu_digest_tick', 'hourly' ),
		);
		foreach ( $events as $event ) {
			$old_hook    = $event[0];
			$new_hook    = $event[1];
			$recurrence  = $event[2];
			$timestamp   = wp_next_scheduled( $old_hook );
			if ( $timestamp ) {
				wp_unschedule_event( $timestamp, $old_hook );
				wp_clear_scheduled_hook( $old_hook );
			}
			if ( ! wp_next_scheduled( $new_hook ) ) {
				wp_schedule_event( $timestamp ? (int) $timestamp : time() + 60, $recurrence, $new_hook );
			}
		}
	}

	/**
	 * Keep classic widget instances after the widget id changes.
	 *
	 * @since 1.14.0
	 */
	private static function migrate_legacy_widget(): void {
		$old = get_option( 'widget_lvp_top_widget', false );
		if ( false !== $old && false === get_option( 'widget_lumovipu_top_widget', false ) ) {
			update_option( 'widget_lumovipu_top_widget', $old );
			delete_option( 'widget_lvp_top_widget' );
		}

		$sidebars = get_option( 'sidebars_widgets' );
		if ( ! is_array( $sidebars ) ) {
			return;
		}
		$changed = false;
		foreach ( $sidebars as $key => $widgets ) {
			if ( ! is_array( $widgets ) ) {
				continue;
			}
			foreach ( $widgets as $i => $widget_id ) {
				if ( is_string( $widget_id ) && 0 === strpos( $widget_id, 'lvp_top_widget-' ) ) {
					$sidebars[ $key ][ $i ] = 'lumovipu_top_widget-' . substr( $widget_id, strlen( 'lvp_top_widget-' ) );
					$changed                = true;
				}
			}
		}
		if ( $changed ) {
			update_option( 'sidebars_widgets', $sidebars );
		}
		// phpcs:enable WordPress.NamingConventions.PrefixAllGlobals
	}

	/**
	 * Run pending migrations.
	 *
	 * @since 1.0.0
	 */
	public static function maybe_upgrade(): void {
		self::migrate_legacy_prefix();

		$installed = (string) get_option( Settings::DB_VERSION_OPTION, '' );
		if ( version_compare( $installed, LUMOVIPU_DB_VERSION, '>=' ) ) {
			return;
		}

		Schema::install();
		update_option( Settings::DB_VERSION_OPTION, LUMOVIPU_DB_VERSION, false );
	}
}
