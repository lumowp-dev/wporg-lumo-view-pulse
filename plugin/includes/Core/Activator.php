<?php
/**
 * Activation.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Core;

use LumoViewPulse\Storage\Migrator;

defined( 'ABSPATH' ) || exit;

/**
 * Plugin activator.
 */
class Activator {

	/**
	 * Activate on the current site and hook new sites.
	 *
	 * @since 1.0.0
	 *
	 * @param bool $network_wide Network activation.
	 */
	public static function activate( bool $network_wide = false ): void {
		if ( $network_wide && is_multisite() ) {
			$sites = get_sites( array( 'fields' => 'ids', 'number' => 0 ) );
			foreach ( $sites as $site_id ) {
				switch_to_blog( (int) $site_id );
				self::activate_site();
				restore_current_blog();
			}
			return;
		}

		self::activate_site();
	}

	/**
	 * Install tables and defaults for one site.
	 *
	 * @since 1.0.0
	 */
	public static function activate_site(): void {
		add_filter( 'cron_schedules', array( PluginManager::class, 'schedules' ) );
		Migrator::maybe_upgrade();

		if ( false === get_option( Settings::OPTION, false ) ) {
			add_option( Settings::OPTION, Settings::defaults(), '', false );
		}

		self::ensure_cron();
	}

	/**
	 * Schedule plugin crons when missing.
	 *
	 * @since 1.14.0
	 */
	public static function ensure_cron(): void {
		if ( ! wp_next_scheduled( 'lumovipu_flush_hits' ) ) {
			wp_schedule_event( time() + 60, 'lumovipu_flush', 'lumovipu_flush_hits' );
		}
		if ( ! wp_next_scheduled( 'lumovipu_cleanup_daily' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'daily', 'lumovipu_cleanup_daily' );
		}
		if ( ! wp_next_scheduled( 'lumovipu_digest_tick' ) ) {
			wp_schedule_event( time() + HOUR_IN_SECONDS, 'hourly', 'lumovipu_digest_tick' );
		}
	}

	/**
	 * New multisite blog.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Site $site Site.
	 */
	public static function on_new_site( $site ): void {
		if ( ! $site instanceof \WP_Site ) {
			return;
		}
		switch_to_blog( (int) $site->blog_id );
		self::activate_site();
		restore_current_blog();
	}
}
