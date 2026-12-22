<?php
/**
 * SuiteRegistrar + D-54 Help Page opt-in UsageBeacon controller for WPDate.
 *
 * Strictly opt-in (default OFF), zero PII, suppressed in white-label mode,
 * and dispatches exclusively via weekly WP-Cron to https://updates.wenpai.net/api/v1/telemetry.
 *
 * @package WPDate
 * @since   2.1.2
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( 'WPDate_Telemetry', false ) ) {

	/**
	 * Coordinates SuiteRegistrar M2 registration and D-54 telemetry opt-in toggle.
	 */
	final class WPDate_Telemetry {

		const SLUG          = 'wpdate';
		const OPT_IN_OPTION = 'wpdate_telemetry_opt_in';
		const ECO_OPTION    = 'wpdate_eco_services';
		const POST_ACTION   = 'wpdate_save_telemetry';
		const NONCE_ACTION  = 'wpdate_telemetry_opt_in';
		const ENDPOINT_URL  = 'https://updates.wenpai.net/api/v1/telemetry';
		const CRON_HOOK     = 'wenpai_core_usage_beacon_wpdate';

		/**
		 * Whether admin_post handler has been registered.
		 *
		 * @var bool
		 */
		private static $initialized = false;

		/**
		 * Register admin_post save handler idempotently.
		 *
		 * @return void
		 */
		public static function init(): void {
			if ( self::$initialized || ! function_exists( 'add_action' ) ) {
				return;
			}
			add_action( 'admin_post_' . self::POST_ACTION, array( __CLASS__, 'handle_post_save' ) );
			self::$initialized = true;
		}

		/**
		 * Reset initialization flag for unit tests.
		 *
		 * @return void
		 */
		public static function reset_for_tests(): void {
			self::$initialized = false;
		}

		/**
		 * Check whether site admin explicitly opted into anonymous telemetry (default false).
		 *
		 * @return bool
		 */
		public static function is_opted_in(): bool {
			$val = function_exists( 'get_option' ) ? get_option( self::OPT_IN_OPTION, false ) : false;
			if ( is_bool( $val ) ) {
				return $val;
			}
			if ( is_int( $val ) ) {
				return 1 === $val;
			}
			if ( is_string( $val ) ) {
				return in_array( strtolower( trim( $val ) ), array( '1', 'true', 'yes', 'on' ), true );
			}
			return false;
		}

		/**
		 * Persist opt-in preference (autoload = false) and reconcile UsageBeacon weekly cron.
		 *
		 * @param bool $enabled Desired opt-in state.
		 * @return bool
		 */
		public static function eco_guard() {
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\EcoServiceGuard' ) ) {
				return null;
			}
			return new \WenPai\PluginCore\Ecosystem\EcoServiceGuard(
				self::SLUG,
				array( 'telemetry_usage' ),
				array( 'option_key' => self::ECO_OPTION )
			);
		}

		public static function set_opt_in( bool $enabled ): bool {
			if ( function_exists( 'update_option' ) ) {
				update_option( self::OPT_IN_OPTION, $enabled ? 1 : 0, false );
			}
			$guard = self::eco_guard();
			if ( null !== $guard ) {
				$guard->set_service_enabled( 'telemetry_usage', $enabled );
			}
			if ( class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
				$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon( self::SLUG );
				if ( null !== $beacon ) {
					$beacon->register_cron();
				}
			}
			return true;
		}

		/**
		 * Register WPDate with WenPai\PluginCore\Ecosystem\SuiteRegistrar (multisite_profile: M2).
		 *
		 * @return bool
		 */
		public static function register_suite(): bool {
			if ( ! class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
				return false;
			}
			$label = function_exists( '__' ) ? (string) __( '文派日历', 'wpdate-calendar' ) : '文派日历';
			\WenPai\PluginCore\Ecosystem\SuiteRegistrar::register(
				array(
					'slug'              => self::SLUG,
					'name'              => $label,
					'plugin_name'       => 'WPDate',
					'version'           => defined( 'WPDATE_VERSION' ) ? (string) WPDATE_VERSION : '2.1.1',
					'homepage_url'      => 'https://wpcy.com/date',
					'docs_url'          => 'https://wpcy.com/document',
					'support_url'       => 'https://meta.cyberforums.com/c/wenpai/2',
					'multisite_profile' => 'M2',
					'store'             => class_exists( 'WPDate_Multisite_Store', false ) ? WPDate_Multisite_Store::store() : null,
					'diagnostics'       => array( __CLASS__, 'diagnostics_payload' ),
					'status'            => array( __CLASS__, 'suite_status_payload' ),
					'telemetry'         => self::beacon_spec(),
				)
			);
			return true;
		}

		/**
		 * Build secret-free diagnostic payload for SuiteRegistrar.
		 *
		 * @return array<string, mixed>
		 */
		public static function diagnostics_payload(): array {
			$snap = WPDate_Suite::live_status_snapshot();
			return array(
				'version' => defined( 'WPDATE_VERSION' ) ? (string) WPDATE_VERSION : '2.1.1',
				'health'  => isset( $snap['state'] ) ? (string) $snap['state'] : 'ok',
				'summary' => isset( $snap['summary'] ) ? (string) $snap['summary'] : '',
				'details' => array(
					'enable_lunar'  => (bool) $snap['enable_lunar'],
					'region_mode'   => (string) $snap['region_mode'],
					'bundled_years' => (string) $snap['bundled_years'],
					'source_key'    => (string) $snap['source_key'],
				),
			);
		}

		/**
		 * Build SuiteRegistrar service status payload.
		 *
		 * @return array<string, string>
		 */
		public static function suite_status_payload(): array {
			$snap   = WPDate_Suite::live_status_snapshot();
			$url    = class_exists( 'Wenpai_Admin_Menu', false )
				? Wenpai_Admin_Menu::url( WPDate_Admin::MENU_SLUG )
				: WPDate_Admin::page_url( 'overview' );
			$action = function_exists( '__' ) ? (string) __( '打开设置', 'wpdate-calendar' ) : '打开设置';
			return array(
				'status'       => isset( $snap['state'] ) ? (string) $snap['state'] : 'ok',
				'summary'      => isset( $snap['summary'] ) ? (string) $snap['summary'] : '',
				'action_label' => $action,
				'action_url'   => $url,
			);
		}

		/**
		 * Build UsageBeacon configuration spec.
		 *
		 * @return array<string, mixed>
		 */
		public static function beacon_spec(): array {
			$spec = array(
				'endpoint'          => self::ENDPOINT_URL,
				'opt_in_option'     => self::OPT_IN_OPTION,
				'features_callback' => array( __CLASS__, 'enabled_features' ),
			);
			$guard = self::eco_guard();
			if ( null !== $guard ) {
				$spec['eco_guard'] = $guard;
			}
			return $spec;
		}

		/**
		 * Return strictly zero-PII list of active feature slugs.
		 *
		 * @return string[]
		 */
		public static function enabled_features(): array {
			$features = array();
			if ( (bool) WPDate_Multisite_Store::get_option( 'wplc_enable_lunar', true ) ) {
				$features[] = 'lunar_date';
			}
			if ( (bool) WPDate_Multisite_Store::get_option( 'wpdate_enable_relative_time', false ) ) {
				$features[] = 'relative_time';
			}
			$region     = (string) WPDate_Multisite_Store::get_option( 'wpdate_region_mode', 'cn_statutory' );
			$features[] = 'lunar_only' === $region ? 'region_lunar_only' : 'region_cn_statutory';
			if ( '' !== trim( (string) WPDate_Multisite_Store::get_option( 'wpdate_custom_overrides', '' ) ) ) {
				$features[] = 'custom_overrides';
			}
			if ( function_exists( 'is_multisite' ) && is_multisite() ) {
				$features[] = 'multisite_m2';
			}
			return $features;
		}

		/**
		 * Build D-54 help_page() telemetry_opt_in configuration array.
		 *
		 * @param array<string, mixed> $display Resolved plugin display metadata.
		 * @return array<string, mixed>
		 */
		public static function help_page_config( array $display ): array {
			$action_url = function_exists( 'admin_url' ) ? admin_url( 'admin-post.php' ) : 'admin-post.php';
			$nonce      = function_exists( 'wp_create_nonce' ) ? wp_create_nonce( self::NONCE_ACTION ) : '';

			return array(
				'enabled'        => self::is_opted_in(),
				'option_name'    => self::OPT_IN_OPTION,
				'action_url'     => $action_url,
				'ajax_action'    => self::POST_ACTION,
				'nonce'          => $nonce,
				'nonce_name'     => '_wpnonce',
				'endpoint_label' => 'updates.wenpai.net',
				'whitelabel'     => ! empty( $display['whitelabel'] ),
				'hide_links'     => ! empty( $display['hide_links'] ),
			);
		}

		/**
		 * Handle POST submission from the Help page telemetry opt-in card.
		 *
		 * @return void
		 */
		public static function handle_post_save(): void {
			if ( ! function_exists( 'current_user_can' ) || ! current_user_can( 'manage_options' ) ) {
				if ( function_exists( 'wp_die' ) ) {
					$msg = function_exists( 'esc_html__' ) ? esc_html__( '您没有足够权限修改此设置。', 'wpdate-calendar' ) : '权限不足';
					wp_die( $msg );
				}
				return;
			}

			check_admin_referer( self::NONCE_ACTION );

			$raw     = isset( $_POST[ self::OPT_IN_OPTION ] ) ? sanitize_text_field( wp_unslash( (string) $_POST[ self::OPT_IN_OPTION ] ) ) : '0';
			$enabled = in_array( strtolower( trim( $raw ) ), array( '1', 'true', 'yes', 'on' ), true );
			self::set_opt_in( $enabled );

			$target = WPDate_Admin::page_url( 'help', array( 'settings-updated' => 'true' ) );
			if ( function_exists( 'wp_safe_redirect' ) ) {
				wp_safe_redirect( $target );
				if ( ! defined( 'WPDATE_CLI_TEST' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
					exit;
				}
			}
		}
	}
}
