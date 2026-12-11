<?php
/**
 * WPDate Clean Uninstall Handler.
 *
 * Removes transients, sync metadata, and scheduled cron jobs cleanly.
 *
 * @package WPDate
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
    exit;
}

$wpdate_options = array(
    'wplc_enable_lunar',
    'wplc_display_format',
    'wplc_display_items',
    'wplc_show_festivals',
    'wplc_show_solar_terms',
    'wplc_enable_solar_festival',
    'wplc_show_lunar_in_admin',
    'wpdate_enable_relative_time',
    'wpdate_gateway_mode',
    'wpdate_work_start',
    'wpdate_work_end',
    'wpdate_sync_status',
);

foreach ( $wpdate_options as $opt ) {
    delete_option( $opt );
}

delete_transient( 'wpdate_remote_meta' );
foreach ( range( 2024, 2032 ) as $yr ) {
    delete_transient( 'wpdate_cn_year_' . $yr );
    delete_option( 'wpdate_cn_backup_' . $yr );
}

wp_clear_scheduled_hook( 'wpdate_daily_calendar_sync' );
