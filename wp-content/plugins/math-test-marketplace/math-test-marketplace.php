<?php
/**
 * Plugin Name:  Math Test Marketplace
 * Plugin URI:   https://example.com
 * Description:  Custom business logic for selling downloadable math tests via Easy Digital Downloads.
 * Version:      1.0.0
 * Author:       Math Test Marketplace
 * License:      GPL-2.0+
 * Text Domain:  math-test-marketplace
 * Requires PHP: 8.3
 * Requires at least: 6.4
 */

defined( 'ABSPATH' ) || exit;

define( 'MTM_VERSION',     '1.0.0' );
define( 'MTM_PLUGIN_FILE', __FILE__ );
define( 'MTM_PLUGIN_DIR',  plugin_dir_path( __FILE__ ) );
define( 'MTM_PLUGIN_URL',  plugin_dir_url( __FILE__ ) );

add_action( 'plugins_loaded', function () {
    if ( ! class_exists( 'Easy_Digital_Downloads' ) ) {
        add_action( 'admin_notices', function () {
            echo '<div class="notice notice-error"><p>'
                . esc_html__( 'Math Test Marketplace requires Easy Digital Downloads to be active.', 'math-test-marketplace' )
                . '</p></div>';
        } );
        return;
    }
    require_once MTM_PLUGIN_DIR . 'includes/class-mtm-loader.php';
    MTM_Loader::instance()->init();
} );

register_activation_hook( __FILE__, function () {
    add_option( 'mtm_default_price', '0.99' );
    add_option( 'mtm_version',       MTM_VERSION );
    flush_rewrite_rules();
} );

register_deactivation_hook( __FILE__, function () {
    flush_rewrite_rules();
} );
