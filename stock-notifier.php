<?php
/**
 * Plugin Name:          Stock Notifier for WooCommerce
 * Description:          "Notify me when available" form for out-of-stock products, with automatic email alerts sent in the background.
 * Version:              1.0.0
 * Requires at least:    6.0
 * Requires PHP:         7.4
 * Requires Plugins:     woocommerce
 * WC requires at least: 7.0
 * Author:               Nastaran Azizi
 * Author URI:           https://github.com/Nastaran74
 * License:              GPL-2.0-or-later
 * Text Domain:          stock-notifier
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

define( 'SN_VERSION', '1.0.0' );
define( 'SN_PATH', plugin_dir_path( __FILE__ ) );
define( 'SN_URL', plugin_dir_url( __FILE__ ) );

require_once SN_PATH . 'includes/class-sn-repository.php';
require_once SN_PATH . 'includes/class-sn-form.php';
require_once SN_PATH . 'includes/class-sn-notifier.php';
require_once SN_PATH . 'includes/class-sn-admin.php';
require_once SN_PATH . 'includes/class-sn-rest.php';

register_activation_hook( __FILE__, array( 'SN_Repository', 'install' ) );
register_deactivation_hook( __FILE__, array( 'SN_Notifier', 'clear_scheduled' ) );

// Declare compatibility with WooCommerce High-Performance Order Storage.
add_action(
	'before_woocommerce_init',
	function () {
		if ( class_exists( '\Automattic\WooCommerce\Utilities\FeaturesUtil' ) ) {
			\Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
		}
	}
);

add_action(
	'plugins_loaded',
	function () {
		if ( ! class_exists( 'WooCommerce' ) ) {
			add_action(
				'admin_notices',
				function () {
					echo '<div class="notice notice-error"><p>' . esc_html__( 'Stock Notifier به افزونه‌ی WooCommerce نیاز دارد.', 'stock-notifier' ) . '</p></div>';
				}
			);
			return;
		}

		SN_Repository::maybe_upgrade();
		new SN_Form();
		new SN_Notifier();
		new SN_Admin();
		new SN_Rest();
	}
);
