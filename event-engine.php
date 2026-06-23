<?php
/**
 * Plugin Name: Event Engine
 * Plugin URI:  https://github.com/polingje-a11y/event-engine
 * Description: Display event listings from Google Sheets in a modern, responsive grid design.
 * Version:     1.0.04
 * Author:      Jeremy Poling
 * Author URI:  https://jeremypoling.com
 * License:     GPL-2.0+
 * Text Domain: event-engine
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'EVENT_ENGINE_VERSION', '1.0.04' );
define( 'EVENT_ENGINE_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'EVENT_ENGINE_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
// Always bust CSS/JS cache when files change
define( 'EVENT_ENGINE_CSS_VER', filemtime( EVENT_ENGINE_PLUGIN_DIR . 'public/css/event-engine-public.css' ) );
define( 'EVENT_ENGINE_JS_VER',  filemtime( EVENT_ENGINE_PLUGIN_DIR . 'public/js/event-engine-public.js' ) );

// GitHub Auto-Updater (Plugin Update Checker by Yahnis Elsts)
$ee_puc = EVENT_ENGINE_PLUGIN_DIR . 'includes/lib/plugin-update-checker/plugin-update-checker.php';
if ( file_exists( $ee_puc ) ) {
    require_once $ee_puc;
    $ee_updater = YahnisElsts\PluginUpdateChecker\v5\PucFactory::buildUpdateChecker(
        'https://github.com/polingje-a11y/event-engine/',
        __FILE__,
        'event-engine'
    );
    $ee_updater->getVcsApi()->enableReleaseAssets();
}

// Load includes
require_once EVENT_ENGINE_PLUGIN_DIR . 'includes/class-event-engine-settings.php';
require_once EVENT_ENGINE_PLUGIN_DIR . 'includes/class-event-engine-google-sheets.php';
require_once EVENT_ENGINE_PLUGIN_DIR . 'includes/class-event-engine-shortcode.php';

// Admin
if ( is_admin() ) {
    require_once EVENT_ENGINE_PLUGIN_DIR . 'admin/class-event-engine-admin.php';
    new Event_Engine_Admin();
}

// Init shortcode
add_action( 'init', function () {
    $shortcode = new Event_Engine_Shortcode();
    $shortcode->register();
} );

// Enqueue public assets
add_action( 'wp_enqueue_scripts', function () {
    // Swiper 11 — slider & carousel library
    wp_register_style(
        'swiper',
        'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
        [],
        '11'
    );
    wp_register_script(
        'swiper',
        'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
        [],
        '11',
        true
    );

    wp_register_style(
        'event-engine-public',
        EVENT_ENGINE_PLUGIN_URL . 'public/css/event-engine-public.css',
        [ 'swiper' ],
        EVENT_ENGINE_CSS_VER
    );
    wp_register_script(
        'event-engine-public',
        EVENT_ENGINE_PLUGIN_URL . 'public/js/event-engine-public.js',
        [ 'swiper' ],
        EVENT_ENGINE_JS_VER,
        true
    );
} );

// Activation hook
register_activation_hook( __FILE__, function () {
    if ( ! get_option( 'event_engine_settings' ) ) {
        add_option( 'event_engine_settings', [
            'api_key'    => '',
            'sheet_id'   => '',
            'sheet_name' => '',
            'range'      => 'A1:Z1000',
        ] );
    }
} );
require_once EVENT_ENGINE_PLUGIN_DIR . 'includes/class-event-engine-settings.php';
require_once EVENT_ENGINE_PLUGIN_DIR . 'includes/class-event-engine-google-sheets.php';
require_once EVENT_ENGINE_PLUGIN_DIR . 'includes/class-event-engine-shortcode.php';

// Admin
if ( is_admin() ) {
    require_once EVENT_ENGINE_PLUGIN_DIR . 'admin/class-event-engine-admin.php';
    new Event_Engine_Admin();
}

// Init shortcode
add_action( 'init', function () {
    $shortcode = new Event_Engine_Shortcode();
    $shortcode->register();
} );

// Enqueue public assets
add_action( 'wp_enqueue_scripts', function () {
    // Swiper 11 — slider & carousel library
    wp_register_style(
        'swiper',
        'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css',
        [],
        '11'
    );
    wp_register_script(
        'swiper',
        'https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js',
        [],
        '11',
        true
    );

    wp_register_style(
        'event-engine-public',
        EVENT_ENGINE_PLUGIN_URL . 'public/css/event-engine-public.css',
        [ 'swiper' ],
        EVENT_ENGINE_CSS_VER
    );
    wp_register_script(
        'event-engine-public',
        EVENT_ENGINE_PLUGIN_URL . 'public/js/event-engine-public.js',
        [ 'swiper' ],
        EVENT_ENGINE_JS_VER,
        true
    );
} );

// Activation hook
register_activation_hook( __FILE__, function () {
    if ( ! get_option( 'event_engine_settings' ) ) {
        add_option( 'event_engine_settings', [
            'api_key'    => '',
            'sheet_id'   => '',
            'sheet_name' => '',
            'range'      => 'A1:Z1000',
        ] );
    }
} );
