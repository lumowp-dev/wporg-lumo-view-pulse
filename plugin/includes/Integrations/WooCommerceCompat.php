<?php
/**
 * WooCommerce compatibility.
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse\Integrations;

defined( 'ABSPATH' ) || exit;

/**
 * HPOS / blocks declare.
 */
class WooCommerceCompat {

	/**
	 * Register.
	 *
	 * @since 1.0.0
	 */
	public static function register(): void {
		add_action( 'before_woocommerce_init', array( __CLASS__, 'declare' ) );
	}

	/**
	 * Feature declarations.
	 *
	 * @since 1.0.0
	 */
	public static function declare(): void {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', LUMOVIPU_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', LUMOVIPU_FILE, true );
		}
	}
}
