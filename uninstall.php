<?php
/**
 * WPDate Clean Uninstall Handler.
 *
 * Removes plugin options, yearly holiday snapshots, transients, updater caches,
 * and scheduled cron jobs cleanly across single-site and Multisite installations.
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
	'wpdate_region_mode',
	'wpdate_script_variant',
	'wpdate_custom_overrides',
	'wpdate_woo_shipping_notice',
	'wpdate_work_start',
	'wpdate_work_end',
	'wpdate_sync_status',
	'wpdate_ms_store',
	'wpdate_telemetry_opt_in',
	'wpdate_eco_services',
	'_wpdate_demo_backup',
	'_wpdate_demo_state',
	'_wpdate_demo_stats',
);

if ( ! function_exists( 'wpdate_uninstall_current_site' ) ) {
	/**
	 * Remove WPDate options, transients, and scheduled cron hooks on the active site.
	 *
	 * @param string[] $option_keys Plugin option keys to delete.
	 * @return void
	 */
	function wpdate_uninstall_current_site( array $option_keys ) {
		if ( function_exists( 'delete_option' ) ) {
			foreach ( $option_keys as $opt ) {
				delete_option( $opt );
			}
		}

		if ( function_exists( 'delete_transient' ) ) {
			delete_transient( 'wpdate_remote_meta' );
		}

		foreach ( range( 2024, 2032 ) as $yr ) {
			if ( function_exists( 'delete_transient' ) ) {
				delete_transient( 'wpdate_cn_year_' . $yr );
			}
			if ( function_exists( 'delete_option' ) ) {
				delete_option( 'wpdate_cn_backup_' . $yr );
			}
		}

		if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
			wp_clear_scheduled_hook( 'wpdate_daily_calendar_sync' );
			wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wpdate' );
		}
	}
}

wpdate_uninstall_current_site( $wpdate_options );

if ( function_exists( 'delete_site_option' ) ) {
	foreach ( $wpdate_options as $wpdate_site_opt ) {
		delete_site_option( $wpdate_site_opt );
	}
	delete_site_option( 'wenpai_core_hide_subsite_menu_wpdate' );
}

if (
	function_exists( 'is_multisite' )
	&& is_multisite()
	&& function_exists( 'get_sites' )
	&& function_exists( 'switch_to_blog' )
	&& function_exists( 'restore_current_blog' )
) {
	$wpdate_site_ids = get_sites(
		array(
			'fields' => 'ids',
			'number' => 200,
		)
	);
	if ( is_array( $wpdate_site_ids ) ) {
		foreach ( $wpdate_site_ids as $wpdate_site_id ) {
			switch_to_blog( (int) $wpdate_site_id );
			try {
				wpdate_uninstall_current_site( $wpdate_options );
			} finally {
				restore_current_blog();
			}
		}
	}
}

if ( function_exists( 'delete_site_transient' ) ) {
	$wpdate_plugin_hash = md5( 'wpdate/wpdate.php' );
	delete_site_transient( 'wenpai_upd_neg_' . $wpdate_plugin_hash );
	delete_site_transient( 'wenpai_upd_inf_' . $wpdate_plugin_hash );
}
