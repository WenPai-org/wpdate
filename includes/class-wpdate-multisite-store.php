<?php
/**
 * Multisite M2 site-scoped option store and cleanup bridge for WPDate (MULTISITE-STD-2026-20).
 *
 * Keeps 100% backward compatibility with individual wplc_* / wpdate_* site options
 * while wiring WenPai\PluginCore\Storage\MultisiteOptionStore (MODE_SITE_ONLY),
 * blog_id-isolated cache directories, subsite menu visibility, and wp_delete_site cleanup.
 *
 * @package WPDate
 * @since   2.1.2
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( 'WPDate_Multisite_Store', false ) ) {

	/**
	 * Manages M2 site-scoped MultisiteOptionStore integration for WPDate.
	 */
	final class WPDate_Multisite_Store {

		const SLUG         = 'wpdate';
		const STORE_OPTION = 'wpdate_ms_store';

		/**
		 * Cached MultisiteOptionStore instance per blog_id.
		 *
		 * @var array<int, object>
		 */
		private static $stores = array();

		/**
		 * Whether wp_delete_site cleanup hook has been registered.
		 *
		 * @var bool
		 */
		private static $cleanup_registered = false;

		/**
		 * Reset cached store instances for unit tests.
		 *
		 * @return void
		 */
		public static function reset_for_tests(): void {
			self::$stores             = array();
			self::$cleanup_registered = false;
		}

		/**
		 * Canonical site-scoped option defaults for WPDate.
		 *
		 * @return array<string, mixed>
		 */
		public static function defaults(): array {
			return array(
				'wplc_enable_lunar'           => true,
				'wplc_display_format'         => '%date% (%lunar%)',
				'wplc_display_items'          => array(
					'year'           => true,
					'month'          => true,
					'day'            => true,
					'zodiac'         => false,
					'lunar_festival' => true,
					'solar_festival' => true,
					'solar_term'     => true,
				),
				'wplc_show_lunar_in_admin'    => true,
				'wpdate_enable_relative_time' => false,
				'wpdate_gateway_mode'         => 'auto',
				'wpdate_region_mode'          => 'cn_statutory',
				'wpdate_script_variant'       => 'auto',
				'wpdate_custom_overrides'     => '',
				'wpdate_woo_shipping_notice'  => false,
				'wpdate_work_start'           => '09:30',
				'wpdate_work_end'             => '17:30',
			);
		}

		/**
		 * Return the M2 site-scoped MultisiteOptionStore instance when PluginCore is loaded.
		 *
		 * @return \WenPai\PluginCore\Storage\MultisiteOptionStore|null
		 */
		public static function store() {
			if ( ! class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
				return null;
			}
			$blog_id = function_exists( 'get_current_blog_id' ) ? max( 1, (int) get_current_blog_id() ) : 1;
			if ( ! isset( self::$stores[ $blog_id ] ) ) {
				self::$stores[ $blog_id ] = new \WenPai\PluginCore\Storage\MultisiteOptionStore(
					self::SLUG,
					self::STORE_OPTION,
					\WenPai\PluginCore\Storage\MultisiteOptionStore::MODE_SITE_ONLY,
					array(
						'defaults' => self::defaults(),
						'autoload' => false,
					)
				);
			}
			return self::$stores[ $blog_id ];
		}

		/**
		 * Read effective site option value, preferring individual WP option then M2 store fallback.
		 *
		 * @param string $key     Option key.
		 * @param mixed  $default Fallback default.
		 * @return mixed
		 */
		public static function get_option( string $key, $default = null ) {
			$sentinel = '__wpdate_ms_missing__';
			if ( function_exists( 'get_option' ) ) {
				$val = get_option( $key, $sentinel );
				if ( $sentinel !== $val ) {
					return $val;
				}
			}
			$store = self::store();
			if ( null !== $store ) {
				$raw = $store->read_raw( false );
				if ( array_key_exists( $key, $raw ) ) {
					return $raw[ $key ];
				}
			}
			$defaults = self::defaults();
			return null !== $default ? $default : ( $defaults[ $key ] ?? null );
		}

		/**
		 * Persist site settings into both MultisiteOptionStore and individual WPDate options.
		 *
		 * @param array<string, mixed> $values Key => value map.
		 * @return bool|\WP_Error
		 */
		public static function save_site_values( array $values ) {
			$allowed = self::defaults();
			$clean   = array_intersect_key( $values, $allowed );
			if ( array() === $clean ) {
				return true;
			}
			$store = self::store();
			if ( null !== $store ) {
				$res = $store->save( $clean, false );
				if ( function_exists( 'is_wp_error' ) && is_wp_error( $res ) ) {
					return $res;
				}
			}
			if ( function_exists( 'update_option' ) ) {
				foreach ( $clean as $k => $v ) {
					update_option( $k, $v );
				}
			}
			return true;
		}

		/**
		 * Mirror an individual WPDate option update into MultisiteOptionStore.
		 *
		 * @param string $option    Option key.
		 * @param mixed  $old_value Previous value.
		 * @param mixed  $value     New value.
		 * @return void
		 */
		public static function sync_option_write( string $option, $old_value, $value ): void {
			unset( $old_value );
			if ( ! array_key_exists( $option, self::defaults() ) ) {
				return;
			}
			$store = self::store();
			if ( null === $store ) {
				return;
			}
			$current            = $store->read_raw( false );
			$current[ $option ] = $value;
			if ( function_exists( 'update_option' ) ) {
				update_option( self::STORE_OPTION, $current, false );
			}
		}

		/**
		 * Whether subsite menu should be hidden for the current user under Multisite policy.
		 *
		 * @return bool
		 */
		public static function should_hide_subsite_menu(): bool {
			$store = self::store();
			return null !== $store && $store->should_hide_subsite_menu();
		}

		/**
		 * Return blog_id-scoped cache directory for WPDate.
		 *
		 * @param int|null $blog_id Optional explicit blog ID.
		 * @return string
		 */
		public static function scoped_cache_dir( ?int $blog_id = null ): string {
			if ( class_exists( '\WenPai\PluginCore\Storage\MultisiteOptionStore' ) ) {
				return \WenPai\PluginCore\Storage\MultisiteOptionStore::scoped_cache_dir( self::SLUG, false, $blog_id );
			}
			$resolved = null !== $blog_id && $blog_id > 0 ? $blog_id : 1;
			return rtrim( sys_get_temp_dir(), '/\\' ) . '/wp-content/cache/wenpai/wpdate/site-' . $resolved . '/';
		}

		/**
		 * Register wp_delete_site hook to purge deleted subsite options, crons, transients, and cache dir.
		 *
		 * @return void
		 */
		public static function register_cleanup_hook(): void {
			if ( self::$cleanup_registered ) {
				return;
			}
			$store = self::store();
			if ( null === $store ) {
				return;
			}
			$store->register_site_delete_cleanup( array( __CLASS__, 'cleanup_deleted_blog' ) );
			self::$cleanup_registered = true;
		}

		/**
		 * Purge all WPDate per-blog options, backup snapshots, transients, and crons on site deletion.
		 *
		 * @param int $blog_id Deleted subsite ID.
		 * @return void
		 */
		public static function cleanup_deleted_blog( int $blog_id ): void {
			if ( $blog_id <= 0 ) {
				return;
			}
			$extra_keys = array_merge(
				array_keys( self::defaults() ),
				array(
					'wpdate_sync_status',
					'wpdate_telemetry_opt_in',
					'wpdate_eco_services',
					'_wpdate_demo_backup',
					'_wpdate_demo_state',
					'_wpdate_demo_stats',
				)
			);
			foreach ( range( 2024, 2032 ) as $yr ) {
				$extra_keys[] = 'wpdate_cn_backup_' . $yr;
			}

			$store = self::store();
			if ( null !== $store ) {
				$store->cleanup_deleted_site( $blog_id, $extra_keys );
			}

			if ( function_exists( 'switch_to_blog' ) && function_exists( 'restore_current_blog' ) ) {
				switch_to_blog( $blog_id );
				try {
					if ( function_exists( 'delete_transient' ) ) {
						delete_transient( 'wpdate_remote_meta' );
						foreach ( range( 2024, 2032 ) as $yr ) {
							delete_transient( 'wpdate_cn_year_' . $yr );
						}
					}
					if ( function_exists( 'wp_clear_scheduled_hook' ) ) {
						wp_clear_scheduled_hook( 'wpdate_daily_calendar_sync' );
						wp_clear_scheduled_hook( 'wenpai_core_usage_beacon_wpdate' );
					}
				} finally {
					restore_current_blog();
				}
			}
		}

		/**
		 * Render compact M2 site-isolation scope banner inside Multisite admin screens.
		 *
		 * @return void
		 */
		public static function render_scope_banner(): void {
			if ( ! ( function_exists( 'is_multisite' ) && is_multisite() ) ) {
				return;
			}
			if ( ! class_exists( 'Wenpai_Admin_UI', false ) || ! method_exists( 'Wenpai_Admin_UI', 'multisite_scope_banner' ) ) {
				return;
			}
			$title = function_exists( '__' ) ? (string) __( '文派多站点：当前子站独立配置', 'wpdate-calendar' ) : '文派多站点：当前子站独立配置';
			$desc  = function_exists( '__' ) ? (string) __( '当前子站的历法显示模板、法定休班地域与特例规则按站点独立隔离，修改仅对本子站生效。', 'wpdate-calendar' ) : '当前子站的历法显示模板、法定休班地域与特例规则按站点独立隔离，修改仅对本子站生效。';
			Wenpai_Admin_UI::multisite_scope_banner(
				array(
					'scope' => 'site',
					'title' => $title,
					'desc'  => $desc,
				)
			);
		}
	}
}
