<?php
/**
 * WordPress dashboard widget.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Admin;

use LumoViewPulse\Core\Settings;
use LumoViewPulse\Query\ViewsQuery;
use LumoViewPulse\Storage\HitsRepository;
use LumoViewPulse\Storage\Period;

defined( 'ABSPATH' ) || exit;

/**
 * Compact dashboard widget.
 */
class WpDashboard {

	/**
	 * Register.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		if ( ! Settings::get( 'wp_dashboard', true ) ) {
			return;
		}
		add_action( 'wp_dashboard_setup', array( __CLASS__, 'add' ) );
	}

	/**
	 * Add widget.
	 *
	 * @since 1.0.0
	 */
	public static function add(): void {
		wp_add_dashboard_widget(
			'lumovipu_dashboard',
			__( 'View Pulse', 'lumo-view-pulse' ),
			array( __CLASS__, 'render' )
		);
	}

	/**
	 * Render.
	 *
	 * @since 1.0.0
	 */
	public static function render(): void {
		ViewsQuery::flush_for_read();
		$kind  = HitsRepository::KIND_POST;
		$today = HitsRepository::sum( $kind, Period::GRAIN_DAY, \LumoViewPulse\Core\Clock::now()->format( 'Ymd' ) );
		$total = HitsRepository::sum( $kind, Period::GRAIN_TOTAL, 'total' );
		$top   = ViewsQuery::top( array( 'number' => 5, 'period' => 'total', 'post_type' => array( 'any' ) ) );
		echo '<p><strong>' . esc_html__( 'Today', 'lumo-view-pulse' ) . ':</strong> ' . esc_html( number_format_i18n( $today ) ) . '</p>';
		echo '<p><strong>' . esc_html__( 'All time', 'lumo-view-pulse' ) . ':</strong> ' . esc_html( number_format_i18n( $total ) ) . '</p>';
		if ( empty( $top ) ) {
			echo '<p>' . esc_html__( 'No views recorded yet.', 'lumo-view-pulse' ) . '</p>';
			return;
		}
		echo '<ul>';
		foreach ( $top as $row ) {
			printf(
				'<li><a href="%s">%s</a> (%s)</li>',
				esc_url( get_edit_post_link( (int) $row['object_id'] ) ),
				esc_html( get_the_title( (int) $row['object_id'] ) ),
				esc_html( number_format_i18n( (int) $row['hits'] ) )
			);
		}
		echo '</ul>';
	}
}
