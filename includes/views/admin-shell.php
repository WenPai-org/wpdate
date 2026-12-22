<?php
/**
 * WPDate Admin Shell Wrapper (wenpai-admin-ui v0.15.0).
 *
 * Included from WPDate_Admin::render_page().
 *
 * @package WPDate
 * @var string               $active_tab
 * @var bool                 $settings_updated
 * @var array<string, mixed> $display
 * @var bool                 $enable_lunar
 * @var bool                 $enable_rel
 * @var bool                 $admin_greet
 * @var string               $format
 * @var string               $region_mode
 * @var string               $script_variant
 * @var string               $custom_overrides
 * @var bool                 $woo_notice
 * @var bool                 $has_woo
 * @var array<string, mixed> $items
 * @var string               $work_start
 * @var string               $work_end
 * @var array<string, mixed> $summary
 * @var string               $gateway_mode
 * @var array<string, mixed>|null $today_info
 * @var string               $sample_text
 * @var string               $rest_base
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

$wpdate_icon = static function ( string $name ): string {
    return class_exists( 'Wenpai_Admin_Icons', false ) ? Wenpai_Admin_Icons::svg( $name ) : '';
};

$wpdate_tab_url = static function ( string $tab ): string {
    return WPDate_Admin::page_url( $tab );
};

$wpdate_display_meta = isset( $display ) && is_array( $display ) ? $display : WPDate_Suite::display_meta();
$wpdate_brand        = ! empty( $wpdate_display_meta['brand'] ) ? (string) $wpdate_display_meta['brand'] : '文派日历';
$wpdate_tech_name    = ! empty( $wpdate_display_meta['plugin_name'] ) ? (string) $wpdate_display_meta['plugin_name'] : 'WPDate';
$wpdate_whitelabel   = ! empty( $wpdate_display_meta['whitelabel'] );
$wpdate_docs_url     = isset( $wpdate_display_meta['docs_url'] ) ? (string) $wpdate_display_meta['docs_url'] : 'https://wpcy.com/date';
$wpdate_feedback_url = isset( $wpdate_display_meta['feedback_url'] ) ? (string) $wpdate_display_meta['feedback_url'] : '';

$wpdate_mark_svg = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><rect x="3" y="4" width="18" height="18" rx="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>';

$wpdate_shell_args = array(
    'slug'           => 'wpdate',
    'name'           => $wpdate_brand,
    'mark_html'      => $wpdate_mark_svg,
    'home_url'       => $wpdate_tab_url( 'overview' ),
    'current'        => $active_tab,
    'row_icon_style' => 'bare',
    'whitelabel'     => $wpdate_whitelabel,
    'tabs'           => array(
        array(
            'id'        => 'overview',
            'label'     => __( '概览', 'wpdate-calendar' ),
            'url'       => $wpdate_tab_url( 'overview' ),
            'icon_html' => $wpdate_icon( 'home' ),
        ),
        array(
            'id'        => 'display',
            'label'     => __( '显示与历法', 'wpdate-calendar' ),
            'url'       => $wpdate_tab_url( 'display' ),
            'icon_html' => $wpdate_icon( 'eye' ),
        ),
        array(
            'id'        => 'gateway',
            'label'     => __( '节假日与网关', 'wpdate-calendar' ),
            'url'       => $wpdate_tab_url( 'gateway' ),
            'icon_html' => $wpdate_icon( 'cloud' ),
        ),
        array(
            'id'        => 'developer',
            'label'     => __( '挂件与接口', 'wpdate-calendar' ),
            'url'       => $wpdate_tab_url( 'developer' ),
            'icon_html' => $wpdate_icon( 'layout' ),
        ),
    ),
    'help_url'       => $wpdate_tab_url( 'help' ),
    'help_label'     => __( '帮助', 'wpdate-calendar' ),
    'help_icon_html' => $wpdate_icon( 'help' ),
    'new_tab_label'  => __( '（在新标签页打开）', 'wpdate-calendar' ),
);

if ( '' !== $wpdate_feedback_url ) {
    $wpdate_shell_args['feedback_url']       = $wpdate_feedback_url;
    $wpdate_shell_args['feedback_label']     = __( '反馈', 'wpdate-calendar' );
    $wpdate_shell_args['feedback_icon_html'] = $wpdate_icon( 'feedback' );
}

Wenpai_Admin_Shell::open( $wpdate_shell_args );

if ( class_exists( 'WPDate_Multisite_Store', false ) ) {
    WPDate_Multisite_Store::render_scope_banner();
}

$wpdate_demo_notice = class_exists( 'WPDate_Demo_Fixtures', false ) ? WPDate_Demo_Fixtures::active_notice() : null;
if ( is_array( $wpdate_demo_notice ) && ! empty( $wpdate_demo_notice['text'] ) ) {
    Wenpai_Admin_UI::notice(
        array(
            'level' => $wpdate_demo_notice['level'],
            'text'  => $wpdate_demo_notice['text'],
        )
    );
}

if ( ! empty( $settings_updated ) ) {
    Wenpai_Admin_UI::notice(
        array(
            'level' => 'ok',
            'text'  => __( '设置已保存。', 'wpdate-calendar' ),
            'fade'  => true,
        )
    );
}

$wpdate_view_map = array(
    'overview'  => __DIR__ . '/tab-overview.php',
    'display'   => __DIR__ . '/tab-display.php',
    'gateway'   => __DIR__ . '/tab-gateway.php',
    'developer' => __DIR__ . '/tab-developer.php',
    'help'      => __DIR__ . '/tab-help.php',
);
$wpdate_partial = isset( $wpdate_view_map[ $active_tab ] ) ? $wpdate_view_map[ $active_tab ] : $wpdate_view_map['overview'];
require $wpdate_partial;

$wpdate_footer_args = array(
    'version'       => ( $wpdate_whitelabel ? $wpdate_brand : $wpdate_tech_name ) . ' ' . WPDATE_VERSION,
    'doc_url'       => $wpdate_docs_url,
    'doc_label'     => __( '使用文档', 'wpdate-calendar' ),
    'whitelabel'    => $wpdate_whitelabel,
    'new_tab_label' => __( '（在新标签页打开）', 'wpdate-calendar' ),
);
Wenpai_Admin_Shell::close( $wpdate_footer_args );
