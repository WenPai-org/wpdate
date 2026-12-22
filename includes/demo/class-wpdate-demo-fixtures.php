<?php
/**
 * Standard Demo-Data Fixture Pack engine for WPDate (DEMO-STD-2026-21).
 *
 * Enforces production environment refusal unless --allow-prod is passed,
 * captures an idempotent pre-demo snapshot in _wpdate_demo_backup, seeds
 * synthetic zero-PII Chinese-station data with zero external HTTP calls,
 * and restores exact prior state with zero _wpdate_demo_* residue on reset.
 *
 * @package WPDate
 * @since   2.1.2
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) && ! defined( 'WENPAI_CORE_UNIT_TEST' ) ) {
	exit;
}

if ( ! class_exists( 'WPDate_Demo_Fixtures', false ) ) {

	/**
	 * Manages deterministic seed, reset, and status operations for WPDate demo states.
	 */
	final class WPDate_Demo_Fixtures {

		const BACKUP_OPTION  = '_wpdate_demo_backup';
		const STATE_OPTION   = '_wpdate_demo_state';
		const STATS_OPTION   = '_wpdate_demo_stats';
		const MISSING_MARKER = '__wpdate_demo_opt_missing__';
		const ALLOWED_STATES = array( 'empty', 'demo', 'error', 'multisite' );

		/**
		 * Seed a deterministic demo state (`empty`|`demo`|`error`|`multisite`).
		 *
		 * @param string $state      Target state name.
		 * @param bool   $allow_prod Explicitly permit seeding in production environment.
		 * @return array<string, mixed>|\WP_Error
		 */
		public static function seed( string $state = 'demo', bool $allow_prod = false ) {
			$guard = self::check_environment_guard( $allow_prod );
			if ( null !== $guard ) {
				return $guard;
			}

			$clean_state = strtolower( trim( $state ) );
			if ( ! in_array( $clean_state, self::ALLOWED_STATES, true ) ) {
				return new \WP_Error(
					'wpdate_demo_invalid_state',
					sprintf( '不支持的演示状态：%s（可选：empty, demo, error, multisite）。', $clean_state )
				);
			}

			self::ensure_backup_snapshot( 'multisite' === $clean_state );

			$fixture = WPDate_Demo_Catalog::fixture_for_state( $clean_state );
			$site    = isset( $fixture['site'] ) && is_array( $fixture['site'] ) ? $fixture['site'] : array();
			foreach ( $site as $k => $v ) {
				update_option( $k, $v );
			}
			update_option( WPDate_Multisite_Store::STORE_OPTION, $site, false );

			if ( isset( $fixture['sync_status'] ) && is_array( $fixture['sync_status'] ) ) {
				update_option( 'wpdate_sync_status', $fixture['sync_status'], false );
			}

			if ( 'multisite' === $clean_state ) {
				self::apply_multisite_fixture( $fixture );
			}

			update_option(
				self::STATE_OPTION,
				array(
					'state'     => $clean_state,
					'seeded_at' => gmdate( 'c' ),
				),
				false
			);
			update_option(
				self::STATS_OPTION,
				isset( $fixture['stats'] ) && is_array( $fixture['stats'] ) ? $fixture['stats'] : array( 'active' => true, 'state' => $clean_state ),
				false
			);

			WPDate_Multisite_Store::reset_for_tests();
			return self::status();
		}

		/**
		 * Restore exact pre-demo options and delete all _wpdate_demo_* keys.
		 *
		 * @param bool $allow_prod Explicitly permit reset in production environment.
		 * @return array<string, mixed>|\WP_Error
		 */
		public static function reset( bool $allow_prod = false ) {
			$guard = self::check_environment_guard( $allow_prod );
			if ( null !== $guard ) {
				return $guard;
			}

			$backup = get_option( self::BACKUP_OPTION, self::MISSING_MARKER );
			if ( is_array( $backup ) ) {
				if ( isset( $backup['site'] ) && is_array( $backup['site'] ) ) {
					self::restore_option_map( $backup['site'], false );
				}
				if ( isset( $backup['network'] ) && is_array( $backup['network'] ) && function_exists( 'update_site_option' ) ) {
					self::restore_option_map( $backup['network'], true );
				}
				if ( isset( $backup['blog_2'] ) && is_array( $backup['blog_2'] ) && self::has_blog( 2 ) ) {
					switch_to_blog( 2 );
					try {
						self::restore_option_map( $backup['blog_2'], false );
					} finally {
						restore_current_blog();
					}
				}
			}

			$demo_keys = array( self::BACKUP_OPTION, self::STATE_OPTION, self::STATS_OPTION );
			foreach ( $demo_keys as $dk ) {
				delete_option( $dk );
			}
			if ( self::has_blog( 2 ) ) {
				switch_to_blog( 2 );
				try {
					foreach ( $demo_keys as $dk ) {
						delete_option( $dk );
					}
				} finally {
					restore_current_blog();
				}
			}

			WPDate_Multisite_Store::reset_for_tests();
			return self::status();
		}

		/**
		 * Return read-only status of the demo fixture pack.
		 *
		 * @return array{active: bool, state: string, has_backup: bool, environment: string, is_multisite: bool, seeded_at: string}
		 */
		public static function status(): array {
			$meta       = get_option( self::STATE_OPTION, self::MISSING_MARKER );
			$backup     = get_option( self::BACKUP_OPTION, self::MISSING_MARKER );
			$has_meta   = is_array( $meta ) && ! empty( $meta['state'] );
			$has_backup = is_array( $backup );
			$env        = function_exists( 'wp_get_environment_type' ) ? (string) wp_get_environment_type() : 'local';

			return array(
				'active'       => $has_meta,
				'state'        => $has_meta ? (string) $meta['state'] : 'none',
				'has_backup'   => $has_backup,
				'environment'  => $env,
				'is_multisite' => function_exists( 'is_multisite' ) && is_multisite(),
				'seeded_at'    => $has_meta && isset( $meta['seeded_at'] ) ? (string) $meta['seeded_at'] : '',
			);
		}

		/**
		 * Return optional controlled diagnostic notice when error demo state is active.
		 *
		 * @return array{level: string, text: string}|null
		 */
		public static function active_notice(): ?array {
			$demo = function_exists( 'get_option' ) ? get_option( self::STATS_OPTION, false ) : false;
			if ( ! is_array( $demo ) || empty( $demo['notice_text'] ) ) {
				return null;
			}
			return array(
				'level' => ! empty( $demo['notice_level'] ) ? (string) $demo['notice_level'] : 'warn',
				'text'  => (string) $demo['notice_text'],
			);
		}

		/**
		 * Block seeding or resetting on production environments unless --allow-prod is true.
		 *
		 * @param bool $allow_prod Whether production override flag was passed.
		 * @return \WP_Error|null
		 */
		private static function check_environment_guard( bool $allow_prod ): ?\WP_Error {
			$env = function_exists( 'wp_get_environment_type' ) ? (string) wp_get_environment_type() : 'local';
			if ( 'production' === $env && ! $allow_prod ) {
				return new \WP_Error(
					'wpdate_demo_prod_blocked',
					'检测到当前站点为生产环境（production），已拒绝写入演示数据；如确认操作请显式传入 --allow-prod。'
				);
			}
			return null;
		}

		/**
		 * Capture initial pre-demo snapshot once without ever overwriting an existing backup.
		 *
		 * @param bool $include_network Whether to also snapshot network and blog 2 options.
		 * @return void
		 */
		private static function ensure_backup_snapshot( bool $include_network ): void {
			if ( is_array( get_option( self::BACKUP_OPTION, self::MISSING_MARKER ) ) ) {
				return;
			}
			$snapshot = array(
				'captured_at' => gmdate( 'c' ),
				'site'        => self::capture_option_map( WPDate_Demo_Catalog::tracked_site_options(), false ),
			);
			$is_ms    = function_exists( 'is_multisite' ) && is_multisite();
			if ( ( $is_ms || $include_network ) && function_exists( 'get_site_option' ) ) {
				$snapshot['network'] = self::capture_option_map( WPDate_Demo_Catalog::tracked_network_options(), true );
			}
			if ( self::has_blog( 2 ) ) {
				switch_to_blog( 2 );
				try {
					$snapshot['blog_2'] = self::capture_option_map( WPDate_Demo_Catalog::tracked_site_options(), false );
				} finally {
					restore_current_blog();
				}
			}
			update_option( self::BACKUP_OPTION, $snapshot, false );
		}

		/**
		 * Capture existence and exact values for tracked option keys.
		 *
		 * @param string[] $keys       Option keys.
		 * @param bool     $is_network True for site_option.
		 * @return array<string, array{exists: bool, value: mixed}>
		 */
		private static function capture_option_map( array $keys, bool $is_network ): array {
			$map = array();
			foreach ( $keys as $key ) {
				$val         = $is_network ? get_site_option( $key, self::MISSING_MARKER ) : get_option( $key, self::MISSING_MARKER );
				$map[ $key ] = array(
					'exists' => self::MISSING_MARKER !== $val,
					'value'  => self::MISSING_MARKER !== $val ? $val : null,
				);
			}
			return $map;
		}

		/**
		 * Restore option map exactly, deleting keys that did not exist prior to seeding.
		 *
		 * @param array<string, array{exists: bool, value: mixed}> $map        Snapshot map.
		 * @param bool                                             $is_network True for site_option.
		 * @return void
		 */
		private static function restore_option_map( array $map, bool $is_network ): void {
			foreach ( $map as $key => $entry ) {
				if ( ! empty( $entry['exists'] ) ) {
					$is_network ? update_site_option( $key, $entry['value'] ) : update_option( $key, $entry['value'] );
				} elseif ( $is_network && function_exists( 'delete_site_option' ) ) {
					delete_site_option( $key );
				} else {
					delete_option( $key );
				}
			}
		}

		/**
		 * Seed blog 2 independent site-scoped configuration for multisite M2 verification.
		 *
		 * @param array<string, mixed> $fixture Fixture definition.
		 * @return void
		 */
		private static function apply_multisite_fixture( array $fixture ): void {
			if ( function_exists( 'update_site_option' ) ) {
				update_site_option( 'wenpai_core_hide_subsite_menu_wpdate', false );
			}
			$override = isset( $fixture['blog_2_override'] ) && is_array( $fixture['blog_2_override'] ) ? $fixture['blog_2_override'] : array();
			if ( self::has_blog( 2 ) && ! empty( $override ) ) {
				switch_to_blog( 2 );
				try {
					foreach ( $override as $k => $v ) {
						update_option( $k, $v );
					}
					update_option( WPDate_Multisite_Store::STORE_OPTION, $override, false );
				} finally {
					restore_current_blog();
				}
			}
		}

		/**
		 * Check whether a target multisite blog exists.
		 *
		 * @param int $blog_id Target blog ID.
		 * @return bool
		 */
		private static function has_blog( int $blog_id ): bool {
			return function_exists( 'is_multisite' ) && is_multisite() && function_exists( 'get_site' )
				&& function_exists( 'switch_to_blog' ) && function_exists( 'restore_current_blog' ) && (bool) get_site( $blog_id );
		}
	}
}
