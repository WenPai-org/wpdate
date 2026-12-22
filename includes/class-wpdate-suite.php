<?php
/**
 * WenPai ecosystem suite integration for WPDate:
 * - `wenpai_plugin_display` white-label and brand display resolution
 * - `wenpai_site_diagnostics` (and `wenpai_admin_ui_site_diagnostics` alias) for WPCY unified help diagnostics
 * - `wpcy_service_status` (`wpdate` key) for WPCY Services hub live status
 * - `Wenpai_Admin_Shell::register_plugin_links()` for standardized plugins.php action and row meta links
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Suite {

    /**
     * Whether suite hooks have already been registered.
     *
     * @var bool
     */
    private static $initialized = false;

    /**
     * Register all WenPai ecosystem contracts idempotently.
     *
     * @return void
     */
    public static function init(): void {
        if ( self::$initialized ) {
            return;
        }
        self::$initialized = true;

        if ( class_exists( 'WPDate_Telemetry', false ) ) {
            WPDate_Telemetry::init();
            if ( ! WPDate_Telemetry::register_suite() && function_exists( 'add_action' ) ) {
                add_action( 'plugins_loaded', array( 'WPDate_Telemetry', 'register_suite' ), 5 );
            }
        }

        if ( function_exists( 'add_filter' ) ) {
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite display contract.
            add_filter( 'wenpai_plugin_display', array( __CLASS__, 'filter_whitelabel_links' ), 99, 2 );
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite diagnostics contract.
            add_filter( 'wenpai_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ), 20, 1 );
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Compatible alias for suite diagnostics collectors.
            add_filter( 'wenpai_admin_ui_site_diagnostics', array( __CLASS__, 'filter_site_diagnostics' ), 20, 1 );
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai suite service status contract.
            add_filter( 'wpcy_service_status', array( __CLASS__, 'filter_wpcy_service_status' ), 20, 2 );
        }

        if ( function_exists( 'add_action' ) ) {
            add_action( 'admin_init', array( __CLASS__, 'register_plugin_list_links' ) );
        }
    }

    /**
     * Reset initialization state for offline unit testing.
     *
     * @return void
     */
    public static function reset_for_tests(): void {
        self::$initialized = false;
        if ( class_exists( '\WenPai\PluginCore\Ecosystem\SuiteRegistrar' ) ) {
            \WenPai\PluginCore\Ecosystem\SuiteRegistrar::reset_for_tests();
        }
        if ( class_exists( 'WPDate_Telemetry', false ) ) {
            WPDate_Telemetry::reset_for_tests();
        }
    }

    /**
     * Translate helper compatible with offline CLI test environments.
     *
     * @param string $text Raw Chinese string.
     * @return string
     */
    private static function tr( string $text ): string {
        return function_exists( '__' ) ? (string) __( $text, 'wpdate-calendar' ) : $text;
    }

    /**
     * Normalize `wenpai_plugin_display` for `wpdate` when `hide_links` is active so default official links are stripped.
     *
     * @param mixed  $display Display metadata array.
     * @param string $slug    Target plugin slug.
     * @return mixed
     */
    public static function filter_whitelabel_links( $display, $slug = '' ) {
        if ( 'wpdate' !== (string) $slug || ! is_array( $display ) ) {
            return $display;
        }
        $hide_links = ! empty( $display['hide_links'] )
            || ( defined( 'WPCY_WHITELABEL_HIDE_LINKS' ) && (bool) constant( 'WPCY_WHITELABEL_HIDE_LINKS' ) );
        if ( ! $hide_links ) {
            return $display;
        }
        if ( isset( $display['docs_url'] ) && in_array( rtrim( trim( (string) $display['docs_url'] ), '/' ), array( 'https://wpcy.com/document', 'https://wpcy.com/date' ), true ) ) {
            $display['docs_url'] = '';
        }
        if ( isset( $display['homepage_url'] ) && 'https://wpcy.com/date' === rtrim( trim( (string) $display['homepage_url'] ), '/' ) ) {
            $display['homepage_url'] = '';
        }
        if ( isset( $display['feedback_url'] ) && false !== stripos( (string) $display['feedback_url'], 'cyberforums.com' ) ) {
            $display['feedback_url'] = '';
        }
        return $display;
    }

    /**
     * Resolve white-label-aware display metadata via `wenpai_plugin_display`.
     *
     * @return array{brand:string,plugin_name:string,homepage_url:string,docs_url:string,feedback_url:string,hide_links:bool,whitelabel:bool}
     */
    public static function display_meta(): array {
        $version      = defined( 'WPDATE_VERSION' ) ? (string) WPDATE_VERSION : '2.1.1';
        $feedback_url = 'https://meta.cyberforums.com/c/wenpai/2';
        if ( class_exists( 'Wenpai_Admin_Shell', false ) && method_exists( 'Wenpai_Admin_Shell', 'feedback_url' ) ) {
            $built = Wenpai_Admin_Shell::feedback_url(
                array(
                    'category_id'    => 2,
                    'tags'           => array( 'wpdate' ),
                    'plugin_name'    => 'WPDate',
                    'plugin_version' => $version,
                    'slug'           => 'wpdate',
                )
            );
            if ( is_string( $built ) && '' !== $built ) {
                $feedback_url = $built;
            }
        }

        $defaults = array(
            'brand'        => self::tr( '文派日历' ),
            'plugin_name'  => 'WPDate',
            'homepage_url' => 'https://wpcy.com/date',
            'docs_url'     => 'https://wpcy.com/document',
            'feedback_url' => $feedback_url,
            'hide_links'   => false,
            'whitelabel'   => false,
        );

        $filtered = function_exists( 'apply_filters' )
            // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared suite-wide display contract.
            ? apply_filters( 'wenpai_plugin_display', $defaults, 'wpdate' )
            : $defaults;
        if ( ! is_array( $filtered ) ) {
            $filtered = $defaults;
        }
        $merged = array_merge( $defaults, $filtered );

        $hide_links = ! empty( $merged['hide_links'] )
            || ( defined( 'WPCY_WHITELABEL_HIDE_LINKS' ) && (bool) constant( 'WPCY_WHITELABEL_HIDE_LINKS' ) );
        $whitelabel = ! empty( $merged['whitelabel'] ) || $hide_links;

        $docs_url     = is_scalar( $merged['docs_url'] ) ? trim( (string) $merged['docs_url'] ) : '';
        $feedback_out = is_scalar( $merged['feedback_url'] ) ? trim( (string) $merged['feedback_url'] ) : '';
        $homepage_url = is_scalar( $merged['homepage_url'] ) ? trim( (string) $merged['homepage_url'] ) : '';

        if ( $hide_links ) {
            if ( $docs_url === $defaults['docs_url'] ) {
                $docs_url = '';
            }
            if ( $feedback_out === $defaults['feedback_url'] || false !== stripos( $feedback_out, 'cyberforums.com' ) ) {
                $feedback_out = '';
            }
            if ( $homepage_url === $defaults['homepage_url'] ) {
                $homepage_url = '';
            }
        }

        return array(
            'brand'        => is_scalar( $merged['brand'] ) && '' !== trim( (string) $merged['brand'] ) ? trim( (string) $merged['brand'] ) : $defaults['brand'],
            'plugin_name'  => is_scalar( $merged['plugin_name'] ) && '' !== trim( (string) $merged['plugin_name'] ) ? trim( (string) $merged['plugin_name'] ) : $defaults['plugin_name'],
            'homepage_url' => $homepage_url,
            'docs_url'     => $docs_url,
            'feedback_url' => $feedback_out,
            'hide_links'   => $hide_links,
            'whitelabel'   => $whitelabel,
        );
    }

    /**
     * Register standardized WordPress plugins.php action and row meta links.
     *
     * @return void
     */
    public static function register_plugin_list_links(): void {
        if ( ! defined( 'WPDATE_PLUGIN_FILE' ) ) {
            return;
        }
        if ( ! class_exists( 'Wenpai_Admin_Shell', false ) && function_exists( 'wenpai_admin_ui_boot' ) ) {
            wenpai_admin_ui_boot();
        }
        if ( ! class_exists( 'Wenpai_Admin_Shell', false ) || ! method_exists( 'Wenpai_Admin_Shell', 'register_plugin_links' ) ) {
            return;
        }
        $display = self::display_meta();
        Wenpai_Admin_Shell::register_plugin_links(
            WPDATE_PLUGIN_FILE,
            array(
                'slug'         => 'wpdate',
                'menu_slug'    => WPDate_Admin::MENU_SLUG,
                'settings_url' => WPDate_Admin::page_url( 'overview' ),
                'homepage_url' => 'https://wpcy.com/date',
                'docs_url'     => '' !== $display['docs_url'] ? $display['docs_url'] : 'https://wpcy.com/document',
                'support_url'  => '' !== $display['feedback_url'] ? $display['feedback_url'] : 'https://meta.cyberforums.com/c/wenpai/2',
            )
        );
    }

    /**
     * Build local runtime status snapshot without performing outbound HTTP requests.
     *
     * @return array{enable_lunar:bool,region_mode:string,region_label:string,bundled_years:string,source_key:string,source_label:string,summary:string,pill:string,state:string}
     */
    public static function live_status_snapshot(): array {
        $enable_lunar = function_exists( 'get_option' ) ? (bool) get_option( 'wplc_enable_lunar', true ) : true;
        $region_mode  = function_exists( 'get_option' ) ? (string) get_option( 'wpdate_region_mode', 'cn_statutory' ) : 'cn_statutory';
        $region_label = 'lunar_only' === $region_mode
            ? self::tr( '纯农历模式' )
            : self::tr( '大陆法定休班' );

        $ver_summary = function_exists( 'wpdate_services' )
            ? wpdate_services()['sync']->get_version_summary()
            : array();
        $years_arr   = isset( $ver_summary['bundled_years'] ) && is_array( $ver_summary['bundled_years'] )
            ? $ver_summary['bundled_years']
            : array();
        $years_label = ! empty( $years_arr )
            ? implode( ' / ', array_map( 'strval', $years_arr ) )
            : self::tr( '无快照' );

        $raw_source = isset( $ver_summary['last_status']['source'] ) && is_string( $ver_summary['last_status']['source'] )
            ? $ver_summary['last_status']['source']
            : 'bundled';
        if ( 'bundled' === $raw_source && ! empty( $ver_summary['remote_release'] ) ) {
            $raw_source = 'remote_cache';
        }
        $source_label = self::format_source_label( $raw_source );

        $parts = array(
            $enable_lunar ? self::tr( '文章日期增强已开启' ) : self::tr( '文章日期增强未开启' ),
            $region_label,
            sprintf( '%s %s', self::tr( '内置快照' ), $years_label ),
            $source_label,
        );

        return array(
            'enable_lunar'  => $enable_lunar,
            'region_mode'   => $region_mode,
            'region_label'  => $region_label,
            'bundled_years' => $years_label,
            'source_key'    => $raw_source,
            'source_label'  => $source_label,
            'summary'       => implode( ' · ', $parts ),
            'pill'          => $enable_lunar ? self::tr( '运行中' ) : self::tr( '已就绪' ),
            'state'         => 'ok',
        );
    }

    /**
     * Convert internal data source key to station-owner friendly Chinese label.
     *
     * @param string $source Raw source key.
     * @return string
     */
    public static function format_source_label( string $source ): string {
        $map = array(
            'remote_synced'    => self::tr( '远端网关已同步' ),
            'remote_cache'     => self::tr( '远端网关缓存' ),
            'transient_cache'  => self::tr( '远端网关缓存' ),
            'weekday_fallback' => self::tr( '常规周历回退' ),
            'bundled'          => self::tr( '本地内置快照' ),
        );
        return isset( $map[ $source ] ) ? $map[ $source ] : self::tr( '本地内置快照' );
    }

    /**
     * Filter `wenpai_site_diagnostics` (and `wenpai_admin_ui_site_diagnostics`):
     * contributes WPDate version, bundled snapshot years, region mode, data source, and date toggle state.
     *
     * @param mixed $entries Existing diagnostic entries.
     * @return array<int|string, mixed>
     */
    public static function filter_site_diagnostics( $entries ): array {
        if ( ! is_array( $entries ) ) {
            $entries = array();
        }

        $snap    = self::live_status_snapshot();
        $version = defined( 'WPDATE_VERSION' ) ? (string) WPDATE_VERSION : '2.1.1';

        $prior             = isset( $entries['wpdate'] ) && is_array( $entries['wpdate'] ) ? $entries['wpdate'] : array();
        $entries['wpdate'] = array_merge(
            $prior,
            array(
                'slug'        => 'wpdate',
                'label'       => self::tr( '文派日历' ),
                'plugin_name' => 'WPDate',
                'version'     => $version,
                'summary'     => $snap['summary'],
            )
        );

        return $entries;
    }

    /**
     * Filter `wpcy_service_status`: populates `$status['wpdate']` for WPCY Services hub.
     *
     * @param mixed $status   Existing service status map.
     * @param mixed $settings Optional WPCY settings snapshot.
     * @return array<string, mixed>
     */
    public static function filter_wpcy_service_status( $status, $settings = array() ): array {
        unset( $settings );
        if ( ! is_array( $status ) ) {
            $status = array();
        }

        $snap  = self::live_status_snapshot();
        $url   = class_exists( 'Wenpai_Admin_Menu', false )
            ? Wenpai_Admin_Menu::url( WPDate_Admin::MENU_SLUG )
            : WPDate_Admin::page_url( 'overview' );

        $status['wpdate'] = array(
            'summary'      => $snap['summary'],
            'pill'         => $snap['pill'],
            'state'        => $snap['state'],
            'action_label' => self::tr( '打开设置' ),
            'action_url'   => $url,
        );

        return $status;
    }
}
