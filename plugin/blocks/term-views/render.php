<?php
/**
 * Term views block.
 *
 * @package LumoViewPulse
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Block render locals.

$term = get_queried_object();
$id   = ( $term && isset( $term->term_id ) ) ? (int) $term->term_id : 0;
if ( $id < 1 ) {
	return;
}
echo esc_html( number_format_i18n( lumovipu_get_views( $id, 'total', array( 'kind' => 'term' ) ) ) );
