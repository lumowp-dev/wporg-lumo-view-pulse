<?php
/**
 * Author views block.
 *
 * @package LumoViewPulse
 */

defined( 'ABSPATH' ) || exit;

// phpcs:disable WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedVariableFound -- Block render locals.

$author = get_queried_object();
$id     = ( $author && isset( $author->ID ) ) ? (int) $author->ID : (int) get_the_author_meta( 'ID' );
if ( $id < 1 ) {
	return;
}
echo esc_html( number_format_i18n( lumovipu_get_views( $id, 'total', array( 'kind' => 'author' ) ) ) );
