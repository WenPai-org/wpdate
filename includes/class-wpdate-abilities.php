<?php
/**
 * WordPress 6.9+ Core Abilities registration for WPDate.
 *
 * Exposes a single read-only diagnostic ability (`wpdate/status`) gated by
 * `manage_options` and returning non-secret configuration flags only.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

if ( ! class_exists( 'WPDate_Abilities', false ) ) {

    class WPDate_Abilities {

        const CATEGORY       = 'wpdate';
        const ABILITY_STATUS = 'wpdate/status';

        /**
         * Hook WordPress 6.9+ Abilities API initialization actions.
         */
        public static function init(): void {
            if ( ! function_exists( 'add_action' ) ) {
                return;
            }
            add_action( 'wp_abilities_api_categories_init', array( __CLASS__, 'register_category' ) );
            add_action( 'wp_abilities_api_init', array( __CLASS__, 'register_abilities' ), 20 );
        }

        /**
         * Register `wpdate` ability category.
         */
        public static function register_category(): void {
            if ( ! function_exists( 'wp_register_ability_category' ) ) {
                return;
            }
            if ( function_exists( 'wp_has_ability_category' ) && wp_has_ability_category( self::CATEGORY ) ) {
                return;
            }
            wp_register_ability_category(
                self::CATEGORY,
                array(
                    'label'       => function_exists( '__' ) ? __( '文派日历', 'wpdate-calendar' ) : '文派日历',
                    'description' => function_exists( '__' ) ? __( '文派日历农历、节假日同步与运行状态只读诊断工具。', 'wpdate-calendar' ) : '文派日历农历、节假日同步与运行状态只读诊断工具。',
                )
            );
        }

        /**
         * Register read-only `wpdate/status` ability.
         */
        public static function register_abilities(): void {
            if ( ! function_exists( 'wp_register_ability' ) ) {
                return;
            }
            if ( function_exists( 'wp_has_ability' ) && wp_has_ability( self::ABILITY_STATUS ) ) {
                return;
            }
            wp_register_ability(
                self::ABILITY_STATUS,
                array(
                    'label'               => function_exists( '__' ) ? __( '文派日历状态诊断', 'wpdate-calendar' ) : '文派日历状态诊断',
                    'description'         => '返回文派日历版本号、双核套件版本、农历显示与节假日网关模式等非敏感配置状态。只读，不返回任何凭据。',
                    'category'            => self::CATEGORY,
                    'input_schema'        => array(
                        'type'                 => 'object',
                        'properties'           => array(),
                        'additionalProperties' => false,
                    ),
                    'output_schema'       => array(
                        'type'                 => 'object',
                        'additionalProperties' => true,
                    ),
                    'permission_callback' => array( __CLASS__, 'check_permission' ),
                    'execute_callback'    => array( __CLASS__, 'execute_status' ),
                    'meta'                => array(
                        'public'       => true,
                        'show_in_rest' => true,
                        'annotations'  => array(
                            'readonly'    => true,
                            'destructive' => false,
                            'idempotent'  => true,
                        ),
                    ),
                )
            );
        }

        /**
         * Enforce administrator capability check.
         */
        public static function check_permission(): bool {
            return function_exists( 'current_user_can' ) && current_user_can( 'manage_options' );
        }

        /**
         * Return non-secret WPDate status snapshot.
         *
         * @param mixed $input Optional input (unused).
         * @return array<string, mixed>
         */
        public static function execute_status( $input = null ): array {
            unset( $input );

            $get = static function ( string $key, $default ) {
                return function_exists( 'get_option' ) ? get_option( $key, $default ) : $default;
            };

            $kit_info  = function_exists( 'wenpai_admin_ui_info' ) ? wenpai_admin_ui_info() : array();
            $core_info = function_exists( 'wenpai_plugin_core_info' ) ? wenpai_plugin_core_info() : array();

            return array(
                'plugin'                 => 'wpdate',
                'version'                => defined( 'WPDATE_VERSION' ) ? (string) WPDATE_VERSION : '',
                'active'                 => true,
                'kit_version'            => isset( $kit_info['version'] ) ? (string) $kit_info['version'] : '',
                'core_version'           => isset( $core_info['version'] ) ? (string) $core_info['version'] : '',
                'updater_via_plugincore' => class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ),
                'lunar_enabled'          => (bool) $get( 'wplc_enable_lunar', true ),
                'lunar_in_admin'         => (bool) $get( 'wplc_show_lunar_in_admin', true ),
                'relative_time_enabled'  => (bool) $get( 'wpdate_enable_relative_time', false ),
                'gateway_mode'           => (string) $get( 'wpdate_gateway_mode', 'auto' ),
                'region_mode'            => (string) $get( 'wpdate_region_mode', 'cn_statutory' ),
                'script_variant'         => (string) $get( 'wpdate_script_variant', 'auto' ),
                'woo_shipping_notice'    => (bool) $get( 'wpdate_woo_shipping_notice', false ),
                'work_start'             => (string) $get( 'wpdate_work_start', '09:30' ),
                'work_end'               => (string) $get( 'wpdate_work_end', '17:30' ),
            );
        }
    }
}
