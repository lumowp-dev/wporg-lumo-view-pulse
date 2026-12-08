<?php
/**
 * Views block.
 *
 * @package LumoViewPulse
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Block render locals.

$period = isset( $attributes['period'] ) ? (string) $attributes['period'] : '';
$force  = ! empty( $attributes['force'] );
echo \LumoViewPulse\Display\Frontend::badge( (int) get_the_ID(), $period, $force ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
