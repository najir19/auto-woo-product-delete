<?php
/**
 * Plugin Name:       Auto Woo Product Delete
 * Plugin URI:        https://github.com/najirahamed/auto-woo-product-delete
 * Description:       Delete WooCommerce products safely in batches with rich filters (category/tag include & exclude, status, age, stock, price, image, type, title/SKU contains). Preview & CSV export. Light UI.
 * Version:           1.0.0
 * Requires at least: 6.1
 * Requires PHP:      7.4
 * Requires Plugins:  woocommerce
 * Author:            Najir Ahamed
 * Author URI:        https://najirahamed.com
 * License:           GPLv2 or later
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain:       auto-woo-product-delete
 * Domain Path:       /languages
 */
if ( ! defined( 'ABSPATH' ) ) { exit; }

add_action( 'before_woocommerce_init', function() {
    if ( class_exists( \Automattic\WooCommerce\Utilities\FeaturesUtil::class ) ) {
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'custom_order_tables', __FILE__, true );
        \Automattic\WooCommerce\Utilities\FeaturesUtil::declare_compatibility( 'cart_checkout_blocks', __FILE__, true );
    }
} );

define( 'AWPD_FILE', __FILE__ );
define( 'AWPD_DIR', plugin_dir_path( __FILE__ ) );
define( 'AWPD_URL', plugin_dir_url( __FILE__ ) );
define( 'AWPD_VER', '1.0.0' );

spl_autoload_register( function ( $class ) {
    if ( 0 !== strpos( $class, 'AWPD\\' ) ) { return; }
    $path = AWPD_DIR . 'src/' . str_replace( [ 'AWPD\\', '\\' ], [ '', '/' ], $class ) . '.php';
    if ( file_exists( $path ) ) { require_once $path; }
} );

require_once AWPD_DIR . 'includes/helpers.php';

if ( is_admin() ) {
    new AWPD\Admin\SettingsPage();
}
