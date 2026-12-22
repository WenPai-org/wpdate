<?php
/**
 * WPDate Admin Tab Partial: Help and Support (`help`).
 *
 * @package WPDate
 * @var string               $wpdate_brand
 * @var string               $wpdate_tech_name
 * @var bool                 $wpdate_whitelabel
 * @var string               $wpdate_docs_url
 * @var string               $wpdate_feedback_url
 * @var array<string, mixed> $summary
 * @var string               $region_mode
 * @var string               $gateway_mode
 * @var bool                 $enable_lunar
 * @var callable             $wpdate_tab_url
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

$wpdate_help_wp_ver = function_exists( 'get_bloginfo' ) ? (string) get_bloginfo( 'version' ) : 'unknown';
$wpdate_help_label  = $wpdate_whitelabel ? $wpdate_brand : $wpdate_tech_name;
$wpdate_snap        = WPDate_Suite::live_status_snapshot();

Wenpai_Admin_Shell::page_head( __( '帮助与支持', 'wpdate-calendar' ) );

$wpdate_quick_links = array(
    array(
        'icon'  => 'layout',
        'title' => __( '挂件与接口速查', 'wpdate-calendar' ),
        'desc'  => __( '查看前台区块、短代码、只读接口与全局函数', 'wpdate-calendar' ),
        'href'  => $wpdate_tab_url( 'developer' ),
    ),
);
if ( '' !== $wpdate_docs_url ) {
    $wpdate_quick_links[] = array(
        'icon'     => 'info',
        'title'    => __( '使用文档', 'wpdate-calendar' ),
        'desc'     => __( '了解显示模板变量、法定休班规则与主题接入指南', 'wpdate-calendar' ),
        'href'     => $wpdate_docs_url,
        'target'   => '_blank',
        'official' => true,
    );
}
if ( '' !== $wpdate_feedback_url ) {
    $wpdate_quick_links[] = array(
        'icon'     => 'feedback',
        'title'    => __( '问题反馈', 'wpdate-calendar' ),
        'desc'     => __( '提交节假日数据核对、主题兼容或功能建议', 'wpdate-calendar' ),
        'href'     => $wpdate_feedback_url,
        'target'   => '_blank',
        'official' => true,
    );
}

$wpdate_help_groups = array(
    array(
        'title' => __( '日期显示与历法模板', 'wpdate-calendar' ),
        'icon'  => 'eye',
        'open'  => true,
        'steps' => array(
            array(
                'title' => __( '开启文章日期增强会影响搜索引擎收录吗？', 'wpdate-calendar' ),
                'body'  => __( '不会。插件仅增强前台可见日期文本，自动跳过订阅源、只读接口以及 HTML time 标签中的机器可读时间属性。', 'wpdate-calendar' ),
            ),
            array(
                'title' => __( '如何在文章日期中自由组合农历、节气与休班角标？', 'wpdate-calendar' ),
                'body'  => __( '在「显示与历法」页编辑显示模板，可自由组合 %date%、%lunar%、%solar_term%、%festival% 与 %holiday_badge% 等模板变量，下方实时预览会同步展示当日渲染效果。', 'wpdate-calendar' ),
            ),
            array(
                'title' => __( '港澳台与海外繁体站点如何适配历法专名用字？', 'wpdate-calendar' ),
                'body'  => __( '将「历法文字简繁字形」保持为「跟随站点语言自动适配」或设为「固定使用繁体中文」，月份与二十四节气会自动切换为農曆、驚蟄、穀雨等正体字形。', 'wpdate-calendar' ),
            ),
        ),
    ),
    array(
        'title' => __( '法定节假日与离线运行', 'wpdate-calendar' ),
        'icon'  => 'cloud',
        'open'  => false,
        'steps' => array(
            array(
                'title' => __( '服务器处于内网或断网环境时还能计算工作日吗？', 'wpdate-calendar' ),
                'body'  => __( '可以。1900 至 2100 年公农历换算与二十四节气均在本地离线计算，插件同时内置年度国务院法定节假日快照，公共网关不可达时自动使用本地快照。', 'wpdate-calendar' ),
            ),
            array(
                'title' => __( '非中国大陆业务站点如何隐藏周末调休补班提示？', 'wpdate-calendar' ),
                'body'  => __( '在「节假日与网关」页将「法定休班地域模式」切换为「纯农历与二十四节气模式」，前台文章与日历挂件将隐藏大陆法定休假和调休补班标记。', 'wpdate-calendar' ),
            ),
            array(
                'title' => __( '网店节前提前停发物流时如何覆盖默认休班表？', 'wpdate-calendar' ),
                'body'  => __( '在「节假日与网关」页的「自定义特例规则」中按「日期区间 | 名称 | 休或班」逐行填写，保存后将优先于默认法定节假日表生效。', 'wpdate-calendar' ),
            ),
        ),
    ),
    array(
        'title' => __( '前台挂件与开发集成', 'wpdate-calendar' ),
        'icon'  => 'layout',
        'open'  => false,
        'steps' => array(
            array(
                'title' => __( '如何在侧边栏或专题页插入今日日历与迷你月历？', 'wpdate-calendar' ),
                'body'  => __( '在区块编辑器中搜索「文派日历」即可插入今日日历卡片、紧凑迷你月历与假期营业提示条，也可在「挂件与接口」页复制短代码粘贴到任意页面。', 'wpdate-calendar' ),
            ),
            array(
                'title' => __( '工单或排班程序如何调用本站的跨假期工时推算？', 'wpdate-calendar' ),
                'body'  => __( '可直接请求本站只读接口 /wp-json/wpdate/v1/workdays，或在主题与插件代码中调用 wpdate_add_work_hours() 与 wpdate_is_workday() 等全局函数。', 'wpdate-calendar' ),
            ),
        ),
    ),
);

$wpdate_copy_lines = array(
    sprintf( '%s: %s', $wpdate_help_label, WPDATE_VERSION ),
    sprintf( 'WordPress: %s', $wpdate_help_wp_ver ),
    sprintf( 'PHP: %s', PHP_VERSION ),
    sprintf( 'Bundled Years: %s', $wpdate_snap['bundled_years'] ),
    sprintf( 'Region Mode: %s', $region_mode ),
    sprintf( 'Gateway Mode: %s', $gateway_mode ),
    sprintf( 'Data Source: %s', $wpdate_snap['source_key'] ),
    sprintf( 'Post Date Lunar: %s', $enable_lunar ? 'on' : 'off' ),
);
?>
<div class="wenpai-stack">
    <?php
    Wenpai_Admin_UI::help_page(
        array(
            'slug'             => 'wpdate',
            'whitelabel'       => $wpdate_whitelabel,
            'telemetry_opt_in' => class_exists( 'WPDate_Telemetry', false ) ? WPDate_Telemetry::help_page_config( $wpdate_display_meta ) : array(),
            'quick_links'      => $wpdate_quick_links,
            'groups'      => $wpdate_help_groups,
            'diagnostics' => array(
                'title'     => __( '环境与支持信息', 'wpdate-calendar' ),
                'meta'      => sprintf( '%1$s %2$s · PHP %3$s', $wpdate_help_label, WPDATE_VERSION, PHP_VERSION ),
                'items'     => array(
                    array(
                        'label' => __( '当前版本', 'wpdate-calendar' ),
                        'value' => WPDATE_VERSION,
                    ),
                    array(
                        'label' => __( 'WordPress / PHP', 'wpdate-calendar' ),
                        'value' => sprintf( 'WordPress %1$s · PHP %2$s', $wpdate_help_wp_ver, PHP_VERSION ),
                    ),
                    array(
                        'label' => __( '内置快照年份', 'wpdate-calendar' ),
                        'value' => $wpdate_snap['bundled_years'],
                    ),
                    array(
                        'label' => __( '法定休班地域', 'wpdate-calendar' ),
                        'value' => $wpdate_snap['region_label'],
                    ),
                    array(
                        'label' => __( '当前生效数据源', 'wpdate-calendar' ),
                        'value' => $wpdate_snap['source_label'],
                    ),
                ),
                'copy_text' => implode( "\n", $wpdate_copy_lines ),
                'note'      => __( '提交问题反馈时可复制附带，不包含任何密钥或站点隐私数据。', 'wpdate-calendar' ),
            ),
        )
    );

    Wenpai_Admin_UI::affiliated_plugins(
        array(
            'current_slug'    => 'wpdate',
            'only'            => array( 'wp-china-yes', 'wp-chinese-converter', 'bisheng' ),
            'show_all_drawer' => false,
            'whitelabel'      => $wpdate_whitelabel,
            'show_learn_more' => true,
            'synergies'       => array(
                'wp-china-yes'         => __( '将文派日历收纳至文派菜单统一管理，并在服务页与帮助页汇总日历运行状态。', 'wpdate-calendar' ),
                'wp-chinese-converter' => __( '协同适配大陆、港澳台与海外华语访客的整站简繁转换与历法专名显示。', 'wpdate-calendar' ),
                'bisheng'              => __( '在节庆专题页与营销活动页中组合展示今日日历、迷你月历与假期营业提示。', 'wpdate-calendar' ),
            ),
        )
    );
    ?>
</div>
