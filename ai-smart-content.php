<?php
/**
 * Plugin Name: AI Smart Content Generator
 * Description: AI-powered automatic SEO content generator for Post, Page and WooCommerce.
 * Version: 1.0.0
 * Author: AI Dev
 * Requires at least: 6.0
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'AI_SMART_CONTENT_VERSION', '1.0.0' );
define( 'AI_SMART_CONTENT_PATH', plugin_dir_path( __FILE__ ) );
define( 'AI_SMART_CONTENT_URL', plugin_dir_url( __FILE__ ) );

require_once AI_SMART_CONTENT_PATH . 'includes/class-plugin.php';

register_activation_hook( __FILE__, [ 'AI_Smart_Content_Plugin', 'activate' ] );
register_deactivation_hook( __FILE__, [ 'AI_Smart_Content_Plugin', 'deactivate' ] );

add_action( 'plugins_loaded', function () {
    AI_Smart_Content_Plugin::instance();
});
