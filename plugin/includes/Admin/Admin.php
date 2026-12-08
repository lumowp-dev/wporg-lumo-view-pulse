<?php
/**
 * Admin screen.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Admin;

use LumoViewPulse\Core\Settings;
use LumoViewPulse\Count\WriteBuffer;
use LumoViewPulse\Import\ImportManager;
use LumoViewPulse\Mail\DigestMailer;
use LumoViewPulse\Query\ViewsQuery;
use LumoViewPulse\Storage\HitsRepository;
use LumoViewPulse\Storage\Period;
use LumoViewPulse\Storage\Schema;

defined( 'ABSPATH' ) || exit;

/**
 * Settings page and AJAX.
 */
class Admin {

	/**
	 * Register admin hooks. Call only from is_admin().
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_action( 'admin_menu', array( __CLASS__, 'menu' ) );
		add_action( 'admin_enqueue_scripts', array( Assets::class, 'enqueue' ) );
		add_action( 'in_admin_header', array( __CLASS__, 'suppress_notices' ), 1000 );
		add_filter( 'plugin_action_links_' . LUMOVIPU_BASENAME, array( __CLASS__, 'action_links' ) );
		add_action( 'wp_ajax_lumovipu_save_settings', array( __CLASS__, 'ajax_save' ) );
		add_action( 'wp_ajax_lumovipu_pulse_stats', array( __CLASS__, 'ajax_pulse' ) );
		add_action( 'wp_ajax_lumovipu_export', array( __CLASS__, 'ajax_export' ) );
		add_action( 'wp_ajax_lumovipu_tools', array( __CLASS__, 'ajax_tools' ) );
		add_action( 'wp_ajax_lumovipu_test_email', array( __CLASS__, 'ajax_test_email' ) );
		add_action( 'wp_ajax_lumovipu_set_views', array( __CLASS__, 'ajax_set_views' ) );
		Boost::register();
	}

	/**
	 * Submenu.
	 *
	 * @since 1.0.0
	 */
	public static function menu(): void {
		WpMenu::add_submenu(
			array(
				'page_title' => __( 'View Pulse', 'lumo-view-pulse' ),
				'menu_title' => __( 'View Pulse', 'lumo-view-pulse' ),
				'capability' => Settings::capability(),
				'menu_slug'  => 'lumo-view-pulse',
				'callback'   => array( __CLASS__, 'render' ),
			)
		);
	}

	/**
	 * Render page.
	 *
	 * @since 1.0.0
	 */
	public static function render(): void {
		if ( ! Settings::current_user_can() ) {
			wp_die( esc_html__( 'You do not have permission to access this page.', 'lumo-view-pulse' ) );
		}
		include LUMOVIPU_PATH . 'includes/Admin/Views/Settings.php';
	}

	/**
	 * Suppress core notices on this page.
	 *
	 * @since 1.0.0
	 */
	public static function suppress_notices(): void {
		// phpcs:ignore WordPress.Security.NonceVerification.Recommended
		if ( ! isset( $_GET['page'] ) || 'lumo-view-pulse' !== sanitize_text_field( wp_unslash( $_GET['page'] ) ) ) {
			return;
		}
		remove_all_actions( 'admin_notices' );
		remove_all_actions( 'all_admin_notices' );
	}

	/**
	 * Plugins.php link.
	 *
	 * @since 1.0.0
	 *
	 * @param array<int, string> $links Links.
	 * @return array<int, string>
	 */
	public static function action_links( array $links ): array {
		array_unshift(
			$links,
			sprintf(
				'<a href="%s">%s</a>',
				esc_url( admin_url( 'admin.php?page=lumo-view-pulse' ) ),
				esc_html__( 'Settings', 'lumo-view-pulse' )
			)
		);
		return $links;
	}

	/**
	 * Save settings.
	 *
	 * @since 1.0.0
	 */
	public static function ajax_save(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		self::require_cap();
		// phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
		$raw = isset( $_POST['settings'] ) ? wp_unslash( $_POST['settings'] ) : array();
		if ( ! is_array( $raw ) ) {
			$raw = array();
		}
		$clean = self::sanitize( $raw );
		Settings::update( $clean );
		wp_send_json_success( array( 'message' => __( 'Settings saved.', 'lumo-view-pulse' ) ) );
	}

	/**
	 * Pulse KPIs.
	 *
	 * @since 1.0.0
	 */
	public static function ajax_pulse(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		self::require_cap();
		ViewsQuery::flush_for_read();
		$kind = HitsRepository::KIND_POST;
		$top  = ViewsQuery::top( array( 'number' => 8, 'period' => 'total', 'post_type' => array( 'any' ) ) );
		$max_top_hits = 1;
		foreach ( $top as &$row ) {
			$id                  = (int) $row['object_id'];
			$row['title']        = get_the_title( $id );
			$row['edit']         = get_edit_post_link( $id, 'raw' );
			$row['view']         = get_permalink( $id );
			$row['hits']         = (int) $row['hits'];
			$post_type           = get_post_type( $id ) ?: 'post';
			$type_obj            = get_post_type_object( $post_type );
			$row['post_type']    = $post_type;
			$row['type_label']   = $type_obj ? $type_obj->labels->singular_name : ucfirst( $post_type );
			if ( $row['hits'] > $max_top_hits ) {
				$max_top_hits = $row['hits'];
			}
		}
		unset( $row );

		$device_rows = \LumoViewPulse\Storage\DimsRepository::totals( 'device', \LumoViewPulse\Core\Clock::now()->modify( '-29 days' )->format( 'Ymd' ), \LumoViewPulse\Core\Clock::now()->format( 'Ymd' ) );
		$ref_rows    = \LumoViewPulse\Storage\DimsRepository::totals( 'ref', \LumoViewPulse\Core\Clock::now()->modify( '-29 days' )->format( 'Ymd' ), \LumoViewPulse\Core\Clock::now()->format( 'Ymd' ) );

		$device_total = max( 1, array_sum( array_column( $device_rows, 'hits' ) ) );
		$ref_total    = max( 1, array_sum( array_column( $ref_rows, 'hits' ) ) );

		foreach ( $device_rows as &$dev ) {
			$dev['hits'] = (int) $dev['hits'];
			$dev['pct']  = round( ( $dev['hits'] / $device_total ) * 100, 1 );
		}
		unset( $dev );

		foreach ( $ref_rows as &$ref ) {
			$ref['hits'] = (int) $ref['hits'];
			$ref['pct']  = round( ( $ref['hits'] / $ref_total ) * 100, 1 );
		}
		unset( $ref );

		wp_send_json_success(
			array(
				'today'    => HitsRepository::sum( $kind, Period::GRAIN_DAY, \LumoViewPulse\Core\Clock::now()->format( 'Ymd' ) ),
				'week'     => HitsRepository::sum( $kind, Period::GRAIN_WEEK, \LumoViewPulse\Core\Clock::now()->format( 'oW' ) ),
				'month'    => HitsRepository::sum( $kind, Period::GRAIN_MONTH, \LumoViewPulse\Core\Clock::now()->format( 'Ym' ) ),
				'total'    => HitsRepository::sum( $kind, Period::GRAIN_TOTAL, 'total' ),
				'top'      => $top,
				'max_hits' => $max_top_hits,
				'dims'     => array(
					'device' => $device_rows,
					'ref'    => $ref_rows,
				),
			)
		);
	}

	/**
	 * Export CSV/XML.
	 *
	 * @since 1.0.0
	 */
	public static function ajax_export(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		self::require_cap();
		$format = isset( $_POST['format'] ) ? sanitize_key( wp_unslash( $_POST['format'] ) ) : 'csv';
		$period = isset( $_POST['period'] ) ? sanitize_key( wp_unslash( $_POST['period'] ) ) : 'total';
		$rows   = ViewsQuery::top( array( 'number' => 200, 'period' => $period, 'post_type' => array( 'any' ) ) );
		\LumoViewPulse\Reports\Exporter::send( $rows, $format );
	}

	/**
	 * Tools actions.
	 *
	 * @since 1.0.0
	 */
	public static function ajax_tools(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		self::require_cap();
		$op = isset( $_POST['op'] ) ? sanitize_key( wp_unslash( $_POST['op'] ) ) : '';
		if ( 'flush' === $op ) {
			WriteBuffer::flush();
			wp_send_json_success( array( 'message' => __( 'Buffer flushed.', 'lumo-view-pulse' ) ) );
		}
		if ( 'recalc' === $op ) {
			$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
			if ( $id < 1 ) {
				wp_send_json_error( array( 'message' => __( 'Missing content ID.', 'lumo-view-pulse' ) ) );
			}
			$sum = HitsRepository::recalc_total( $id, HitsRepository::KIND_POST );
			wp_send_json_success(
				array(
					'message' => __( 'Total recalculated from daily rows.', 'lumo-view-pulse' ),
					'total'   => $sum,
				)
			);
		}
		if ( 'reset_one' === $op ) {
			$id = isset( $_POST['id'] ) ? absint( $_POST['id'] ) : 0;
			HitsRepository::delete_object( $id, HitsRepository::KIND_POST );
			wp_send_json_success( array( 'message' => __( 'Counts cleared for that item.', 'lumo-view-pulse' ) ) );
		}
		if ( 'reset_all' === $op ) {
			HitsRepository::truncate_all();
			wp_send_json_success( array( 'message' => __( 'All counts cleared.', 'lumo-view-pulse' ) ) );
		}
		if ( 'import_analyse' === $op ) {
			$provider = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : 'pvc';
			wp_send_json_success( ImportManager::analyse( $provider ) );
		}
		if ( 'import_run' === $op ) {
			$provider = isset( $_POST['provider'] ) ? sanitize_key( wp_unslash( $_POST['provider'] ) ) : 'pvc';
			$strategy = isset( $_POST['strategy'] ) ? sanitize_key( wp_unslash( $_POST['strategy'] ) ) : 'merge';
			wp_send_json_success( ImportManager::run( $provider, $strategy ) );
		}
		if ( 'health' === $op ) {
			wp_send_json_success( self::health() );
		}
		wp_send_json_error( array( 'message' => __( 'Unknown action.', 'lumo-view-pulse' ) ) );
	}

	/**
	 * Test digest.
	 *
	 * @since 1.0.0
	 */
	public static function ajax_test_email(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		self::require_cap();
		$to = isset( $_POST['to'] ) ? sanitize_email( wp_unslash( $_POST['to'] ) ) : '';
		$result = DigestMailer::send_test( $to );
		if ( is_wp_error( $result ) ) {
			wp_send_json_error( array( 'message' => $result->get_error_message() ) );
		}
		wp_send_json_success( array( 'message' => __( 'Test email handed to WordPress mail.', 'lumo-view-pulse' ) ) );
	}

	/**
	 * Quick/bulk set total.
	 *
	 * @since 1.0.0
	 */
	public static function ajax_set_views(): void {
		check_ajax_referer( 'lumovipu_admin', 'nonce' );
		$post_id = isset( $_POST['post_id'] ) ? absint( $_POST['post_id'] ) : 0;
		$total   = isset( $_POST['total'] ) ? absint( $_POST['total'] ) : 0;
		if ( $post_id < 1 || ! current_user_can( 'edit_post', $post_id ) ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'lumo-view-pulse' ) ) );
		}
		if ( Settings::get( 'restrict_edit', false ) && ! Settings::current_user_can( 'edit_totals' ) ) {
			wp_send_json_error( array( 'message' => __( 'Only administrators can edit totals.', 'lumo-view-pulse' ) ) );
		}
		HitsRepository::set_total( $post_id, HitsRepository::KIND_POST, $total );
		wp_send_json_success( array( 'total' => $total ) );
	}

	/**
	 * Health snapshot.
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function health(): array {
		global $wpdb;
		$hits = Schema::hits_table();
		// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
		$rows = (int) $wpdb->get_var( $wpdb->prepare( 'SELECT COUNT(*) FROM %i', $hits ) );
		return array(
			'tables'      => array( $hits, Schema::dims_table(), Schema::uniques_table() ),
			'hit_rows'    => $rows,
			'last_hit'    => (int) get_option( 'lumovipu_last_hit', 0 ),
			'cache_plugin'=> self::cache_plugins(),
			'pvc_active'  => class_exists( 'Post_Views_Counter' ),
			'cdn_addon'   => class_exists( '\\LumoPostViews\\Plugin' ) || defined( 'LPV_VERSION' ),
			'cron_flush'  => wp_next_scheduled( 'lumovipu_flush_hits' ),
			'mail_status' => get_option( Settings::MAIL_STATUS, array() ),
		);
	}

	/**
	 * Detect known cache plugins.
	 *
	 * Hook: lumovipu/cache/plugins
	 *
	 * @since 1.0.0
	 * @return array<int, string>
	 */
	public static function cache_plugins(): array {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}
		$found = array();
		$map   = array(
			'litespeed-cache/litespeed-cache.php' => 'LiteSpeed Cache',
			'wp-rocket/wp-rocket.php'             => 'WP Rocket',
			'sg-cachepress/sg-cachepress.php'     => 'SiteGround',
			'autoptimize/autoptimize.php'         => 'Autoptimize',
		);
		foreach ( $map as $file => $label ) {
			if ( is_plugin_active( $file ) ) {
				$found[] = $label;
			}
		}
		return apply_filters( 'lumovipu/cache/plugins', $found );
	}

	/**
	 * Capability gate after nonce.
	 *
	 * @since 1.0.0
	 */
	private static function require_cap(): void {
		if ( ! Settings::current_user_can() ) {
			wp_send_json_error( array( 'message' => __( 'Permission denied.', 'lumo-view-pulse' ) ) );
		}
	}

	/**
	 * Sanitize posted settings (only provided keys).
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $raw Raw.
	 * @return array<string, mixed>
	 */
	private static function sanitize( array $raw ): array {
		$bools = array(
			'count_terms', 'count_authors', 'count_home', 'count_archive', 'count_date', 'count_search', 'count_404', 'count_auth',
			'count_products', 'strict_unique', 'exclude_logged_in', 'exclude_guests', 'exclude_bots', 'exclude_ai_bots',
			'object_cache', 'respect_dnt', 'show_icon', 'show_label', 'use_format', 'dynamic', 'admin_column',
			'traffic_signal', 'restrict_edit', 'toolbar', 'wp_dashboard', 'compat_css_class', 'compat_aliases',
			'delete_on_uninstall', 'mail_enabled', 'mail_send_empty', 'mail_include_trend', 'mail_include_signals',
			'include_zero_admin',
		);
		$texts = array(
			'mode', 'storage', 'timezone', 'ip_strategy', 'label', 'period', 'position',
			'exclude_ips', 'trusted_proxy_cidrs', 'mail_frequency', 'mail_recipients',
		);
		$ints  = array(
			'interval_hours', 'engagement_seconds', 'engagement_scroll', 'flush_minutes', 'retention_days',
			'mail_threshold', 'mail_top_n', 'signal_min_views', 'signal_change_pct',
		);
		$lists = array( 'post_types', 'display_types', 'exclude_roles', 'hide_for' );
		$out   = array();

		foreach ( $bools as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$out[ $key ] = ! empty( $raw[ $key ] ) && '0' !== $raw[ $key ];
			}
		}
		foreach ( $texts as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$out[ $key ] = sanitize_text_field( (string) $raw[ $key ] );
			}
		}
		foreach ( $ints as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$out[ $key ] = (int) $raw[ $key ];
			}
		}
		foreach ( $lists as $key ) {
			if ( array_key_exists( $key, $raw ) ) {
				$out[ $key ] = array_values( array_filter( array_map( 'sanitize_key', (array) $raw[ $key ] ) ) );
			}
		}
		if ( isset( $raw['integrations'] ) && is_array( $raw['integrations'] ) ) {
			$out['integrations'] = array_map( 'rest_sanitize_boolean', $raw['integrations'] );
		}
		if ( isset( $out['interval_hours'] ) ) {
			$out['interval_hours'] = max( 1, min( 720, $out['interval_hours'] ) );
		}
		if ( isset( $out['mode'] ) && ! in_array( $out['mode'], array( 'php', 'beacon', 'rest' ), true ) ) {
			$out['mode'] = 'beacon';
		}
		if ( isset( $out['storage'] ) && ! in_array( $out['storage'], array( 'cookie', 'cookieless' ), true ) ) {
			$out['storage'] = 'cookie';
		}
		return $out;
	}
}
