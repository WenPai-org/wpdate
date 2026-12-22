<?php
/**
 * Deterministic zero-PII fixture catalog for WPDate Demo Pack (DEMO-STD-2026-21).
 *
 * @package WPDate
 * @since   2.1.2
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( 'WPDate_Demo_Catalog', false ) ) {

	/**
	 * Holds tracked option lists and deterministic Chinese-station demo states.
	 */
	final class WPDate_Demo_Catalog {

		/**
		 * Site options tracked in pre-demo backup snapshot.
		 *
		 * @return string[]
		 */
		public static function tracked_site_options(): array {
			return array_merge(
				array_keys( WPDate_Multisite_Store::defaults() ),
				array(
					'wpdate_sync_status',
					WPDate_Multisite_Store::STORE_OPTION,
					WPDate_Telemetry::OPT_IN_OPTION,
				)
			);
		}

		/**
		 * Network site options tracked in pre-demo backup snapshot.
		 *
		 * @return string[]
		 */
		public static function tracked_network_options(): array {
			return array(
				'wenpai_core_hide_subsite_menu_wpdate',
			);
		}

		/**
		 * Build deterministic zero-PII fixture payload for empty, demo, error, or multisite state.
		 *
		 * @param string $state Target state name.
		 * @return array<string, mixed>
		 */
		public static function fixture_for_state( string $state ): array {
			$base = WPDate_Multisite_Store::defaults();

			if ( 'empty' === $state ) {
				return array(
					'site'        => array_merge(
						$base,
						array(
							'wplc_enable_lunar'           => false,
							'wpdate_enable_relative_time' => false,
							'wpdate_custom_overrides'     => '',
						)
					),
					'sync_status' => array(
						'source'       => 'bundled',
						'last_sync_at' => '',
					),
					'stats'       => array(
						'active' => true,
						'state'  => 'empty',
					),
				);
			}

			if ( 'error' === $state ) {
				$notice = function_exists( '__' )
					? (string) __( '演示故障态：远端公共日历网关连接超时，已自动切换至本地内置节假日快照离线运行（无外部请求模拟）。', 'wpdate-calendar' )
					: '演示故障态：远端公共日历网关连接超时，已自动切换至本地内置节假日快照离线运行（无外部请求模拟）。';
				return array(
					'site'        => array_merge(
						$base,
						array(
							'wplc_enable_lunar'       => true,
							'wplc_display_format'     => '%date% (%lunar%)',
							'wpdate_gateway_mode'     => 'primary',
							'wpdate_region_mode'      => 'cn_statutory',
							'wpdate_custom_overrides' => '2027-02-04..2027-02-05 | 春节节前盘点停发 | 休',
						)
					),
					'sync_status' => array(
						'source'       => 'bundled',
						'last_sync_at' => '2026-12-22 08:30:00',
						'last_error'   => 'gateway_timeout_fallback_bundled',
					),
					'stats'       => array(
						'active'       => true,
						'state'        => 'error',
						'notice_level' => 'warn',
						'notice_text'  => $notice,
					),
				);
			}

			if ( 'multisite' === $state ) {
				$site_1 = array_merge(
					$base,
					array(
						'wplc_enable_lunar'           => true,
						'wplc_display_format'         => '%date%（%lunar% %holiday_badge%）',
						'wpdate_enable_relative_time' => true,
						'wpdate_region_mode'          => 'cn_statutory',
						'wpdate_script_variant'       => 'hans',
						'wpdate_custom_overrides'     => '2027-02-03..2027-02-05 | 主站春节仓配提前停发 | 休',
					)
				);
				$site_2 = array_merge(
					$base,
					array(
						'wplc_enable_lunar'           => true,
						'wplc_display_format'         => '%date% · %lunar% %solar_term%',
						'wpdate_enable_relative_time' => false,
						'wpdate_region_mode'          => 'lunar_only',
						'wpdate_script_variant'       => 'hant',
						'wpdate_custom_overrides'     => '',
					)
				);
				return array(
					'site'            => $site_1,
					'blog_2_override' => $site_2,
					'sync_status'     => array(
						'source'       => 'bundled',
						'last_sync_at' => '2026-12-22 09:00:00',
					),
					'stats'           => array(
						'active' => true,
						'state'  => 'multisite',
					),
				);
			}

			return array(
				'site'        => array_merge(
					$base,
					array(
						'wplc_enable_lunar'           => true,
						'wplc_display_format'         => '%date% · %lunar% %solar_term% %holiday_badge%',
						'wpdate_enable_relative_time' => true,
						'wplc_show_lunar_in_admin'    => true,
						'wpdate_region_mode'          => 'cn_statutory',
						'wpdate_gateway_mode'         => 'auto',
						'wpdate_script_variant'       => 'auto',
						'wpdate_work_start'           => '09:00',
						'wpdate_work_end'             => '18:00',
						'wpdate_custom_overrides'     => "2027-02-03..2027-02-05 | 春节仓配提前停发 | 休\n2027-02-14 | 节后值守排班 | 班",
					)
				),
				'sync_status' => array(
					'source'       => 'bundled',
					'last_sync_at' => '2026-12-22 09:00:00',
				),
				'stats'       => array(
					'active' => true,
					'state'  => 'demo',
				),
			);
		}
	}
}
