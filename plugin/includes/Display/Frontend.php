<?php
/**
 * Frontend display and hit bootstrap.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Display;

use LumoViewPulse\Core\Settings;
use LumoViewPulse\Count\CountGate;
use LumoViewPulse\Count\DedupStore;
use LumoViewPulse\Count\Token;

defined( 'ABSPATH' ) || exit;

/**
 * Badges, enqueue, auto-insert.
 */
class Frontend {

	/**
	 * Queued IDs for beacon.
	 *
	 * @var array<int, array<string, mixed>>
	 */
	private static $queue = array();

	/**
	 * Register hooks.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'register_assets' ), 4 );
		add_action( 'wp_enqueue_scripts', array( __CLASS__, 'enqueue' ), 20 );
		add_action( 'wp_footer', array( __CLASS__, 'maybe_late_hit' ), 1 );
		add_filter( 'the_content', array( __CLASS__, 'insert' ), 20 );
	}

	/**
	 * Register public assets (not printed until enqueued).
	 *
	 * @since 1.0.0
	 */
	public static function register_assets(): void {
		wp_register_style(
			'lumovipu-badge',
			LUMOVIPU_URL . 'assets/css/public/badge.css',
			array( 'dashicons' ),
			LUMOVIPU_VERSION
		);
		wp_register_script(
			'lumovipu-hit',
			LUMOVIPU_URL . 'assets/js/public/hit.js',
			array(),
			LUMOVIPU_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
		wp_register_script(
			'lumovipu-dynamic',
			LUMOVIPU_URL . 'assets/js/public/dynamic-views.js',
			array(),
			LUMOVIPU_VERSION,
			array(
				'in_footer' => true,
				'strategy'  => 'defer',
			)
		);
	}

	/**
	 * Enqueue only on pages that count or display views.
	 *
	 * @since 1.0.0
	 */
	public static function enqueue(): void {
		if ( self::page_needs_count() ) {
			self::enqueue_hit();
		}
		if ( self::page_needs_display() ) {
			self::enqueue_badge();
		}
	}

	/**
	 * Hit script + runtime data.
	 *
	 * @since 1.0.0
	 */
	public static function enqueue_hit(): void {
		$mode = (string) Settings::get( 'mode', 'beacon' );
		if ( ! in_array( $mode, array( 'beacon', 'rest' ), true ) ) {
			return;
		}
		if ( ! wp_script_is( 'lumovipu-hit', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_script( 'lumovipu-hit' );
		wp_localize_script( 'lumovipu-hit', 'lumovipuHit', self::runtime() );
	}

	/**
	 * Badge CSS and optional live count script.
	 *
	 * @since 1.0.0
	 */
	public static function enqueue_badge(): void {
		if ( ! wp_style_is( 'lumovipu-badge', 'registered' ) ) {
			self::register_assets();
		}
		wp_enqueue_style( 'lumovipu-badge' );
		wp_enqueue_style( 'dashicons' );
		if ( Settings::get( 'dynamic', true ) ) {
			wp_enqueue_script( 'lumovipu-dynamic' );
			wp_localize_script(
				'lumovipu-dynamic',
				'lumovipuDynamic',
				array(
					'rest'   => esc_url_raw( rest_url( 'lumo-view-pulse/v1/views' ) ),
					'period' => (string) Settings::get( 'period', 'total' ),
				)
			);
		}
	}

	/**
	 * Footer fallback when IDs were queued after enqueue.
	 *
	 * @since 1.0.0
	 */
	public static function maybe_late_hit(): void {
		if ( empty( self::$queue ) || wp_script_is( 'lumovipu-hit', 'done' ) ) {
			return;
		}
		self::enqueue_hit();
	}

	/**
	 * Whether this request should send a hit.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function page_needs_count(): bool {
		if ( is_preview() || is_feed() || is_customize_preview() ) {
			return false;
		}
		if ( is_singular() ) {
			$type = get_post_type();
			return is_string( $type ) && in_array( $type, (array) Settings::get( 'post_types', array() ), true );
		}
		if ( Settings::get( 'count_home', false ) && ( is_front_page() || is_home() ) ) {
			return true;
		}
		if ( Settings::get( 'count_archive', false ) && is_archive() ) {
			return true;
		}
		if ( Settings::get( 'count_date', false ) && is_date() ) {
			return true;
		}
		if ( Settings::get( 'count_search', false ) && is_search() ) {
			return true;
		}
		return (bool) ( Settings::get( 'count_404', false ) && is_404() );
	}

	/**
	 * Whether this request may print a views badge.
	 *
	 * @since 1.0.0
	 * @return bool
	 */
	private static function page_needs_display(): bool {
		if ( ! is_singular() ) {
			return false;
		}
		$type = get_post_type();
		return is_string( $type ) && in_array( $type, (array) Settings::get( 'display_types', array() ), true );
	}

	/**
	 * Runtime data for hit.js.
	 *
	 * Hook: lumovipu/display/runtime_data
	 *
	 * @since 1.0.0
	 * @return array<string, mixed>
	 */
	public static function runtime(): array {
		$ids = array();
		if ( is_singular() ) {
			$post = get_queried_object();
			if ( $post instanceof \WP_Post ) {
				$id = (int) $post->ID;
				if ( 'product_variation' === $post->post_type && $post->post_parent ) {
					$id = (int) $post->post_parent;
				}
				$ids[] = self::hit_item( $id, 'post' );
			}
		}

		$data = array(
			'rest'               => esc_url_raw( rest_url( 'lumo-view-pulse/v1/hit' ) ),
			'storage'            => (string) Settings::get( 'storage', 'cookie' ),
			'cookie'             => DedupStore::cookie_name(),
			'interval'           => max( 1, min( 720, (int) Settings::get( 'interval_hours', 24 ) ) ),
			'engagementSeconds'  => max( 0, (int) Settings::get( 'engagement_seconds', 0 ) ),
			'engagementScroll'   => max( 0, min( 100, (int) Settings::get( 'engagement_scroll', 0 ) ) ),
			'consent'            => DedupStore::has_consent(),
			'ids'                => array_merge( $ids, self::$queue ),
			'mode'               => (string) Settings::get( 'mode', 'beacon' ),
		);

		return apply_filters( 'lumovipu/display/runtime_data', $data );
	}

	/**
	 * Queue an ID for the beacon.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $id   ID.
	 * @param string $kind Kind.
	 */
	public static function queue_id( int $id, string $kind = 'post' ): void {
		self::$queue[] = self::hit_item( $id, $kind );
	}

	/**
	 * One beacon payload with a token bound to that object.
	 *
	 * @since 1.12.0
	 *
	 * @param int    $id   Object ID.
	 * @param string $kind Kind slug.
	 * @return array<string, mixed>
	 */
	private static function hit_item( int $id, string $kind ): array {
		return array(
			'id'    => $id,
			'kind'  => $kind,
			'token' => Token::issue( $id, $kind ),
		);
	}

	/**
	 * Auto-insert badge.
	 *
	 * Hook: lumovipu/display/allow, lumovipu/display/html
	 *
	 * @since 1.0.0
	 *
	 * @param string $content Content.
	 * @return string
	 */
	public static function insert( $content ) {
		$position = (string) Settings::get( 'position', 'after' );
		if ( 'manual' === $position || is_feed() || is_admin() ) {
			return $content;
		}
		if ( ! self::can_display( get_the_ID(), false ) ) {
			return $content;
		}
		$badge = self::badge( (int) get_the_ID(), '' );
		if ( 'before' === $position ) {
			return $badge . $content;
		}
		return $content . $badge;
	}

	/**
	 * Display gate.
	 *
	 * @since 1.0.0
	 *
	 * @param int  $post_id Post ID.
	 * @param bool $force   Bypass hide_for.
	 * @return bool
	 */
	public static function can_display( $post_id, bool $force = false ): bool {
		$post_id = (int) $post_id;
		if ( $post_id < 1 ) {
			return false;
		}
		$types = (array) Settings::get( 'display_types', array() );
		$type  = get_post_type( $post_id );
		if ( $type && ! in_array( $type, $types, true ) ) {
			return false;
		}

		$loop_ok = in_the_loop() || is_singular() || (bool) apply_filters( 'lumovipu/display/allow', false, $post_id );
		if ( ! $loop_ok ) {
			return false;
		}

		if ( ! $force ) {
			$hide = (array) Settings::get( 'hide_for', array() );
			if ( in_array( 'guest', $hide, true ) && ! is_user_logged_in() ) {
				return false;
			}
			if ( is_user_logged_in() && ! empty( $hide ) ) {
				$user = wp_get_current_user();
				if ( array_intersect( $hide, (array) $user->roles ) ) {
					return false;
				}
			}
		}

		return (bool) apply_filters( 'lumovipu/display/allow', true, $post_id );
	}

	/**
	 * Badge HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param int    $id     ID.
	 * @param string $period Period.
	 * @param bool   $force  Force display.
	 * @return string
	 */
	public static function badge( int $id, string $period = '', bool $force = false ): string {
		self::enqueue_badge();
		if ( ! $force && ! self::can_display( $id, $force ) ) {
			return '';
		}
		$period = '' === $period ? (string) Settings::get( 'period', 'total' ) : $period;
		$count  = lumovipu_get_views( $id, $period );
		if ( $count < 1 && ! is_admin() && ! Settings::get( 'include_zero_admin', true ) ) {
			// Frontend hide_empty default.
		}
		$label = (string) Settings::get( 'label', 'Views' );
		$num   = Settings::get( 'use_format', true ) ? number_format_i18n( $count ) : (string) $count;
		$class = 'lvp-badge';
		if ( Settings::get( 'compat_css_class', false ) ) {
			$class .= ' post-views';
		}

		$icon = '';
		if ( Settings::get( 'show_icon', true ) ) {
			$icon = '<span class="dashicons dashicons-visibility lvp-badge-icon" aria-hidden="true"></span>';
		}
		$lab = Settings::get( 'show_label', true ) ? '<span class="lvp-badge-label">' . esc_html( $label ) . '</span>' : '';

		$html = sprintf(
			'<span class="%1$s" data-lvp-id="%2$d" data-lvp-period="%3$s"><span class="lvp-badge-inner">%4$s %5$s <span class="lvp-badge-count">%6$s</span></span></span>',
			esc_attr( $class ),
			$id,
			esc_attr( $period ),
			$icon,
			$lab,
			esc_html( $num )
		);

		return apply_filters( 'lumovipu/display/html', $html, array( 'id' => $id, 'period' => $period, 'count' => $count ) );
	}

	/**
	 * Top list HTML.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $args Args.
	 * @return string
	 */
	public static function top_list( array $args ): string {
		self::enqueue_badge();
		$rows = lumovipu_get_top( $args );
		if ( empty( $rows ) ) {
			return '';
		}
		$html = '<ul class="lvp-top">';
		foreach ( $rows as $row ) {
			$id    = (int) $row['object_id'];
			$title = get_the_title( $id );
			$url   = get_permalink( $id );
			$hits  = isset( $row['hits'] ) ? (int) $row['hits'] : 0;
			$html .= '<li class="lvp-top-item"><a href="' . esc_url( $url ) . '">' . esc_html( $title ) . '</a> <span class="lvp-top-count">' . esc_html( number_format_i18n( $hits ) ) . '</span></li>';
		}
		$html .= '</ul>';
		return apply_filters( 'lumovipu/render/top', $html, $args );
	}
}
