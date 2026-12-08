<?php
/**
 * Top content block.
 *
 * @package LumoViewPulse
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Block render locals.
$lumovipu_types = isset( $attributes['types'] ) ? array_map( 'sanitize_key', explode( ',', (string) $attributes['types'] ) ) : array( 'post' );
$lumovipu_html  = \LumoViewPulse\Display\Frontend::top_list(
	array(
		'number'    => isset( $attributes['count'] ) ? (int) $attributes['count'] : 5,
		'period'    => isset( $attributes['period'] ) ? sanitize_key( (string) $attributes['period'] ) : 'total',
		'post_type' => $lumovipu_types,
	)
);
echo $lumovipu_html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- Escaped in Frontend::top_list().
