<?php
/**
 * WPDate Admin Tab Partial: Overview (`overview`).
 *
 * @package WPDate
 * @var array<string, mixed>|null $today_info
 * @var array<string, mixed>      $summary
 * @var bool                      $enable_lunar
 * @var bool                      $enable_rel
 * @var string                    $region_mode
 * @var bool                      $woo_notice
 * @var bool                      $has_woo
 * @var string                    $work_start
 * @var string                    $work_end
 * @var string                    $gateway_mode
 * @var string                    $sample_text
 * @var callable                  $wpdate_tab_url
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

$wpdate_today_arr     = is_array( $today_info ) ? $today_info : array();
$wpdate_today_ymd     = isset( $wpdate_today_arr['date'] ) ? (string) $wpdate_today_arr['date'] : gmdate( 'Y-m-d' );
$wpdate_today_weekday = isset( $wpdate_today_arr['weekday_cn'] ) ? (string) $wpdate_today_arr['weekday_cn'] : '';
$wpdate_lunar_arr     = isset( $wpdate_today_arr['lunar'] ) && is_array( $wpdate_today_arr['lunar'] ) ? $wpdate_today_arr['lunar'] : array();
$wpdate_lunar_short   = isset( $wpdate_lunar_arr['month_cn'], $wpdate_lunar_arr['day_cn'] )
    ? (string) $wpdate_lunar_arr['month_cn'] . (string) $wpdate_lunar_arr['day_cn']
    : '';
$wpdate_lunar_full    = isset( $wpdate_lunar_arr['full_cn'] ) ? (string) $wpdate_lunar_arr['full_cn'] : $wpdate_lunar_short;
$wpdate_solar_term    = isset( $wpdate_lunar_arr['solar_term'] ) ? (string) $wpdate_lunar_arr['solar_term'] : '';
$wpdate_festival      = isset( $wpdate_lunar_arr['festival'] ) ? (string) $wpdate_lunar_arr['festival'] : '';
$wpdate_zodiac        = isset( $wpdate_lunar_arr['zodiac'] ) ? (string) $wpdate_lunar_arr['zodiac'] : '';

$wpdate_term_notes = array_filter( array( $wpdate_solar_term, $wpdate_festival ) );
$wpdate_lunar_desc = ! empty( $wpdate_term_notes )
    ? implode( ' · ', $wpdate_term_notes )
    : ( '' !== $wpdate_zodiac ? sprintf( '%s · %s', $wpdate_lunar_arr['ganzhi_year'] ?? '', '属' . $wpdate_zodiac ) : $wpdate_today_ymd );

$wpdate_is_holiday  = ! empty( $wpdate_today_arr['is_holiday'] );
$wpdate_is_override = ! empty( $wpdate_today_arr['is_workday_override'] );
$wpdate_is_weekend  = ! empty( $wpdate_today_arr['is_weekend'] );
$wpdate_holiday_nm  = isset( $wpdate_today_arr['holiday_name'] ) ? (string) $wpdate_today_arr['holiday_name'] : '';

if ( 'lunar_only' === $region_mode ) {
    $wpdate_work_val  = $wpdate_is_weekend ? __( '周末休息', 'wpdate-calendar' ) : __( '工作日', 'wpdate-calendar' );
    $wpdate_work_desc = __( '纯农历与节气模式', 'wpdate-calendar' );
} elseif ( $wpdate_is_holiday ) {
    $wpdate_work_val  = __( '法定休假', 'wpdate-calendar' );
    $wpdate_work_desc = '' !== $wpdate_holiday_nm ? $wpdate_holiday_nm : __( '国务院法定节假日', 'wpdate-calendar' );
} elseif ( $wpdate_is_override ) {
    $wpdate_work_val  = __( '调休补班', 'wpdate-calendar' );
    $wpdate_work_desc = '' !== $wpdate_holiday_nm ? $wpdate_holiday_nm . '补班' : __( '周末调休上班', 'wpdate-calendar' );
} elseif ( $wpdate_is_weekend ) {
    $wpdate_work_val  = __( '周末休息', 'wpdate-calendar' );
    $wpdate_work_desc = __( '公历双休日', 'wpdate-calendar' );
} else {
    $wpdate_work_val  = __( '工作日', 'wpdate-calendar' );
    $wpdate_work_desc = sprintf( '%s %s-%s', __( '工作时段', 'wpdate-calendar' ), $work_start, $work_end );
}

$wpdate_bundled_years = isset( $summary['bundled_years'] ) && is_array( $summary['bundled_years'] )
    ? array_map( 'strval', $summary['bundled_years'] )
    : array();
$wpdate_years_val     = ! empty( $wpdate_bundled_years ) ? implode( ' / ', $wpdate_bundled_years ) : '';

$wpdate_raw_src = isset( $summary['last_status']['source'] ) && is_string( $summary['last_status']['source'] )
    ? $summary['last_status']['source']
    : 'bundled';
if ( 'bundled' === $wpdate_raw_src && ! empty( $summary['remote_release'] ) ) {
    $wpdate_raw_src = 'remote_cache';
}
$wpdate_stat_src_map = array(
    'remote_synced'    => __( '远端同步', 'wpdate-calendar' ),
    'remote_cache'     => __( '远端缓存', 'wpdate-calendar' ),
    'transient_cache'  => __( '远端缓存', 'wpdate-calendar' ),
    'weekday_fallback' => __( '周历回退', 'wpdate-calendar' ),
    'bundled'          => __( '本地快照', 'wpdate-calendar' ),
);
$wpdate_source_val = isset( $wpdate_stat_src_map[ $wpdate_raw_src ] ) ? $wpdate_stat_src_map[ $wpdate_raw_src ] : $wpdate_stat_src_map['bundled'];

$wpdate_gateway_labels = array(
    'auto'        => __( '自动主备切换', 'wpdate-calendar' ),
    'primary'     => __( '国内主网关', 'wpdate-calendar' ),
    'mirror'      => __( '海外镜像优先', 'wpdate-calendar' ),
    'mirror_only' => __( '仅海外镜像', 'wpdate-calendar' ),
);
$wpdate_gw_label    = isset( $wpdate_gateway_labels[ $gateway_mode ] ) ? $wpdate_gateway_labels[ $gateway_mode ] : $wpdate_gateway_labels['auto'];
$wpdate_source_desc = ! empty( $summary['remote_release'] )
    ? sprintf( '%s %s', __( '远端版本', 'wpdate-calendar' ), (string) $summary['remote_release'] )
    : $wpdate_gw_label;

$wpdate_overview_lede = trim( $wpdate_today_ymd . ( '' !== $wpdate_today_weekday ? ' · ' . $wpdate_today_weekday : '' ) );
Wenpai_Admin_Shell::page_head( __( '概览', 'wpdate-calendar' ), $wpdate_overview_lede );
?>
<div class="wenpai-stack">
    <?php
    Wenpai_Admin_UI::card_open( array( 'attrs' => array( 'id' => 'wpdate-overview-stats' ) ) );
    Wenpai_Admin_UI::statbar(
        array(
            'items' => array(
                array(
                    'label'      => __( '今日农历与节气', 'wpdate-calendar' ),
                    'value'      => '' !== $wpdate_lunar_short ? $wpdate_lunar_short : $wpdate_lunar_full,
                    'empty'      => '' === $wpdate_lunar_full,
                    'empty_text' => __( '超出历法范围', 'wpdate-calendar' ),
                    'desc'       => $wpdate_lunar_desc,
                ),
                array(
                    'label' => __( '今日休班状态', 'wpdate-calendar' ),
                    'value' => $wpdate_work_val,
                    'desc'  => $wpdate_work_desc,
                ),
                array(
                    'label'      => __( '内置快照年份', 'wpdate-calendar' ),
                    'value'      => $wpdate_years_val,
                    'empty'      => '' === $wpdate_years_val,
                    'empty_text' => __( '未发现本地快照', 'wpdate-calendar' ),
                    'desc'       => __( '离线环境下自动启用本地数据', 'wpdate-calendar' ),
                ),
                array(
                    'label' => __( '当前数据源', 'wpdate-calendar' ),
                    'value' => $wpdate_source_val,
                    'desc'  => $wpdate_source_desc,
                ),
            ),
        )
    );
    Wenpai_Admin_UI::card_close();

    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '今日日历实景预览', 'wpdate-calendar' ),
            'icon'  => 'eye',
            'tip'   => __( '按当前已保存的模板与地域模式实时计算今日显示效果。', 'wpdate-calendar' ),
            'attrs' => array( 'id' => 'wpdate-overview-preview' ),
        )
    );

    $wpdate_full_lunar_line = $wpdate_lunar_full;
    if ( '' !== $wpdate_zodiac ) {
        $wpdate_full_lunar_line .= '（属' . $wpdate_zodiac . '）';
    }
    if ( ! empty( $wpdate_term_notes ) ) {
        $wpdate_full_lunar_line .= ' · ' . implode( ' / ', $wpdate_term_notes );
    }

    Wenpai_Admin_UI::preview(
        array(
            'rows' => array(
                array(
                    'k' => __( '文章日期渲染', 'wpdate-calendar' ),
                    'v' => $sample_text,
                ),
                array(
                    'k' => __( '公历与星期', 'wpdate-calendar' ),
                    'v' => trim( $wpdate_today_ymd . ' ' . $wpdate_today_weekday ),
                ),
                array(
                    'k' => __( '农历与节气', 'wpdate-calendar' ),
                    'v' => '' !== $wpdate_full_lunar_line ? $wpdate_full_lunar_line : $wpdate_today_ymd,
                ),
                array(
                    'k' => __( '休班与日程', 'wpdate-calendar' ),
                    'v' => $wpdate_work_val . ' · ' . $wpdate_work_desc,
                ),
            ),
        )
    );

    Wenpai_Admin_UI::card_foot(
        array(
            'start'   => true,
            'meta'    => __( '调整日期显示模板或网关同步线路。', 'wpdate-calendar' ),
            'actions' => array(
                array(
                    'label'   => __( '显示与历法', 'wpdate-calendar' ),
                    'variant' => 'secondary',
                    'href'    => $wpdate_tab_url( 'display' ),
                ),
                array(
                    'label'   => __( '节假日与网关', 'wpdate-calendar' ),
                    'variant' => 'ghost',
                    'href'    => $wpdate_tab_url( 'gateway' ),
                ),
            ),
        )
    );
    Wenpai_Admin_UI::card_close();

    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '常用功能状态', 'wpdate-calendar' ),
            'icon'  => 'equalizer',
            'attrs' => array( 'id' => 'wpdate-overview-features' ),
        )
    );

    Wenpai_Admin_UI::row(
        array(
            'icon'  => 'eye',
            'title' => __( '文章日期增强', 'wpdate-calendar' ),
            'tip'   => __( '在前台文章日期旁展示农历、节气或休班标识，自动跳过订阅源、只读接口与机器时间属性。', 'wpdate-calendar' ),
            'pill'  => array(
                'text'  => $enable_lunar ? __( '已开启', 'wpdate-calendar' ) : __( '未开启', 'wpdate-calendar' ),
                'state' => $enable_lunar ? 'ok' : 'mute',
            ),
        )
    );

    Wenpai_Admin_UI::row(
        array(
            'icon'  => 'refresh',
            'title' => __( '相对时间美化', 'wpdate-calendar' ),
            'tip'   => __( '近期发布时间显示为「3 分钟前」「昨天」，超过 30 天自动恢复标准公历日期。', 'wpdate-calendar' ),
            'pill'  => array(
                'text'  => ( $enable_lunar && $enable_rel ) ? __( '已开启', 'wpdate-calendar' ) : __( '未开启', 'wpdate-calendar' ),
                'state' => ( $enable_lunar && $enable_rel ) ? 'ok' : 'mute',
            ),
        )
    );

    Wenpai_Admin_UI::row(
        array(
            'icon'  => 'map',
            'title' => __( '法定休班地域模式', 'wpdate-calendar' ),
            'tip'   => __( '选择启用中国大陆法定节假日及调休补班标记，或仅展示传统农历与二十四节气。', 'wpdate-calendar' ),
            'pill'  => array(
                'text'  => 'lunar_only' === $region_mode ? __( '纯农历模式', 'wpdate-calendar' ) : __( '大陆法定休班', 'wpdate-calendar' ),
                'state' => 'ok',
            ),
        )
    );

    if ( $has_woo ) {
        $wpdate_woo_pill = array(
            'text'  => $woo_notice ? __( '已开启', 'wpdate-calendar' ) : __( '未开启', 'wpdate-calendar' ),
            'state' => $woo_notice ? 'ok' : 'mute',
        );
    } else {
        $wpdate_woo_pill = array(
            'text'  => __( '未安装商城', 'wpdate-calendar' ),
            'state' => 'mute',
        );
    }

    Wenpai_Admin_UI::row(
        array(
            'icon'  => 'sparkle',
            'title' => __( '商城假期物流提示', 'wpdate-calendar' ),
            'tip'   => __( '安装并启用 WooCommerce 后，可在节前 3 天及法定休假期间自动于商品购买区提示恢复发货日期。', 'wpdate-calendar' ),
            'pill'  => $wpdate_woo_pill,
        )
    );

    Wenpai_Admin_UI::card_close();
    ?>
</div>
