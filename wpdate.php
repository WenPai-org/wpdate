<?php
/**
 * Plugin Name: 文派日历
 * Plugin URI: https://wpcy.com/date
 * Description: 文派日历（WPDate）：为 WordPress 提供中国农历、二十四节气、相对时间美化、前台日历挂件与国务院法定节假日及调休补班计算服务。
 * Version: 2.1.1
 * Requires at least: 6.2
 * Requires PHP: 7.4
 * Author: 文派开源
 * Author URI: https://wpcy.com
 * Update URI: https://updates.wenpai.net
 * License: GPL v2 or later
 * Text Domain: wpdate-calendar
 * Domain Path: /languages
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

define( 'WPDATE_VERSION', '2.1.1' );
define( 'WPLC_VERSION', '2.1.1' );
if ( ! defined( 'WPDATE_PLUGIN_FILE' ) ) {
    define( 'WPDATE_PLUGIN_FILE', __FILE__ );
}

if ( ! defined( 'WPDATE_PLUGIN_DIR' ) ) {
    define(
        'WPDATE_PLUGIN_DIR',
        function_exists( 'plugin_dir_path' ) ? plugin_dir_path( __FILE__ ) : rtrim( __DIR__, '/\\' ) . '/'
    );
}
if ( ! defined( 'WPLC_PLUGIN_DIR' ) ) {
    define( 'WPLC_PLUGIN_DIR', WPDATE_PLUGIN_DIR );
}
if ( ! defined( 'WPDATE_PLUGIN_URL' ) ) {
    define(
        'WPDATE_PLUGIN_URL',
        function_exists( 'plugin_dir_url' ) ? plugin_dir_url( __FILE__ ) : ''
    );
}
if ( ! defined( 'WPLC_PLUGIN_URL' ) ) {
    define( 'WPLC_PLUGIN_URL', WPDATE_PLUGIN_URL );
}

if ( is_readable( WPDATE_PLUGIN_DIR . 'lib/wenpai-admin-ui/php/load.php' ) ) {
    require_once WPDATE_PLUGIN_DIR . 'lib/wenpai-admin-ui/php/load.php';
}
if ( is_readable( WPDATE_PLUGIN_DIR . 'lib/wenpai-admin-ui/core/load.php' ) ) {
    require_once WPDATE_PLUGIN_DIR . 'lib/wenpai-admin-ui/core/load.php';
}

require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-i18n.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-overrides.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-lunar.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-holiday-store.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-sync.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-calculator.php';
require_once WPDATE_PLUGIN_DIR . 'includes/functions-wpdate.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-rest.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-frontend.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-widgets.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-wp-widgets.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-multisite-store.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-telemetry.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-admin.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-suite.php';
require_once WPDATE_PLUGIN_DIR . 'includes/demo/class-wpdate-demo-catalog.php';
require_once WPDATE_PLUGIN_DIR . 'includes/demo/class-wpdate-demo-fixtures.php';
require_once WPDATE_PLUGIN_DIR . 'includes/demo/class-wpdate-demo-cli.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-updater.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-wpdate-abilities.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-lunar-converter.php';
require_once WPDATE_PLUGIN_DIR . 'includes/class-lunar-calendar.php';

WPDate_Suite::init();
WPDate_Abilities::init();

if ( defined( 'WP_CLI' ) && WP_CLI && class_exists( 'WP_CLI' ) ) {
    WP_CLI::add_command( 'wpdate demo', 'WPDate_Demo_CLI' );
}

if ( function_exists( 'add_action' ) ) {
    add_action( 'plugins_loaded', array( 'WPDate_Updater', 'boot' ), 20 );
} elseif ( function_exists( 'plugin_basename' ) ) {
    new WPDate_Updater( plugin_basename( __FILE__ ), WPDATE_VERSION );
}

/**
 * Boot WPDate services and WordPress hooks.
 */
function wpdate_lunar_calendar_init() {
    return WPDate_Lunar_Calendar::get_instance();
}

/**
 * Plugin activation: initialize default options & daily calendar sync cron.
 */
function wpdate_lunar_calendar_activate(): void {
    if ( function_exists( 'add_option' ) ) {
        add_option( 'wplc_enable_lunar', true );
        add_option( 'wplc_display_format', '%date% (%lunar%)' );
        add_option( 'wplc_show_lunar_in_admin', true );
        add_option( 'wpdate_enable_relative_time', false );
        add_option( 'wpdate_gateway_mode', 'auto' );
        add_option( 'wpdate_region_mode', 'cn_statutory' );
        add_option( 'wpdate_script_variant', 'auto' );
        add_option( 'wpdate_custom_overrides', '' );
        add_option( 'wpdate_woo_shipping_notice', false );
        add_option( 'wpdate_work_start', '09:30' );
        add_option( 'wpdate_work_end', '17:30' );
    }

    if ( function_exists( 'wp_next_scheduled' ) && function_exists( 'wp_schedule_event' ) ) {
        if ( ! wp_next_scheduled( WPDate_Sync::CRON_HOOK ) ) {
            wp_schedule_event( time() + 300, 'daily', WPDate_Sync::CRON_HOOK );
        }
    }

    if ( function_exists( 'flush_rewrite_rules' ) ) {
        flush_rewrite_rules();
    }
}

/**
 * Plugin deactivation: clear transients via standard WP API & unschedule cron.
 */
function wpdate_lunar_calendar_deactivate(): void {
    if ( function_exists( 'delete_transient' ) ) {
        delete_transient( WPDate_Sync::META_TRANSIENT );
        foreach ( range( 2024, 2032 ) as $yr ) {
            delete_transient( WPDate_Holiday_Store::TRANSIENT_PREFIX . $yr );
        }
    }

    if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
        wp_clear_scheduled_hook( WPDate_Sync::CRON_HOOK );
        wp_clear_scheduled_hook( WPDate_Telemetry::CRON_HOOK );
    }

    if ( function_exists( 'flush_rewrite_rules' ) ) {
        flush_rewrite_rules();
    }
}

if ( function_exists( 'register_activation_hook' ) ) {
    register_activation_hook( __FILE__, 'wpdate_lunar_calendar_activate' );
    register_deactivation_hook( __FILE__, 'wpdate_lunar_calendar_deactivate' );
}

if ( function_exists( 'add_action' ) ) {
    add_action(
        'plugins_loaded',
        static function (): void {
            if ( function_exists( 'load_plugin_textdomain' ) ) {
                load_plugin_textdomain(
                    'wpdate-calendar',
                    false,
                    dirname( plugin_basename( __FILE__ ) ) . '/languages/'
                );
            }
        }
    );

    add_action(
        'plugins_loaded',
        static function (): void {
            if ( function_exists( 'is_multisite' ) && is_multisite() ) {
                WPDate_Multisite_Store::register_cleanup_hook();
            }
        },
        9
    );
    add_action( 'plugins_loaded', 'wpdate_lunar_calendar_init' );
    add_action(
        WPDate_Sync::CRON_HOOK,
        static function (): void {
            wpdate_sync_holidays( null, true );
        }
    );
}
