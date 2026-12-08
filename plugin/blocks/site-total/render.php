<?php
/**
 * Site total block.
 *
 * @package LumoViewPulse
 */

defined( 'ABSPATH' ) || exit;

echo do_shortcode( '[lumovipu_site period="' . esc_attr( isset( $attributes['period'] ) ? (string) $attributes['period'] : 'total' ) . '"]' ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
