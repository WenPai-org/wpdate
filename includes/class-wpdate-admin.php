<?php
/**
 * WPDate Admin Settings Controller (wenpai-admin-ui v0.15.0 Shell).
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Admin {

    const MENU_SLUG            = 'wpdate';
    const LEGACY_MENU_SLUG     = 'wpdate-calendar';
    const OPTION_GROUP         = 'wpdate_settings_group';
    const OPTION_GROUP_DISPLAY = 'wpdate_settings_display';
    const OPTION_GROUP_GATEWAY = 'wpdate_settings_gateway';
    const NONCE_ACTION         = 'wpdate_admin_nonce';
    const TABS                 = array( 'overview', 'display', 'gateway', 'developer', 'help' );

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
        if ( class_exists( 'WPDate_Multisite_Store', false ) ) {
            foreach ( array_keys( WPDate_Multisite_Store::defaults() ) as $ms_opt ) {
                add_action(
                    'update_option_' . $ms_opt,
                    static function ( $old_val, $new_val ) use ( $ms_opt ): void {
                        WPDate_Multisite_Store::sync_option_write( $ms_opt, $old_val, $new_val );
                    },
                    10,
                    2
                );
            }
        }
        add_action( 'admin_init', array( $this, 'maybe_redirect_canonical' ), 1 );
        add_action( 'admin_page_access_denied', array( $this, 'maybe_redirect_canonical' ), 1 );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_admin_assets' ) );
        add_action( 'admin_notices', array( $this, 'render_dashboard_greeting' ) );
        add_action( 'wp_ajax_lunar_date_preview', array( $this, 'ajax_preview_date' ) );
        add_action( 'wp_ajax_wpdate_manual_sync', array( $this, 'ajax_manual_sync' ) );
        if ( function_exists( 'add_filter' ) ) {
            add_filter( 'wp_redirect', array( $this, 'filter_options_save_redirect' ), 10, 1 );
        }
    }

    /**
     * Canonical admin URL for a WPDate tab.
     *
     * @param string               $tab   Target tab id.
     * @param array<string, mixed> $extra Extra query args.
     */
    public static function page_url( string $tab = 'overview', array $extra = array() ): string {
        $clean_tab = in_array( $tab, self::TABS, true ) ? $tab : 'overview';
        $query     = 'overview' !== $clean_tab ? array( 'tab' => $clean_tab ) : array();
        foreach ( $extra as $k => $v ) {
            if ( is_string( $k ) && '' !== $k && 'page' !== $k && is_scalar( $v ) ) {
                $query[ $k ] = (string) $v;
            }
        }
        if ( class_exists( 'Wenpai_Admin_Menu', false ) ) {
            return Wenpai_Admin_Menu::url( self::MENU_SLUG, $query );
        }
        return add_query_arg( array_merge( array( 'page' => self::MENU_SLUG ), $query ), admin_url( 'options-general.php' ) );
    }

    public static function page_hook(): string {
        return class_exists( 'Wenpai_Admin_Menu', false )
            ? Wenpai_Admin_Menu::hook( self::MENU_SLUG )
            : 'settings_page_' . self::MENU_SLUG;
    }

    public function add_admin_menu(): void {
        if ( class_exists( 'WPDate_Multisite_Store', false ) && WPDate_Multisite_Store::should_hide_subsite_menu() ) {
            return;
        }
        if ( ! class_exists( 'Wenpai_Admin_Menu', false ) && function_exists( 'wenpai_admin_ui_boot' ) ) {
            wenpai_admin_ui_boot();
        }
        $label = function_exists( '__' ) ? (string) __( '文派日历', 'wpdate-calendar' ) : '文派日历';
        $args  = array(
            'slug'         => self::MENU_SLUG,
            'label'        => $label,
            'title'        => $label,
            'capability'   => 'manage_options',
            'render'       => array( $this, 'render_page' ),
            'legacy_slugs' => array( self::LEGACY_MENU_SLUG ),
        );
        if ( class_exists( 'Wenpai_Admin_Menu', false ) ) {
            Wenpai_Admin_Menu::register( $args );
            return;
        }
        if ( function_exists( 'add_options_page' ) ) {
            add_options_page( $label, $label, 'manage_options', self::MENU_SLUG, array( $this, 'render_page' ) );
        }
    }

    /**
     * Redirect legacy `page=wpdate-calendar` bookmarks and mismatched entry scripts
     * to `Wenpai_Admin_Menu::url('wpdate', ...)`, returning immediately when scripts match.
     */
    public function maybe_redirect_canonical(): void {
        if ( function_exists( 'is_network_admin' ) && is_network_admin() ) {
            return;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only routing check.
        $raw_page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : '';
        if ( self::MENU_SLUG !== $raw_page && self::LEGACY_MENU_SLUG !== $raw_page ) {
            return;
        }
        if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
            return;
        }

        $extra = array();
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- preserving safe read-only query params across canonical 302.
        foreach ( $_GET as $key => $val ) {
            $clean_key = sanitize_key( (string) $key );
            if ( '' !== $clean_key && 'page' !== $clean_key && is_scalar( $val ) ) {
                $extra[ $clean_key ] = sanitize_text_field( (string) wp_unslash( $val ) );
            }
        }
        if ( isset( $extra['tab'] ) && ! in_array( $extra['tab'], self::TABS, true ) ) {
            unset( $extra['tab'] );
        }

        $target_url    = class_exists( 'Wenpai_Admin_Menu', false )
            ? Wenpai_Admin_Menu::url( self::MENU_SLUG, $extra )
            : self::page_url( isset( $extra['tab'] ) ? (string) $extra['tab'] : 'overview', $extra );
        $target_path   = function_exists( 'wp_parse_url' )
            ? (string) wp_parse_url( $target_url, PHP_URL_PATH )
            : (string) parse_url( $target_url, PHP_URL_PATH );
        $target_script = '' !== $target_path ? basename( $target_path ) : '';

        $current_script = '';
        if ( isset( $GLOBALS['pagenow'] ) && is_string( $GLOBALS['pagenow'] ) && '' !== $GLOBALS['pagenow'] ) {
            $current_script = basename( $GLOBALS['pagenow'] );
        } elseif ( isset( $_SERVER['SCRIPT_NAME'] ) && is_string( $_SERVER['SCRIPT_NAME'] ) && '' !== $_SERVER['SCRIPT_NAME'] ) {
            $current_script = basename( sanitize_text_field( (string) wp_unslash( $_SERVER['SCRIPT_NAME'] ) ) );
        }

        $is_legacy     = ( self::LEGACY_MENU_SLUG === $raw_page );
        $entry_scripts = array( 'options-general.php', 'admin' . '.php' );
        if ( ! $is_legacy ) {
            if ( ! in_array( $current_script, $entry_scripts, true ) || '' === $target_script || $current_script === $target_script ) {
                return;
            }
        } elseif ( '' !== $current_script && $current_script === $target_script && self::MENU_SLUG === $raw_page ) {
            return;
        }

        if ( function_exists( 'wp_safe_redirect' ) ) {
            wp_safe_redirect( $target_url, 302 );
            if ( ! defined( 'WPDATE_CLI_TEST' ) || ! WPDATE_CLI_TEST ) {
                exit;
            }
        }
    }

    /**
     * Retain active tab after `options.php` form save.
     *
     * @param string $location Default redirect URL.
     * @return string
     */
    public function filter_options_save_redirect( $location ) {
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress options.php verifies `_wpnonce` before calling wp_redirect.
        $option_page = isset( $_POST['option_page'] ) ? sanitize_key( (string) wp_unslash( $_POST['option_page'] ) ) : '';
        if ( ! in_array( $option_page, array( self::OPTION_GROUP, self::OPTION_GROUP_DISPLAY, self::OPTION_GROUP_GATEWAY ), true ) ) {
            return $location;
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Missing -- WordPress options.php verifies `_wpnonce` before calling wp_redirect.
        $return_tab = isset( $_POST['wpdate_return_tab'] ) ? sanitize_key( (string) wp_unslash( $_POST['wpdate_return_tab'] ) ) : '';
        if ( ! in_array( $return_tab, self::TABS, true ) ) {
            return $location;
        }
        return self::page_url( $return_tab, array( 'settings-updated' => 'true' ) );
    }

    public function enqueue_admin_assets( string $hook ): void {
        if ( 'index.php' === $hook ) {
            if ( ! get_option( 'wplc_show_lunar_in_admin', true ) ) {
                return;
            }
            if ( function_exists( 'wp_register_style' ) && function_exists( 'wp_add_inline_style' ) ) {
                wp_register_style( 'wpdate-dashboard-note', false, array(), WPDATE_VERSION );
                wp_enqueue_style( 'wpdate-dashboard-note' );
                wp_add_inline_style(
                    'wpdate-dashboard-note',
                    '.wpdate-dashboard-note{float:right;padding:5px 10px;margin:0;font-size:12px;line-height:1.6666;color:#646970;font-weight:400;}'
                );
            } else {
                wp_enqueue_style( 'wpdate-admin', WPDATE_PLUGIN_URL . 'assets/css/wpdate-admin.css', array(), WPDATE_VERSION );
            }
            return;
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only screen ownership check.
        $req_page = isset( $_GET['page'] ) ? sanitize_key( (string) wp_unslash( $_GET['page'] ) ) : '';
        $is_own   = ( self::page_hook() === $hook )
            || ( 'settings_page_' . self::MENU_SLUG === $hook )
            || ( class_exists( 'Wenpai_Admin_Menu', false ) && '' !== $req_page && Wenpai_Admin_Menu::owns_page( $req_page ) );
        if ( ! $is_own ) {
            return;
        }

        if ( function_exists( 'wenpai_admin_ui_boot' ) ) {
            wenpai_admin_ui_boot();
        }
        $style_deps  = array();
        $script_deps = array();
        if ( class_exists( 'Wenpai_Admin_Loader', false ) ) {
            Wenpai_Admin_Loader::enqueue( array( 'full' => true, 'body' => 'wpdate-admin' ) );
            $style_deps[]  = Wenpai_Admin_Loader::STYLE_HANDLE;
            $script_deps[] = Wenpai_Admin_Loader::SCRIPT_HANDLE;
        }

        wp_enqueue_style( 'wpdate-admin', WPDATE_PLUGIN_URL . 'assets/css/wpdate-admin.css', $style_deps, WPDATE_VERSION );
        wp_enqueue_script( 'wpdate-admin', WPDATE_PLUGIN_URL . 'assets/js/wpdate-admin.js', $script_deps, WPDATE_VERSION, true );
        wp_localize_script(
            'wpdate-admin',
            'wpdateAdmin',
            array(
                'ajaxUrl'      => admin_url( 'admin-ajax.php' ),
                'nonce'        => wp_create_nonce( self::NONCE_ACTION ),
                'sourceLabels' => array(
                    'bundled'          => WPDate_Suite::format_source_label( 'bundled' ),
                    'remote_synced'    => WPDate_Suite::format_source_label( 'remote_synced' ),
                    'remote_cache'     => WPDate_Suite::format_source_label( 'remote_cache' ),
                    'transient_cache'  => WPDate_Suite::format_source_label( 'transient_cache' ),
                    'weekday_fallback' => WPDate_Suite::format_source_label( 'weekday_fallback' ),
                ),
            )
        );
    }

    public function register_settings(): void {
        $bool_args     = array( 'type' => 'boolean', 'sanitize_callback' => array( $this, 'sanitize_bool' ) );
        $display_specs = array(
            'wplc_enable_lunar'           => array_merge( $bool_args, array( 'default' => true ) ),
            'wpdate_enable_relative_time' => array_merge( $bool_args, array( 'default' => false ) ),
            'wplc_show_lunar_in_admin'    => array_merge( $bool_args, array( 'default' => true ) ),
            'wplc_display_format'         => array( 'type' => 'string', 'sanitize_callback' => 'sanitize_text_field', 'default' => '%date% (%lunar%)' ),
            'wplc_display_items'          => array( 'type' => 'array', 'sanitize_callback' => array( $this, 'sanitize_display_items' ) ),
            'wpdate_script_variant'       => array( 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_script_variant' ), 'default' => 'auto' ),
        );
        $gateway_specs = array(
            'wpdate_region_mode'         => array( 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_region_mode' ), 'default' => 'cn_statutory' ),
            'wpdate_gateway_mode'        => array( 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_gateway_mode' ), 'default' => 'auto' ),
            'wpdate_follow_wpcy_node'    => array( 'type' => 'boolean', 'sanitize_callback' => array( $this, 'sanitize_follow_wpcy_node' ), 'default' => false ),
            'wpdate_work_start'          => array( 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_time_hm' ), 'default' => '09:30' ),
            'wpdate_work_end'            => array( 'type' => 'string', 'sanitize_callback' => array( $this, 'sanitize_work_end' ), 'default' => '17:30' ),
            'wpdate_woo_shipping_notice' => array_merge( $bool_args, array( 'default' => false ) ),
            'wpdate_custom_overrides'    => array( 'type' => 'string', 'sanitize_callback' => array( 'WPDate_Overrides', 'sanitize_rules_text' ), 'default' => '' ),
        );

        foreach ( $display_specs as $opt => $spec ) {
            register_setting( self::OPTION_GROUP_DISPLAY, $opt, $spec );
            register_setting( self::OPTION_GROUP, $opt, $spec );
        }
        foreach ( $gateway_specs as $opt => $spec ) {
            register_setting( self::OPTION_GROUP_GATEWAY, $opt, $spec );
            register_setting( self::OPTION_GROUP, $opt, $spec );
        }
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
            $out[ $k ] = ! empty( $in[ $k ] ) && '0' !== (string) $in[ $k ];
        }
        return $out;
    }

    public function sanitize_gateway_mode( $raw ): string {
        $allowed = array( 'auto', 'primary', 'mirror', 'mirror_only' );
        $val     = is_string( $raw ) ? trim( $raw ) : 'auto';
        return in_array( $val, $allowed, true ) ? $val : 'auto';
    }

    /**
     * Check whether WP-China-Yes is active for S2 unlock gate server-side guards.
     */
    public static function is_wpcy_active(): bool {
        if ( class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'is_required_plugin_active' ) ) {
            return (bool) Wenpai_Admin_UI::is_required_plugin_active( 'wp-china-yes' );
        }
        $active = false;
        if ( function_exists( 'apply_filters' ) ) {
            $active = (bool) apply_filters( 'wenpai_is_wp-china-yes_active', $active, 'wp-china-yes', array() );
            $active = (bool) apply_filters( 'wenpai_is_wp_china_yes_active', $active, 'wp-china-yes', array() );
        }
        return $active;
    }

    /**
     * Sanitize S2-gated option `wpdate_follow_wpcy_node`, preserving stored value when locked.
     *
     * @param mixed $raw Submitted value.
     */
    public function sanitize_follow_wpcy_node( $raw ): bool {
        if ( ! self::is_wpcy_active() ) {
            return (bool) get_option( 'wpdate_follow_wpcy_node', false );
        }
        return $this->sanitize_bool( $raw );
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

    public function sanitize_work_end( $raw ): string {
        $val = is_string( $raw ) ? trim( $raw ) : '';
        if ( preg_match( '/^([01]?\d|2[0-3]):([0-5]\d)$/', $val, $m ) ) {
            return sprintf( '%02d:%02d', (int) $m[1], (int) $m[2] );
        }
        return '17:30';
    }

    public function ajax_preview_date(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => '暂时无法预览日期，请使用管理员账号重试。' ), 403 );
        }

        $format    = isset( $_POST['format'] ) ? sanitize_text_field( wp_unslash( $_POST['format'] ) ) : '%date% (%lunar%)';
        $raw_items = isset( $_POST['display_items'] ) && is_array( $_POST['display_items'] ) ? wp_unslash( $_POST['display_items'] ) : array();
        $items     = $this->sanitize_display_items( $raw_items );
        $now       = new DateTimeImmutable( 'now', new DateTimeZone( 'Asia/Shanghai' ) );
        $ymd       = $now->format( 'Y-m-d' );
        $base_date = date_i18n( (string) get_option( 'date_format', 'Y-m-d' ), $now->getTimestamp() );
        $preview   = $this->frontend->render_template( $base_date, $ymd, $format, $items, $now->getTimestamp() );

        wp_send_json_success( array( 'preview' => $preview, 'date' => $ymd ) );
    }

    public function ajax_manual_sync(): void {
        check_ajax_referer( self::NONCE_ACTION, 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) {
            wp_send_json_error( array( 'message' => '暂时无法刷新日历数据，请使用管理员账号重试。' ), 403 );
        }

        $mode = isset( $_POST['gateway_mode'] ) ? $this->sanitize_gateway_mode( wp_unslash( $_POST['gateway_mode'] ) ) : null;
        if ( null !== $mode ) {
            update_option( 'wpdate_gateway_mode', $mode );
        }
        if ( isset( $_POST['follow_wpcy_node'] ) ) {
            update_option( 'wpdate_follow_wpcy_node', $this->sanitize_follow_wpcy_node( wp_unslash( $_POST['follow_wpcy_node'] ) ) );
        }

        $sync_res = $this->sync->sync_active_years( true, $mode );
        $summary  = $this->sync->get_version_summary();
        wp_send_json_success( array( 'sync' => $sync_res, 'summary' => $summary ) );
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
        if ( function_exists( 'current_user_can' ) && ! current_user_can( 'manage_options' ) ) {
            return;
        }
        if ( ! class_exists( 'Wenpai_Admin_Shell', false ) && function_exists( 'wenpai_admin_ui_boot' ) ) {
            wenpai_admin_ui_boot();
        }

        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only view tab parameter.
        $active_tab = isset( $_GET['tab'] ) ? sanitize_key( (string) wp_unslash( $_GET['tab'] ) ) : 'overview';
        if ( ! in_array( $active_tab, self::TABS, true ) ) {
            $active_tab = 'overview';
        }
        // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- read-only settings-updated flag from options.php.
        $settings_updated = isset( $_GET['settings-updated'] ) && 'true' === sanitize_text_field( (string) wp_unslash( $_GET['settings-updated'] ) );

        $display          = WPDate_Suite::display_meta();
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
        if ( is_string( $raw_items ) && function_exists( 'maybe_unserialize' ) ) {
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
        $summary          = $this->sync->get_version_summary();
        $gateway_mode     = (string) ( $summary['gateway_mode'] ?? 'auto' );
        $follow_wpcy_node = (bool) get_option( 'wpdate_follow_wpcy_node', false );
        $today_info   = wpdate_get_day_info();
        $sample_ymd   = is_array( $today_info ) ? (string) $today_info['date'] : gmdate( 'Y-m-d' );
        $sample_base  = function_exists( 'date_i18n' ) ? date_i18n( (string) get_option( 'date_format', 'Y-m-d' ) ) : $sample_ymd;
        $sample_text  = $this->frontend->render_template( $sample_base, $sample_ymd, $format, $items );
        $rest_base    = function_exists( 'rest_url' )
            ? rtrim( (string) rest_url( 'wpdate/v1' ), '/' )
            : rtrim( (string) home_url( '/wp-json/wpdate/v1' ), '/' );

        require WPDATE_PLUGIN_DIR . 'includes/views/admin-shell.php';
    }
}
