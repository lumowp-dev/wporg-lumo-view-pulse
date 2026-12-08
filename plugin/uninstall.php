<?php
/**
 * Uninstall.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

defined( 'WP_UNINSTALL_PLUGIN' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals -- Uninstall file locals use the locked lumovipu_ prefix.

$lumovipu_settings = get_option( 'lumovipu_settings', array() );
if ( empty( $lumovipu_settings['delete_on_uninstall'] ) ) {
	return;
}

global $wpdb;

$lumovipu_tables = array(
	$wpdb->prefix . 'lumovipu_hits',
	$wpdb->prefix . 'lumovipu_dims',
	$wpdb->prefix . 'lumovipu_uniques',
);

foreach ( $lumovipu_tables as $lumovipu_table ) {
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching, WordPress.DB.DirectDatabaseQuery.SchemaChange
	$wpdb->query( $wpdb->prepare( 'DROP TABLE IF EXISTS %i', $lumovipu_table ) );
}

delete_option( 'lumovipu_settings' );
delete_option( 'lumovipu_db_version' );
delete_option( 'lumovipu_mail_status' );
delete_option( 'lumovipu_mail_last_sent' );
delete_option( 'lumovipu_last_hit' );
delete_option( 'lumovipu_mail_lock' );
delete_option( 'lumovipu_prefix_migrated' );

wp_clear_scheduled_hook( 'lumovipu_flush_hits' );
wp_clear_scheduled_hook( 'lumovipu_cleanup_daily' );
wp_clear_scheduled_hook( 'lumovipu_digest_tick' );
