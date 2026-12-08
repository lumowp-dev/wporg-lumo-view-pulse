<?php
/**
 * View lookups.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Query;

use LumoViewPulse\Count\WriteBuffer;
use LumoViewPulse\Storage\HitsRepository;
use LumoViewPulse\Storage\Period;

defined( 'ABSPATH' ) || exit;

/**
 * Public query helpers.
 */
class ViewsQuery {

	/**
	 * Views for one object.
	 *
	 * @since 1.0.0
	 *
	 * @param int                  $id     Object ID.
	 * @param string               $period Period token.
	 * @param array<string, mixed> $args   Args.
	 * @return int
	 */
	public static function get( int $id, string $period = 'total', array $args = array() ): int {
		if ( $id < 1 ) {
			return 0;
		}
		$parsed = Period::parse( $period, $args );
		if ( null === $parsed ) {
			return 0;
		}
		$kind = HitsRepository::kind_from_string( isset( $args['kind'] ) ? (string) $args['kind'] : 'post' );
		return HitsRepository::get( $id, $kind, (int) $parsed['grain'], $parsed['bucket'], $parsed['range'] );
	}

	/**
	 * Top list.
	 *
	 * @since 1.0.0
	 *
	 * @param array<string, mixed> $args Args.
	 * @return array<int, array<string, mixed>>
	 */
	public static function top( array $args = array() ): array {
		$period = isset( $args['period'] ) ? (string) $args['period'] : 'total';
		$parsed = Period::parse( $period, $args );
		if ( null === $parsed ) {
			$parsed = Period::parse( 'total' );
		}

		$kind = HitsRepository::kind_from_string( isset( $args['kind'] ) ? (string) $args['kind'] : 'post' );
		$rows = HitsRepository::top(
			array(
				'kind'   => $kind,
				'grain'  => (int) $parsed['grain'],
				'bucket' => $parsed['bucket'],
				'range'  => $parsed['range'],
				'limit'  => isset( $args['number'] ) ? (int) $args['number'] : ( isset( $args['limit'] ) ? (int) $args['limit'] : 10 ),
			)
		);

		$types = isset( $args['post_type'] ) ? (array) $args['post_type'] : array( 'post' );
		$out   = array();
		foreach ( $rows as $row ) {
			$id = (int) $row['object_id'];
			if ( HitsRepository::KIND_POST === $kind ) {
				$post = get_post( $id );
				if ( ! $post instanceof \WP_Post || 'publish' !== $post->post_status ) {
					continue;
				}
				if ( ! empty( $types ) && ! in_array( $post->post_type, $types, true ) && ! in_array( 'any', $types, true ) ) {
					continue;
				}
				if ( '' !== $post->post_password ) {
					continue;
				}
			}
			$row['ID']         = $id;
			$row['post_views'] = (int) $row['hits'];
			$out[]             = $row;
		}
		return $out;
	}

	/**
	 * Flush buffer then read (reports / email).
	 *
	 * @since 1.0.0
	 */
	public static function flush_for_read(): void {
		WriteBuffer::flush();
	}
}
