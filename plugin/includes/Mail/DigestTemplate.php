<?php
/**
 * Digest templates.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Mail;

defined( 'ABSPATH' ) || exit;

/**
 * HTML and plain bodies.
 */
class DigestTemplate {

	/**
	 * HTML body.
	 *
	 * @since 1.0.0
	 *
	 * @param int                              $today Today.
	 * @param int                              $week  Week.
	 * @param int                              $total Total.
	 * @param array<int, array<string, mixed>> $top   Top rows.
	 * @return string
	 */
	public static function html( int $today, int $week, int $total, array $top ): string {
		$items = '';
		foreach ( $top as $row ) {
			$id     = (int) $row['object_id'];
			$items .= '<li>' . esc_html( get_the_title( $id ) ) . ' (' . esc_html( number_format_i18n( (int) $row['hits'] ) ) . ')</li>';
		}
		return '<html><body><h1>' . esc_html__( 'View Pulse digest', 'lumo-view-pulse' ) . '</h1><p>' .
			esc_html__( 'Today', 'lumo-view-pulse' ) . ': ' . esc_html( number_format_i18n( $today ) ) . '</p><p>' .
			esc_html__( 'This week', 'lumo-view-pulse' ) . ': ' . esc_html( number_format_i18n( $week ) ) . '</p><p>' .
			esc_html__( 'All time', 'lumo-view-pulse' ) . ': ' . esc_html( number_format_i18n( $total ) ) . '</p><ul>' . $items . '</ul></body></html>';
	}

	/**
	 * Plain body.
	 *
	 * @since 1.0.0
	 *
	 * @param int                              $today Today.
	 * @param int                              $week  Week.
	 * @param int                              $total Total.
	 * @param array<int, array<string, mixed>> $top   Top rows.
	 * @return string
	 */
	public static function plain( int $today, int $week, int $total, array $top ): string {
		$lines = array(
			__( 'View Pulse digest', 'lumo-view-pulse' ),
			__( 'Today', 'lumo-view-pulse' ) . ': ' . number_format_i18n( $today ),
			__( 'This week', 'lumo-view-pulse' ) . ': ' . number_format_i18n( $week ),
			__( 'All time', 'lumo-view-pulse' ) . ': ' . number_format_i18n( $total ),
		);
		foreach ( $top as $row ) {
			$lines[] = get_the_title( (int) $row['object_id'] ) . ' (' . number_format_i18n( (int) $row['hits'] ) . ')';
		}
		return implode( "\n", $lines );
	}
}
