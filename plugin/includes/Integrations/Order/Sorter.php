<?php
/**
 * Turn a widget "order by views" choice into WP_Query args.
 *
 * @package LumoViewPulse
 * @since 1.16.0
 */

namespace LumoViewPulse\Integrations\Order;

defined( 'ABSPATH' ) || exit;

/**
 * Whitelist and apply view sorting.
 */
class Sorter {

	/**
	 * Periods that map to one hits bucket.
	 *
	 * @since 1.16.0
	 * @var array<int, string>
	 */
	private const PERIODS = array( 'total', 'today', 'week', 'month', 'year' );

	/**
	 * Read a saved widget choice.
	 *
	 * Manual Loop selections keep the typed order.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $settings Widget settings.
	 * @return array{order: string, period: string}|null
	 */
	public static function choice( array $settings ): ?array {
		if ( isset( $settings['source'], $settings['manual_ids'] ) && 'manual' === sanitize_key( (string) $settings['source'] ) ) {
			return null;
		}

		$mode = isset( $settings['lumovipu_order_views'] ) ? sanitize_key( (string) $settings['lumovipu_order_views'] ) : '';
		if ( ! in_array( $mode, array( 'desc', 'asc' ), true ) ) {
			return null;
		}

		$period = isset( $settings['lumovipu_order_period'] ) ? sanitize_key( (string) $settings['lumovipu_order_period'] ) : 'total';
		if ( ! in_array( $period, self::PERIODS, true ) ) {
			$period = 'total';
		}

		$choice = array(
			'order'  => 'asc' === $mode ? 'ASC' : 'DESC',
			'period' => $period,
		);

		// Hook: lumovipu/order/choice. After a widget choice is validated.
		$filtered = apply_filters( 'lumovipu/order/choice', $choice, $settings );
		if ( ! is_array( $filtered ) || ! isset( $filtered['order'], $filtered['period'] ) ) {
			return $choice;
		}

		$order  = 'ASC' === strtoupper( (string) $filtered['order'] ) ? 'ASC' : 'DESC';
		$bucket = sanitize_key( (string) $filtered['period'] );
		if ( ! in_array( $bucket, self::PERIODS, true ) ) {
			$bucket = 'total';
		}

		return array(
			'order'  => $order,
			'period' => $bucket,
		);
	}

	/**
	 * Apply a widget choice onto query args.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $args     Query args.
	 * @param array<string, mixed> $settings Widget settings.
	 * @return array<string, mixed>
	 */
	public static function apply( array $args, array $settings ): array {
		$choice = self::choice( $settings );
		if ( null === $choice ) {
			return $args;
		}
		return self::apply_choice( $args, $choice, $settings );
	}

	/**
	 * Listing Grid args. A visitor sort from Listing Filters wins.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed> $args     Query args.
	 * @param array<string, mixed> $settings Widget settings.
	 * @param array<string, mixed> $filters  Visitor filters.
	 * @return array<string, mixed>
	 */
	public static function listing( array $args, array $settings, array $filters ): array {
		if ( ! empty( $filters['orderby'] ) && is_string( $filters['orderby'] ) ) {
			$orderby = sanitize_key( $filters['orderby'] );
			if ( in_array( $orderby, array( 'lumovipu_views', 'views', 'post_views' ), true ) ) {
				$order = ( isset( $filters['order'] ) && 'ASC' === strtoupper( (string) $filters['order'] ) ) ? 'ASC' : 'DESC';
				return self::apply_choice(
					$args,
					array(
						'order'  => $order,
						'period' => 'total',
					),
					$settings
				);
			}
			return $args;
		}
		return self::apply( $args, $settings );
	}

	/**
	 * Write the order vars the query bridge understands.
	 *
	 * @since 1.16.0
	 *
	 * @param array<string, mixed>         $args     Query args.
	 * @param array{order: string, period: string} $choice   Direction and period.
	 * @param array<string, mixed>         $settings Widget settings.
	 * @return array<string, mixed>
	 */
	public static function apply_choice( array $args, array $choice, array $settings ): array {
		$previous = $args['orderby'] ?? '';
		$meta     = false;
		if ( is_string( $previous ) && in_array( $previous, array( 'meta_value', 'meta_value_num' ), true ) ) {
			$meta = true;
		}
		if ( is_array( $previous ) && ( isset( $previous['meta_value'] ) || isset( $previous['meta_value_num'] ) ) ) {
			$meta = true;
		}
		if ( $meta ) {
			unset( $args['meta_key'] );
		}

		$args['orderby']         = 'lumovipu_views';
		$args['order']           = 'ASC' === $choice['order'] ? 'ASC' : 'DESC';
		$args['lumovipu_period'] = in_array( $choice['period'], self::PERIODS, true ) ? $choice['period'] : 'total';

		// Hook: lumovipu/order/query_args. After view sorting is written onto query args.
		$filtered = apply_filters( 'lumovipu/order/query_args', $args, $settings, $choice );
		return is_array( $filtered ) ? $filtered : $args;
	}
}
