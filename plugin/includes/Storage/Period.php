<?php
/**
 * Period encoder.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Storage;

use LumoViewPulse\Core\Clock;

defined( 'ABSPATH' ) || exit;

/**
 * Grain and bucket helpers.
 */
class Period {

	public const GRAIN_DAY   = 0;
	public const GRAIN_WEEK  = 1;
	public const GRAIN_MONTH = 2;
	public const GRAIN_YEAR  = 3;
	public const GRAIN_TOTAL = 4;

	/**
	 * Encode all five grains for a moment.
	 *
	 * @since 1.0.0
	 *
	 * @param \DateTimeImmutable|null $when Moment.
	 * @return array<int, string> Grain => bucket.
	 */
	public static function buckets( ?\DateTimeImmutable $when = null ): array {
		$when = $when ? $when : Clock::now();
		return array(
			self::GRAIN_DAY   => $when->format( 'Ymd' ),
			self::GRAIN_WEEK  => $when->format( 'oW' ),
			self::GRAIN_MONTH => $when->format( 'Ym' ),
			self::GRAIN_YEAR  => $when->format( 'Y' ),
			self::GRAIN_TOTAL => 'total',
		);
	}

	/**
	 * Parse a public period token into grain + bucket or a range.
	 *
	 * Ambiguous 6-digit tokens without grain return null (no silent total).
	 *
	 * @since 1.0.0
	 *
	 * @param string               $period Period token.
	 * @param array<string, mixed> $args   Optional grain override.
	 * @return array<string, mixed>|null
	 */
	public static function parse( string $period, array $args = array() ): ?array {
		$period = strtolower( trim( $period ) );
		$now    = Clock::now();

		if ( isset( $args['grain'] ) && '' !== $args['grain'] && 'total' !== $period ) {
			$grain = self::grain_from_name( (string) $args['grain'] );
			if ( null !== $grain && preg_match( '/^[0-9]{4,8}$/', $period ) ) {
				return array(
					'grain'  => $grain,
					'bucket' => $period,
					'range'  => null,
				);
			}
		}

		switch ( $period ) {
			case 'total':
			case '':
				return array(
					'grain'  => self::GRAIN_TOTAL,
					'bucket' => 'total',
					'range'  => null,
				);
			case 'today':
			case 'day':
				return array(
					'grain'  => self::GRAIN_DAY,
					'bucket' => $now->format( 'Ymd' ),
					'range'  => null,
				);
			case 'week':
				return array(
					'grain'  => self::GRAIN_WEEK,
					'bucket' => $now->format( 'oW' ),
					'range'  => null,
				);
			case 'month':
				return array(
					'grain'  => self::GRAIN_MONTH,
					'bucket' => $now->format( 'Ym' ),
					'range'  => null,
				);
			case 'year':
				return array(
					'grain'  => self::GRAIN_YEAR,
					'bucket' => $now->format( 'Y' ),
					'range'  => null,
				);
			case '7d':
				return array(
					'grain'  => self::GRAIN_DAY,
					'bucket' => null,
					'range'  => array( $now->modify( '-6 days' )->format( 'Ymd' ), $now->format( 'Ymd' ) ),
				);
			case '30d':
				return array(
					'grain'  => self::GRAIN_DAY,
					'bucket' => null,
					'range'  => array( $now->modify( '-29 days' )->format( 'Ymd' ), $now->format( 'Ymd' ) ),
				);
		}

		if ( preg_match( '/^[0-9]{8}$/', $period ) ) {
			return array(
				'grain'  => self::GRAIN_DAY,
				'bucket' => $period,
				'range'  => null,
			);
		}

		if ( preg_match( '/^[0-9]{4}$/', $period ) ) {
			return array(
				'grain'  => self::GRAIN_YEAR,
				'bucket' => $period,
				'range'  => null,
			);
		}

		if ( preg_match( '/^[0-9]{6}$/', $period ) ) {
			return null;
		}

		return null;
	}

	/**
	 * Grain name to int.
	 *
	 * @since 1.0.0
	 *
	 * @param string $name Grain name.
	 * @return int|null
	 */
	public static function grain_from_name( string $name ): ?int {
		$map = array(
			'day'   => self::GRAIN_DAY,
			'week'  => self::GRAIN_WEEK,
			'month' => self::GRAIN_MONTH,
			'year'  => self::GRAIN_YEAR,
			'total' => self::GRAIN_TOTAL,
		);
		return $map[ $name ] ?? null;
	}
}
