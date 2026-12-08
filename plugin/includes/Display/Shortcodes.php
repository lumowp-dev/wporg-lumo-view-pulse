<?php
/**
 * Shortcodes.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Display;

defined( 'ABSPATH' ) || exit;

/**
 * [lumovipu_views] [lumovipu_top] [lumovipu_site]
 */
class Shortcodes {

	/**
	 * Register.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_shortcode( 'lumovipu_views', array( __CLASS__, 'views' ) );
		add_shortcode( 'lumovipu_top', array( __CLASS__, 'top' ) );
		add_shortcode( 'lumovipu_site', array( __CLASS__, 'site' ) );
	}

	/**
	 * Views shortcode.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 * @return string
	 */
	public static function views( $atts ): string {
		$atts  = shortcode_atts(
			array(
				'id'     => 0,
				'period' => '',
				'force'  => '0',
			),
			(array) $atts,
			'lumovipu_views'
		);
		$id    = (int) $atts['id'];
		if ( $id < 1 ) {
			$id = (int) get_the_ID();
		}
		$force = '1' === (string) $atts['force'];
		return Frontend::badge( $id, (string) $atts['period'], $force );
	}

	/**
	 * Top shortcode.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 * @return string
	 */
	public static function top( $atts ): string {
		$atts = shortcode_atts(
			array(
				'count'  => 5,
				'types'  => 'post',
				'period' => 'total',
			),
			(array) $atts,
			'lumovipu_top'
		);
		return Frontend::top_list(
			array(
				'number'    => (int) $atts['count'],
				'post_type' => array_map( 'sanitize_key', explode( ',', (string) $atts['types'] ) ),
				'period'    => sanitize_key( (string) $atts['period'] ),
			)
		);
	}

	/**
	 * Site total.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed>|string $atts Attributes.
	 * @return string
	 */
	public static function site( $atts ): string {
		$atts   = shortcode_atts( array( 'period' => 'total' ), (array) $atts, 'lumovipu_site' );
		$parsed = \LumoViewPulse\Storage\Period::parse( (string) $atts['period'] );
		if ( null === $parsed ) {
			return '';
		}
		$sum = \LumoViewPulse\Storage\HitsRepository::sum(
			\LumoViewPulse\Storage\HitsRepository::KIND_POST,
			(int) $parsed['grain'],
			$parsed['bucket'],
			$parsed['range']
		);
		return '<span class="lvp-site-total">' . esc_html( number_format_i18n( $sum ) ) . '</span>';
	}
}
