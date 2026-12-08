<?php
/**
 * Plugin Name: Post Views Counter – Lumo View Pulse
 * Plugin URI: https://lumowp.com/lumo-view-pulse/
 * Description: Cache-safe post views counter for posts, pages and products. Badges, popular lists, reports and email digests.
 * Version: 1.16.2
 * Author: Lumo WP Group
 * Author URI: https://lumowp.com
 * Text Domain: lumo-view-pulse
 * Domain Path: /languages
 * Requires at least: 6.3
 * Requires PHP: 7.4
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 *
 * @package LumoViewPulse
 * @since 1.0.0
 */

namespace LumoViewPulse;

defined( 'ABSPATH' ) || exit;

define( 'LUMOVIPU_VERSION', '1.16.2' );
define( 'LUMOVIPU_FILE', __FILE__ );
define( 'LUMOVIPU_PATH', plugin_dir_path( __FILE__ ) );
define( 'LUMOVIPU_URL', plugin_dir_url( __FILE__ ) );
define( 'LUMOVIPU_BASENAME', plugin_basename( __FILE__ ) );
define( 'LUMOVIPU_DB_VERSION', '1.0.0' );

require_once LUMOVIPU_PATH . 'includes/Core/Autoloader.php';

Autoloader::register();

require_once LUMOVIPU_PATH . 'includes/lumovipu-functions.php';

add_action(
	'before_woocommerce_init',
	static function () {
		if ( class_exists( '\\Automattic\\WooCommerce\\Utilities\\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', LUMOVIPU_FILE, true );
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', LUMOVIPU_FILE, true );
		}
	}
);

register_activation_hook( LUMOVIPU_FILE, array( 'LumoViewPulse\\Core\\Activator', 'activate' ) );
register_deactivation_hook( LUMOVIPU_FILE, array( 'LumoViewPulse\\Core\\Deactivator', 'deactivate' ) );

add_action(
	'plugins_loaded',
	static function () {
		\LumoViewPulse\Core\I18n::load();
	},
	1
);

add_action(
	'plugins_loaded',
	static function () {
		$on     = (array) \LumoViewPulse\Core\Settings::get( 'integrations', array() );
		$jet_on = ! isset( $on['jetengine'] ) || ! empty( $on['jetengine'] );
		$tk_on  = ! isset( $on['toolkit'] ) || ! empty( $on['toolkit'] );
		if ( $jet_on && class_exists( 'Jet_Engine' ) ) {
			\LumoViewPulse\Integrations\Order\Module::boot_jetengine();
		}
		if ( $tk_on && ( class_exists( '\LumoProToolkit\Core\PluginManager' ) || defined( 'LUMO_PT_VERSION' ) ) ) {
			\LumoViewPulse\Integrations\Order\Module::boot_toolkit();
		}
	},
	20
);

add_action(
	'plugins_loaded',
	static function () {
		\LumoViewPulse\Display\Widgets::register();
	},
	10
);
add_action(
	'init',
	static function () {
		\LumoViewPulse\Core\PluginManager::instance();
	},
	5
);
