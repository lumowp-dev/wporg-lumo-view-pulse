<?php
/**
 * Settings store.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Core;

defined( 'ABSPATH' ) || exit;

/**
 * Option wrapper for lumovipu_settings.
 */
class Settings {

	public const OPTION            = 'lumovipu_settings';
	public const DB_VERSION_OPTION = 'lumovipu_db_version';
	public const MAIL_STATUS       = 'lumovipu_mail_status';

	/**
	 * Default settings.
	 *
	 * Hook: lumovipu_default_settings - filter the default option array.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function defaults(): array {
		$defaults = array(
			'post_types'           => array( 'post', 'page', 'product' ),
			'count_terms'          => false,
			'count_authors'        => false,
			'count_home'           => false,
			'count_archive'        => false,
			'count_date'           => false,
			'count_search'         => false,
			'count_404'            => false,
			'count_auth'           => false,
			'count_products'       => true,
			'mode'                 => 'beacon',
			'storage'              => 'cookie',
			'interval_hours'       => 24,
			'timezone'             => 'local',
			'engagement_seconds'   => 0,
			'engagement_scroll'    => 0,
			'strict_unique'        => false,
			'exclude_logged_in'    => false,
			'exclude_guests'       => false,
			'exclude_roles'        => array( 'administrator' ),
			'exclude_ips'          => '',
			'exclude_bots'         => true,
			'exclude_ai_bots'      => true,
			'ip_strategy'          => 'remote_addr',
			'trusted_proxy_cidrs'  => '',
			'object_cache'         => false,
			'flush_minutes'        => 5,
			'retention_days'       => 365,
			'respect_dnt'          => false,
			'label'                => 'Views',
			'period'               => 'total',
			'position'             => 'after',
			'display_types'        => array( 'post', 'page', 'product' ),
			'hide_for'             => array(),
			'show_icon'            => true,
			'show_label'           => true,
			'use_format'           => true,
			'dynamic'              => true,
			'admin_column'         => true,
			'traffic_signal'       => true,
			'restrict_edit'        => false,
			'toolbar'              => true,
			'wp_dashboard'         => true,
			'compat_css_class'     => false,
			'compat_aliases'       => true,
			'delete_on_uninstall'  => false,
			'mail_enabled'         => false,
			'mail_frequency'       => 'weekly',
			'mail_recipients'      => '',
			'mail_threshold'       => 10,
			'mail_top_n'           => 10,
			'mail_send_empty'      => false,
			'mail_include_trend'   => true,
			'mail_include_signals' => true,
			'integrations'         => array(),
			'signal_min_views'     => 10,
			'signal_change_pct'    => 25,
			'include_zero_admin'   => true,
		);

		return apply_filters( 'lumovipu_default_settings', $defaults );
	}

	/**
	 * All settings merged with defaults.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function all(): array {
		$stored = get_option( self::OPTION, array() );
		if ( ! is_array( $stored ) ) {
			$stored = array();
		}
		return array_merge( self::defaults(), $stored );
	}

	/**
	 * Get one setting.
	 *
	 * @since 1.0.0
	 *
	 * @param string $key     Key.
	 * @param mixed  $default Fallback.
	 * @return mixed
	 */
	public static function get( string $key, $default = null ) {
		$all = self::all();
		if ( array_key_exists( $key, $all ) ) {
			return $all[ $key ];
		}
		return $default;
	}

	/**
	 * Merge and save settings.
	 *
	 * Hook: lumovipu_settings_saved - after options are written.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $partial Partial settings.
	 * @return array<string, mixed>
	 */
	public static function update( array $partial ): array {
		$merged = array_merge( self::all(), $partial );
		update_option( self::OPTION, $merged, false );
		do_action( 'lumovipu_settings_saved', $merged );
		return $merged;
	}

	/**
	 * Capability for admin actions.
	 *
	 * Hook: lumovipu/capability - required capability.
	 *
	 * @since 1.0.0
	 *
	 * @param string $context Context slug.
	 * @return string
	 */
	public static function capability( string $context = 'manage' ): string {
		return (string) apply_filters( 'lumovipu/capability', 'manage_options', $context );
	}

	/**
	 * Current user can manage.
	 *
	 * @since 1.0.0
	 *
	 * @param string $context Context slug.
	 * @return bool
	 */
	public static function current_user_can( string $context = 'manage' ): bool {
		return current_user_can( self::capability( $context ) );
	}
}
