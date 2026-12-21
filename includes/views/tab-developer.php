<?php
/**
 * WPDate Admin Tab Partial: Widgets and Interfaces (`developer`).
 *
 * @package WPDate
 * @var string $rest_base
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

Wenpai_Admin_Shell::page_head( __( '挂件与接口', 'wpdate-calendar' ) );
?>
<div class="wenpai-stack">
    <?php
    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '前台小工具、区块与短代码', 'wpdate-calendar' ),
            'icon'  => 'layout',
            'tip'   => __( '支持在区块编辑器搜索「文派日历」插入原生区块，或在传统侧栏小工具与正文中粘贴短代码。', 'wpdate-calendar' ),
        )
    );
    ?>
    <div class="wpdate-snippet-list">
        <?php
        Wenpai_Admin_UI::code_block(
            array(
                'lang' => __( '今日日历卡片（可选开启现代宜忌）', 'wpdate-calendar' ),
                'code' => '[wpdate_today_card show_almanac="0" theme="light"]',
            )
        );
        Wenpai_Admin_UI::code_block(
            array(
                'lang' => __( '紧凑迷你月历（客户端无刷新翻月）', 'wpdate-calendar' ),
                'code' => '[wpdate_calendar year="2026" month="2" theme="light"]',
            )
        );
        Wenpai_Admin_UI::code_block(
            array(
                'lang' => __( '假期倒计时与店铺营业提示条', 'wpdate-calendar' ),
                'code' => '[wpdate_holiday_banner mode="auto" lead_days="7"]',
            )
        );
        ?>
    </div>
    <?php
    Wenpai_Admin_UI::card_close();

    Wenpai_Admin_UI::disclosure(
        array(
            'title'     => __( '行内短代码与属性参数说明', 'wpdate-calendar' ),
            'icon'      => 'info',
            'open'      => false,
            'body_html' => '<div class="wpdate-table-wrap">' . Wenpai_Admin_UI::table_html(
                array(
                    'caption' => __( '行内短代码清单', 'wpdate-calendar' ),
                    'columns' => array(
                        'tag'  => __( '短代码', 'wpdate-calendar' ),
                        'args' => __( '常用参数', 'wpdate-calendar' ),
                        'desc' => __( '输出内容', 'wpdate-calendar' ),
                    ),
                    'rows'    => array(
                        array(
                            'tag'  => array( 'html' => '<code>[lunar_date]</code>' ),
                            'args' => 'date="2026-02-17" format="%lunar%"',
                            'desc' => __( '按模板输出指定日期的农历、节气与节日文本', 'wpdate-calendar' ),
                        ),
                        array(
                            'tag'  => array( 'html' => '<code>[wpdate_today]</code>' ),
                            'args' => 'date="2026-02-14"',
                            'desc' => __( '输出单行公农历、节气与休班状态徽章', 'wpdate-calendar' ),
                        ),
                        array(
                            'tag'  => array( 'html' => '<code>[wpdate_workday_badge]</code>' ),
                            'args' => 'date="2026-02-14"',
                            'desc' => __( '输出指定日期的工作日、休假或补班状态胶囊', 'wpdate-calendar' ),
                        ),
                        array(
                            'tag'  => array( 'html' => '<code>[wpdate_relative]</code>' ),
                            'args' => 'datetime="2026-12-21 10:00:00"',
                            'desc' => __( '将时间戳或日期转换为中文相对时间', 'wpdate-calendar' ),
                        ),
                    ),
                )
            ) . '</div>',
        )
    );

    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '站内只读接口（wpdate/v1）', 'wpdate-calendar' ),
            'icon'  => 'server',
            'tip'   => __( '无需鉴权的公开只读接口，供主题前端、多站点子站与业务工单系统查询历法及工作日。', 'wpdate-calendar' ),
        )
    );

    echo '<div class="wpdate-table-wrap">';
    Wenpai_Admin_UI::table(
        array(
            'caption' => __( 'wpdate/v1 接口端点清单', 'wpdate-calendar' ),
            'columns' => array(
                'route' => __( '端点路径', 'wpdate-calendar' ),
                'query' => __( '查询参数', 'wpdate-calendar' ),
                'desc'  => __( '用途说明', 'wpdate-calendar' ),
            ),
            'rows'    => array(
                array(
                    'route' => array( 'html' => '<code>GET /wpdate/v1/day</code>' ),
                    'query' => '?date=YYYY-MM-DD',
                    'desc'  => __( '查询单日公历、农历、节气、节日与法定休班', 'wpdate-calendar' ),
                ),
                array(
                    'route' => array( 'html' => '<code>GET /wpdate/v1/workdays</code>' ),
                    'query' => '?start=...&end=... 或 ?start_datetime=...&add_hours=2',
                    'desc'  => __( '统计区间工作日数，或跨假期推算目标工作时间', 'wpdate-calendar' ),
                ),
                array(
                    'route' => array( 'html' => '<code>GET /wpdate/v1/workdays/check</code>' ),
                    'query' => '?date=YYYY-MM-DD',
                    'desc'  => __( '快速校验指定日期是否为工作日、休假或补班', 'wpdate-calendar' ),
                ),
                array(
                    'route' => array( 'html' => '<code>GET /wpdate/v1/workdays/next</code>' ),
                    'query' => '?date=YYYY-MM-DD&offset=1',
                    'desc'  => __( '向前或向后推算第 N 个法定工作日', 'wpdate-calendar' ),
                ),
                array(
                    'route' => array( 'html' => '<code>GET /wpdate/v1/year/{year}</code>' ),
                    'query' => '2026 / 2027',
                    'desc'  => __( '读取整年国务院法定放假与周末调休日程表', 'wpdate-calendar' ),
                ),
                array(
                    'route' => array( 'html' => '<code>GET /wpdate/v1/month/{year}/{month}</code>' ),
                    'query' => '2026/02',
                    'desc'  => __( '读取指定月份逐日公农历、节气与休班网格', 'wpdate-calendar' ),
                ),
            ),
        )
    );
    echo '</div>';
    ?>
    <div class="wpdate-snippet-list">
        <?php
        Wenpai_Admin_UI::code_block(
            array(
                'lang' => __( '单日公农历与休班查询示例', 'wpdate-calendar' ),
                'code' => $rest_base . '/day?date=2026-02-14',
            )
        );
        Wenpai_Admin_UI::code_block(
            array(
                'lang' => __( '跨节假日工作时长推算示例', 'wpdate-calendar' ),
                'code' => $rest_base . '/workdays?start_datetime=2026-02-14%2016:30:00&add_hours=2',
            )
        );
        ?>
    </div>
    <?php
    Wenpai_Admin_UI::card_close();

    $wpdate_php_example = "\$info   = wpdate_get_day_info( '2026-02-14' );\n\$is_wd  = wpdate_is_workday( '2026-02-14' );\n\$next   = wpdate_next_workday( '2026-12-31', 1 );\n\$due_at = wpdate_add_work_hours( '2026-02-14 16:30:00', 2.0 );";

    Wenpai_Admin_UI::disclosure(
        array(
            'title'        => __( 'PHP 辅助函数速查', 'wpdate-calendar' ),
            'icon'         => 'equalizer',
            'open'         => false,
            'body_html'    => '<div class="wpdate-table-wrap">' . Wenpai_Admin_UI::table_html(
                array(
                    'caption' => __( '全局 PHP 函数速查', 'wpdate-calendar' ),
                    'columns' => array(
                        'fn'   => __( '函数签名', 'wpdate-calendar' ),
                        'desc' => __( '返回值与用途', 'wpdate-calendar' ),
                    ),
                    'rows'    => array(
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_get_day_info( ?string $date = null )</code>' ),
                            'desc' => __( '返回指定日期完整公历、农历、节气与法定休班数组', 'wpdate-calendar' ),
                        ),
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_is_workday( ?string $date = null )</code>' ),
                            'desc' => __( '判断是否为工作日（自动计入周末调休补班与站点特例）', 'wpdate-calendar' ),
                        ),
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_is_holiday( ?string $date = null )</code>' ),
                            'desc' => __( '判断是否为法定节假日或站点自定义休假日', 'wpdate-calendar' ),
                        ),
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_next_workday( ?string $date = null, int $offset = 1 )</code>' ),
                            'desc' => __( '推算指定日期之后（或负数之前）的第 N 个工作日', 'wpdate-calendar' ),
                        ),
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_count_workdays( string $start, string $end )</code>' ),
                            'desc' => __( '计算闭区间内的实际工作日总数', 'wpdate-calendar' ),
                        ),
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_add_work_hours( string $start_dt, float $hours )</code>' ),
                            'desc' => __( '按工作时段跳过周末与法定假期推算目标时间', 'wpdate-calendar' ),
                        ),
                        array(
                            'fn'   => array( 'html' => '<code>wpdate_diff_work_hours( string $start_dt, string $end_dt )</code>' ),
                            'desc' => __( '计算两个时间点之间的有效工作小时数', 'wpdate-calendar' ),
                        ),
                    ),
                )
            ) . '</div>',
            'control_html' => Wenpai_Admin_UI::copy_button_html(
                array(
                    'text'    => $wpdate_php_example,
                    'label'   => __( '复制调用示例', 'wpdate-calendar' ),
                    'variant' => 'secondary',
                    'class'   => 'btn-sm',
                )
            ),
            'note'         => __( '全部全局函数默认使用 Asia/Shanghai 时区，传入无效日期时返回 null 或 false。', 'wpdate-calendar' ),
        )
    );

    Wenpai_Admin_UI::disclosure(
        array(
            'title'     => __( '公共日历网关规范地址参考', 'wpdate-calendar' ),
            'icon'      => 'cloud',
            'open'      => false,
            'body_html' => '<div class="wpdate-table-wrap">' . Wenpai_Admin_UI::table_html(
                array(
                    'caption' => __( '公共日历网关地址', 'wpdate-calendar' ),
                    'columns' => array(
                        'item' => __( '资源名称', 'wpdate-calendar' ),
                        'url'  => __( '公开地址', 'wpdate-calendar' ),
                    ),
                    'rows'    => array(
                        array(
                            'item' => __( '滚动年度国务院调休数据', 'wpdate-calendar' ),
                            'url'  => array( 'html' => '<code>https://api.wpcy.com/date/v1/cn/latest.json</code>' ),
                        ),
                        array(
                            'item' => __( '月度全量历法与现代宜忌数据', 'wpdate-calendar' ),
                            'url'  => array( 'html' => '<code>https://api.wpcy.com/date/v1/almanac/2026/02.json</code>' ),
                        ),
                        array(
                            'item' => __( 'OpenAPI 3.1 接口描述文件', 'wpdate-calendar' ),
                            'url'  => array( 'html' => '<code>https://api.wpcy.com/date/v1/openapi.json</code>' ),
                        ),
                    ),
                )
            ) . '</div>',
        )
    );
    ?>
</div>
