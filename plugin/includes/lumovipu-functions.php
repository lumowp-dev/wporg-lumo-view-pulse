<?php
/**
 * Public API.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

defined( 'ABSPATH' ) || exit;

/**
 * Get views for an object.
 *
 * @since 1.0.0
 *
 * @param int                  $id     Object ID.
 * @param string               $period Period token.
 * @param array<string, mixed> $args   Extra args (kind, grain).
 * @return int
 */
function lumovipu_get_views( $id, $period = 'total', $args = array() ) {
	return \LumoViewPulse\Query\ViewsQuery::get( (int) $id, (string) $period, (array) $args );
}

/**
 * Render a views badge.
 *
 * @since 1.0.0
 *
 * @param int    $id     Object ID.
 * @param bool   $echo   Echo.
 * @param string $period Period.
 * @return string
 */
function lumovipu_render_views( $id, $echo = true, $period = '' ) {
	$html = \LumoViewPulse\Display\Frontend::badge( (int) $id, (string) $period );
	if ( $echo ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	return $html;
}

/**
 * Top viewed objects.
 *
 * @since 1.0.0
 *
 * @param array<string, mixed> $args Args.
 * @return array<int, array<string, mixed>>
 */
function lumovipu_get_top( $args = array() ) {
	return \LumoViewPulse\Query\ViewsQuery::top( (array) $args );
}

/**
 * Render a top list.
 *
 * @since 1.0.0
 *
 * @param array<string, mixed> $args Args.
 * @param bool                 $echo Echo.
 * @return string
 */
function lumovipu_render_top( $args = array(), $echo = true ) {
	$html = \LumoViewPulse\Display\Frontend::top_list( (array) $args );
	if ( $echo ) {
		echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
	return $html;
}

/**
 * Record a hit.
 *
 * @since 1.0.0
 *
 * @param int    $id    Object ID.
 * @param string $kind  Kind.
 * @param bool   $queue Queue for footer beacon.
 * @return true|\WP_Error
 */
function lumovipu_hit( $id, $kind = 'post', $queue = false ) {
	if ( $queue ) {
		\LumoViewPulse\Display\Frontend::queue_id( (int) $id, (string) $kind );
		return true;
	}
	return \LumoViewPulse\Count\Counter::hit( (int) $id, (string) $kind );
}

/**
 * Set the total grain only.
 *
 * @since 1.0.0
 *
 * @param int $id    Object ID.
 * @param int $total Total.
 */
function lumovipu_set_total( $id, $total ) {
	\LumoViewPulse\Storage\HitsRepository::set_total( (int) $id, \LumoViewPulse\Storage\HitsRepository::KIND_POST, (int) $total );
}
