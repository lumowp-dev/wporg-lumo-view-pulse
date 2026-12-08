<?php
/**
 * Bootstrap.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Core;

use LumoViewPulse\Admin\Admin;
use LumoViewPulse\Admin\Columns;
use LumoViewPulse\Admin\Toolbar;
use LumoViewPulse\Admin\WpDashboard;
use LumoViewPulse\Count\Counter;
use LumoViewPulse\Display\Frontend;
use LumoViewPulse\Display\Shortcodes;
use LumoViewPulse\Display\Widgets;
use LumoViewPulse\Integrations\Registry;
use LumoViewPulse\Mail\DigestMailer;
use LumoViewPulse\Query\WpQueryBridge;
use LumoViewPulse\Rest\HitController;
use LumoViewPulse\Rest\ReadController;
use LumoViewPulse\Storage\Migrator;

defined( 'ABSPATH' ) || exit;

/**
 * Wires modules.
 */
class PluginManager {

	/**
	 * Instance.
	 *
	 * @var self|null
	 */
	private static $instance = null;

	/**
	 * Singleton.
	 *
	 * @since 1.0.0
	 * @return self
	 */
	public static function instance(): self {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}
		return self::$instance;
	}

	/**
	 * Construct.
	 *
	 * @since 1.0.0
	 */
	private function __construct() {
		add_filter( 'cron_schedules', array( __CLASS__, 'schedules' ) );
		add_action( 'wp_initialize_site', array( Activator::class, 'on_new_site' ) );

		Migrator::maybe_upgrade();
		Activator::ensure_cron();

		// Hook: lumovipu_init - after textdomain, before modules.
		do_action( 'lumovipu_init' );

		add_action( 'rest_api_init', array( HitController::class, 'register' ) );
		add_action( 'rest_api_init', array( ReadController::class, 'register' ) );
		add_action( 'init', array( $this, 'register_blocks' ) );
		add_action( 'wp', array( Counter::class, 'maybe_php_count' ) );
		add_action( 'before_delete_post', array( Counter::class, 'on_delete_post' ) );
		add_action( 'lumovipu_flush_hits', array( Counter::class, 'cron_flush' ) );
		add_action( 'lumovipu_cleanup_daily', array( Counter::class, 'cron_cleanup' ) );
		add_action( 'lumovipu_digest_tick', array( DigestMailer::class, 'tick' ) );

		WpQueryBridge::register();
		Frontend::register();
		Shortcodes::register();
		Toolbar::register();
		if ( class_exists( 'WooCommerce' ) ) {
			\LumoViewPulse\Integrations\WooCommerceCompat::register();
		}
		Registry::boot();

		if ( is_admin() ) {
			Admin::register();
			Columns::register();
			WpDashboard::register();
		}

		if ( Settings::get( 'compat_aliases', true ) ) {
			$alias = LUMOVIPU_PATH . 'includes/Compat/PvcAliases.php';
			if ( is_readable( $alias ) ) {
				require_once $alias;
			}
		}

		do_action( 'lumovipu/display/booted' );
		do_action( 'lumovipu/count/booted' );
		do_action( 'lumovipu_booted', $this );
	}

	/**
	 * Custom cron interval.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, array<string, mixed>> $schedules Schedules.
	 * @return array<string, array<string, mixed>>
	 */
	public static function schedules( array $schedules ): array {
		$minutes = max( 1, (int) Settings::get( 'flush_minutes', 5 ) );
		$schedules['lumovipu_flush'] = array(
			'interval' => $minutes * MINUTE_IN_SECONDS,
			'display'  => __( 'View Pulse flush', 'lumo-view-pulse' ),
		);
		return $schedules;
	}

	/**
	 * Register blocks.
	 *
	 * @since 1.0.0
	 */
	public function register_blocks(): void {
		$blocks = array( 'views', 'top-content', 'site-total', 'term-views', 'author-views' );
		foreach ( $blocks as $block ) {
			$path = LUMOVIPU_PATH . 'blocks/' . $block;
			if ( file_exists( $path . '/block.json' ) ) {
				register_block_type( $path );
			}
		}
	}
}
