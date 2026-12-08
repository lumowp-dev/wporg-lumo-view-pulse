<?php
/**
 * Deactivation.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Clears cron only. Data stays unless uninstall delete is on.
 */
class Deactivator {

	/**
	 * Deactivate.
	 *
	 * @since 1.0.0
	 */
	public static function deactivate(): void {
		wp_clear_scheduled_hook( 'lumovipu_flush_hits' );
		wp_clear_scheduled_hook( 'lumovipu_cleanup_daily' );
		wp_clear_scheduled_hook( 'lumovipu_digest_tick' );
	}
}
