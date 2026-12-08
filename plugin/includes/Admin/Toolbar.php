<?php
/**
 * Admin toolbar views.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Admin;

use LumoViewPulse\Core\Settings;

defined( 'ABSPATH' ) || exit;

/**
 * Front and admin bar count.
 */
class Toolbar {

	/**
	 * Register.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		if ( ! Settings::get( 'toolbar', true ) ) {
			return;
		}
		add_action( 'admin_bar_menu', array( __CLASS__, 'item' ), 90 );
	}

	/**
	 * Add node.
	 *
	 * @since 1.0.0
	 *
	 * @param \WP_Admin_Bar $bar Bar.
	 */
	public static function item( $bar ): void {
		if ( ! $bar instanceof \WP_Admin_Bar || ! is_singular() ) {
			return;
		}
		$id = (int) get_queried_object_id();
		if ( $id < 1 ) {
			return;
		}
		$total = lumovipu_get_views( $id, 'total' );
		$bar->add_node(
			array(
				'id'    => 'lumovipu-toolbar',
				'title' => sprintf(
					/* translators: %s: view count */
					esc_html__( 'Views: %s', 'lumo-view-pulse' ),
					esc_html( number_format_i18n( $total ) )
				),
				'href'  => admin_url( 'admin.php?page=lumo-view-pulse' ),
			)
		);
	}
}
