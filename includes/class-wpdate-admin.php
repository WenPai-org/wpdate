<?php
/**
 * WPDate Lightweight Settings Page Controller (Wenpai Clean UI Standard).
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Admin {

    const MENU_SLUG    = 'wpdate-calendar';
    const OPTION_GROUP = 'wpdate_settings_group';
    const NONCE_ACTION = 'wpdate_admin_nonce';

    /** @var WPDate_Sync */
    private $sync;

    /** @var WPDate_Frontend */
    private $frontend;

    public function __construct( WPDate_Sync $sync, WPDate_Frontend $frontend ) {
        $this->sync     = $sync;
        $this->frontend = $frontend;
    }

    public function register_hooks(): void {
        if ( ! function_exists( 'add_action' ) ) {
            return;
        }
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_notices', array( $this, 'render_dashboard_greeting' ) );
        add_action( 'wp_ajax_lunar_date_preview', array( $this, 'ajax_preview_date' ) );
        add_action( 'wp_ajax_wpdate_manual_sync', array( $this, 'ajax_manual_sync' ) );
    }

    public function add_admin_menu(): void {
        add_options_page(
            '文派日历设置',
            '文派日历',
            'manage_options',
            self::MENU_SLUG,
            array( $this, 'render_page' )
        );
    }

    public function enqueue_admin_assets( string $hook ): void {
        if ( 'index.php' === $hook && get_option( 'wplc_show_lunar_in_admin', true ) ) {
            wp_enqueue_style(
                'wpdate-admin',
                WPDATE_PLUGIN_URL . 'assets/css/wpdate-admin.css',
                array(),
                WPDATE_VERSION
            );
            return;
        }

        if ( 'settings_page_' . self::MENU_SLUG !== $hook ) {
            return;
        }

        wp_enqueue_style(
            'wpdate-admin',
            WPDATE_PLUGIN_URL . 'assets/css/wpdate-admin.css',
            array(),
            WPDATE_VERSION
        );

        wp_enqueue_script(
            'wpdate-admin',
            WPDATE_PLUGIN_URL . 'assets/js/wpdate-admin.js',
            array(),
            WPDATE_VERSION,
            true
        );

        wp_localize_script(
            'wpdate-admin',
            'wpdateAdmin',
            array(
                'ajaxUrl' => admin_url( 'admin-ajax.php' ),
                'nonce'   => wp_create_nonce( self::NONCE_ACTION ),
            )
        );
    }

    public function register_settings(): void {
        $bool_args = array(
            'type'              => 'boolean',
            'sanitize_callback' => array( $this, 'sanitize_bool' ),
        );

        register_setting( self::OPTION_GROUP, 'wplc_enable_lunar', array_merge( $bool_args, array( 'default' => true ) ) );
        register_setting( self::OPTION_GROUP, 'wpdate_enable_relative_time', array_merge( $bool_args, array( 'default' => false ) ) );
        register_setting( self::OPTION_GROUP, 'wplc_show_lunar_in_admin', array_merge( $bool_args, array( 'default' => true ) ) );
        register_setting( self::OPTION_GROUP, 'wpdate_woo_shipping_notice', array_merge( $bool_args, array( 'default' => false ) ) );

        register_setting(
            self::OPTION_GROUP,
            'wplc_display_format',
            array(
                'type'              => 'string',
                'sanitize_callback' => 'sanitize_text_field',
                'default'           => '%date% (%lunar%)',
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wplc_display_items',
            array(
                'type'              => 'array',
                'sanitize_callback' => array( $this, 'sanitize_display_items' ),
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wpdate_gateway_mode',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_gateway_mode' ),
                'default'           => 'auto',
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wpdate_region_mode',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_region_mode' ),
                'default'           => 'cn_statutory',
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wpdate_script_variant',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_script_variant' ),
                'default'           => 'auto',
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wpdate_custom_overrides',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( 'WPDate_Overrides', 'sanitize_rules_text' ),
                'default'           => '',
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wpdate_work_start',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_time_hm' ),
                'default'           => '09:30',
            )
        );
        register_setting(
            self::OPTION_GROUP,
            'wpdate_work_end',
            array(
                'type'              => 'string',
                'sanitize_callback' => array( $this, 'sanitize_time_hm' ),
                'default'           => '17:30',
            )
        );
    }

    public function sanitize_bool( $val ): bool {
        return ! empty( $val ) && '0' !== (string) $val;
    }

    /**
     * @param mixed $raw
     * @return array<string, bool>
     */
    public function sanitize_display_items( $raw ): array {
        $keys = array( 'year', 'month', 'day', 'zodiac', 'lunar_festival', 'solar_festival', 'solar_term' );
        $in   = is_array( $raw ) ? $raw : array();
        $out  = array();
        foreach ( $keys as $k ) {
            $out[ $k ] = ! empty( $in[ $k ] );
        }
        return $out;
    }

    public function sanitize_gateway_mode( $raw ): string {
        $allowed = array( 'auto', 'primary', 'mirror', 'mirror_only' );
        $val     = is_string( $raw ) ? trim( $raw ) : 'auto';
        return in_array( $val, $allowed, true ) ? $val : 'auto';
    }

    public function sanitize_region_mode( $raw ): string {
        return ( is_string( $raw ) && 'lunar_only' === trim( $raw ) ) ? 'lunar_only' : 'cn_statutory';
    }

    public function sanitize_script_variant( $raw ): string {
        $allowed = array( 'auto', 'hans', 'hant' );
        $val     = is_string( $raw ) ? trim( $raw ) : 'auto';
        return in_array( $val, $allowed, true ) ? $val : 'auto';
    }

    public function sanitize_time_hm( $raw ): string {
        $val = is_string( $raw ) ? trim( $raw ) : '';
        if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $val, $m ) ) {
            return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
        }
        return '09:30';
    }

    public function ajax_preview_date(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => '权限不足。' ), 403 );
        }

        $format    = isset( $_POST['format'] ) ? sanitize_text_field( wp_unslash( $_POST['format'] ) ) : '%date% (%lunar%)';
        $raw_items = isset( $_POST['display_items'] ) && is_array( $_POST['display_items'] )
            ? wp_unslash( $_POST['display_items'] )
            : array();
        $items     = $this->sanitize_display_items( $raw_items );

        $tz        = new DateTimeZone( 'Asia/Shanghai' );
        $now       = new DateTimeImmutable( 'now', $tz );
        $ymd       = $now->format( 'Y-m-d' );
        $base_date = date_i18n( (string) get_option( 'date_format', 'Y-m-d' ), $now->getTimestamp() );
        $preview   = $this->frontend->render_template( $base_date, $ymd, $format, $items, $now->getTimestamp() );

        wp_send_json_success(
            array(
                'preview' => $preview,
                'date'    => $ymd,
            )
        );
    }

    public function ajax_manual_sync(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => '权限不足。' ), 403 );
        }

        $mode = isset( $_POST['gateway_mode'] )
            ? $this->sanitize_gateway_mode( wp_unslash( $_POST['gateway_mode'] ) )
            : null;
        if ( null !== $mode ) {
            update_option( 'wpdate_gateway_mode', $mode );
        }

        $sync_res = $this->sync->sync_active_years( true, $mode );
        $summary  = $this->sync->get_version_summary();

        wp_send_json_success(
            array(
                'sync'    => $sync_res,
                'summary' => $summary,
            )
        );
    }

    public function render_dashboard_greeting(): void {
        if ( ! get_option( 'wplc_show_lunar_in_admin', true ) || ! function_exists( 'get_current_screen' ) ) {
            return;
        }
        $screen = get_current_screen();
        if ( ! $screen || 'dashboard' !== $screen->id ) {
            return;
        }
        $info = wpdate_get_day_info();
        if ( null === $info || empty( $info['lunar'] ) ) {
            return;
        }
        $lunar = $info['lunar'];
        $label = $lunar['full_cn'];
        if ( '' !== $lunar['solar_term'] ) {
            $label .= ' · ' . $lunar['solar_term'];
        }
        if ( '' !== $info['holiday_name'] ) {
            $label .= ' · ' . $info['holiday_name'] . ( $info['is_workday_override'] ? '（补班）' : '（休假）' );
        }
        echo '<div id="lunar-date-admin" class="wpdate-dashboard-note">' . esc_html( $label ) . '</div>';
    }

    public function render_page(): void {
        if ( ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $active_tab   = isset( $_GET['tab'] ) ? sanitize_key( wp_unslash( $_GET['tab'] ) ) : 'display';
        $allowed_tabs = array( 'display', 'gateway', 'developer' );
        if ( ! in_array( $active_tab, $allowed_tabs, true ) ) {
            $active_tab = 'display';
        }

        $enable_lunar     = (bool) get_option( 'wplc_enable_lunar', true );
        $enable_rel       = (bool) get_option( 'wpdate_enable_relative_time', false );
        $admin_greet      = (bool) get_option( 'wplc_show_lunar_in_admin', true );
        $format           = (string) get_option( 'wplc_display_format', '%date% (%lunar%)' );
        $region_mode      = (string) get_option( 'wpdate_region_mode', 'cn_statutory' );
        $script_variant   = (string) get_option( 'wpdate_script_variant', 'auto' );
        $custom_overrides = (string) get_option( 'wpdate_custom_overrides', '' );
        $woo_notice       = (bool) get_option( 'wpdate_woo_shipping_notice', false );
        $has_woo          = class_exists( 'WooCommerce' );

        $raw_items = get_option( 'wplc_display_items', array() );
        if ( is_string( $raw_items ) ) {
            $raw_items = maybe_unserialize( $raw_items );
        }
        $items = array_merge(
            array(
                'year'           => true,
                'month'          => true,
                'day'            => true,
                'zodiac'         => false,
                'lunar_festival' => true,
                'solar_festival' => true,
                'solar_term'     => true,
            ),
            is_array( $raw_items ) ? $raw_items : array()
        );

        $work_start   = (string) get_option( 'wpdate_work_start', '09:30' );
        $work_end     = (string) get_option( 'wpdate_work_end', '17:30' );
        $summary      = $this->sync->get_version_summary();
        $gateway_mode = $summary['gateway_mode'];
        $today_info   = wpdate_get_day_info();
        $sample_ymd   = is_array( $today_info ) ? $today_info['date'] : gmdate( 'Y-m-d' );
        $sample_base  = date_i18n( (string) get_option( 'date_format', 'Y-m-d' ) );
        $sample_text  = $this->frontend->render_template( $sample_base, $sample_ymd, $format, $items );
        $rest_base    = function_exists( 'rest_url' ) ? rest_url( 'wpdate/v1' ) : home_url( '/wp-json/wpdate/v1' );

        require WPDATE_PLUGIN_DIR . 'includes/views/admin-settings.php';
    }
}
