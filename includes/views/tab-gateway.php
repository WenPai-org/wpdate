<?php
/**
 * WPDate Admin Tab Partial: Holidays and Gateway (`gateway`).
 *
 * @package WPDate
 * @var string               $region_mode
 * @var string               $gateway_mode
 * @var string               $work_start
 * @var string               $work_end
 * @var bool                 $woo_notice
 * @var bool                 $has_woo
 * @var string               $custom_overrides
 * @var array<string, mixed> $summary
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

$wpdate_bundled_list   = isset( $summary['bundled_years'] ) && is_array( $summary['bundled_years'] )
    ? implode( ' / ', array_map( 'strval', $summary['bundled_years'] ) )
    : '';
$wpdate_remote_release = ! empty( $summary['remote_release'] )
    ? (string) $summary['remote_release']
    : __( '尚未同步，当前使用本地快照', 'wpdate-calendar' );
$wpdate_last_sync      = ! empty( $summary['last_status']['last_sync_at'] )
    ? (string) $summary['last_status']['last_sync_at']
    : __( '尚未触发远端校验', 'wpdate-calendar' );
$wpdate_raw_source     = isset( $summary['last_status']['source'] ) && is_string( $summary['last_status']['source'] )
    ? $summary['last_status']['source']
    : 'bundled';
if ( 'bundled' === $wpdate_raw_source && ! empty( $summary['remote_release'] ) ) {
    $wpdate_raw_source = 'remote_cache';
}
$wpdate_active_source  = WPDate_Suite::format_source_label( $wpdate_raw_source );
$wpdate_snapshot_json  = (string) json_encode( $summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );

Wenpai_Admin_Shell::page_head( __( '节假日与网关', 'wpdate-calendar' ) );
?>
<div class="wenpai-stack">
    <form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="wenpai-stack">
        <?php settings_fields( WPDate_Admin::OPTION_GROUP_GATEWAY ); ?>
        <input type="hidden" name="wpdate_return_tab" value="gateway" />

        <?php
        Wenpai_Admin_UI::card_open(
            array(
                'title' => __( '休班规则与网关线路', 'wpdate-calendar' ),
                'icon'  => 'cloud',
                'tip'   => __( '管理法定休班地域标准、公共日历网关线路、工作时段与站点特例日期。', 'wpdate-calendar' ),
            )
        );
        ?>
        <div class="field wenpai-field--center">
            <div class="field-label">
                <label for="wpdate-region-mode"><?php esc_html_e( '法定休班地域模式', 'wpdate-calendar' ); ?></label>
                <?php echo Wenpai_Admin_UI::tip_html( __( '面向港澳台或海外华语访客的站点可选择纯农历模式，隐藏中国大陆周末调休补班角标。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <select id="wpdate-region-mode" name="wpdate_region_mode">
                    <option value="cn_statutory"<?php selected( $region_mode, 'cn_statutory' ); ?>><?php esc_html_e( '中国大陆国务院法定节假日与调休补班', 'wpdate-calendar' ); ?></option>
                    <option value="lunar_only"<?php selected( $region_mode, 'lunar_only' ); ?>><?php esc_html_e( '纯农历与二十四节气模式', 'wpdate-calendar' ); ?></option>
                </select>
            </div>
        </div>

        <div class="field wenpai-field--center">
            <div class="field-label">
                <label for="wpdate-gateway-mode"><?php esc_html_e( '公共日历网关线路', 'wpdate-calendar' ); ?></label>
                <?php echo Wenpai_Admin_UI::tip_html( __( '用于同步年度法定节假日与按需加载月度黄历数据；自动模式优先连接国内 api.wpcy.com，失败时切换海外 api.wpcy.net，断网时自动回退本地快照。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <select id="wpdate-gateway-mode" name="wpdate_gateway_mode">
                    <option value="auto"<?php selected( $gateway_mode, 'auto' ); ?>><?php esc_html_e( '自动主备切换', 'wpdate-calendar' ); ?></option>
                    <option value="primary"<?php selected( $gateway_mode, 'primary' ); ?>><?php esc_html_e( '国内主网关（https://api.wpcy.com/date/v1）', 'wpdate-calendar' ); ?></option>
                    <option value="mirror"<?php selected( $gateway_mode, 'mirror' ); ?>><?php esc_html_e( '海外镜像优先（https://api.wpcy.net/date/v1）', 'wpdate-calendar' ); ?></option>
                    <option value="mirror_only"<?php selected( $gateway_mode, 'mirror_only' ); ?>><?php esc_html_e( '仅使用海外镜像（https://api.wpcy.net/date/v1）', 'wpdate-calendar' ); ?></option>
                </select>
            </div>
        </div>

        <?php
        $wpdate_wpcy_active = class_exists( 'Wenpai_Admin_UI', false ) && method_exists( 'Wenpai_Admin_UI', 'is_required_plugin_active' )
            ? Wenpai_Admin_UI::is_required_plugin_active( 'wp-china-yes' )
            : WPDate_Admin::is_wpcy_active();
        $wpdate_follow_on   = ! empty( $follow_wpcy_node );
        $wpdate_wl_flag     = ! empty( $wpdate_whitelabel );
        ?>
        <div class="field wenpai-field--center<?php echo $wpdate_wpcy_active ? '' : ' is-disabled'; ?>" data-wenpai-requires-plugin="wp-china-yes" data-wenpai-plugin-locked="<?php echo $wpdate_wpcy_active ? '0' : '1'; ?>">
            <div class="field-label" id="wpdate-follow-wpcy-node-t">
                <span><?php esc_html_e( '跟随文派叶子节点策略', 'wpdate-calendar' ); ?></span>
                <?php echo Wenpai_Admin_UI::tip_html( __( '启用文派叶子后自动协同国内与海外优选日历网关节点并继承全套白标；本地离线万年历、法定节假日快照与手动切换网关始终免费。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <?php
                echo Wenpai_Admin_Settings::switch_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part.
                    array(
                        'name'       => 'wpdate_follow_wpcy_node',
                        'id'         => 'wpdate-follow-wpcy-node',
                        'checked'    => $wpdate_follow_on,
                        'disabled'   => ! $wpdate_wpcy_active,
                        'labelledby' => 'wpdate-follow-wpcy-node-t',
                    )
                );
                ?>
            </div>
        </div>
        <?php
        Wenpai_Admin_UI::unlock_gate(
            array(
                'requires_plugin' => 'wp-china-yes',
                'feature_title'   => __( '跟随文派叶子节点策略与全套白标', 'wpdate-calendar' ),
                'feature_desc'    => __( '启用文派叶子后自动匹配优选日历网关节点、汇总快照健康状态并继承全套白标；本地离线万年历与手动切换网关保持免费。', 'wpdate-calendar' ),
                'inline'          => true,
                'whitelabel'      => $wpdate_wl_flag,
            )
        );
        ?>

        <div class="field wenpai-field--center">
            <div class="field-label" id="wpdate-work-hours-t">
                <span><?php esc_html_e( '默认每日工作时段', 'wpdate-calendar' ); ?></span>
                <?php echo Wenpai_Admin_UI::tip_html( __( '供 wpdate_add_work_hours() 与只读工作时长推算接口使用，按北京时间（Asia/Shanghai）计算。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <div class="wpdate-time-range" role="group" aria-labelledby="wpdate-work-hours-t">
                    <input type="time" id="wpdate-work-start" name="wpdate_work_start" value="<?php echo esc_attr( $work_start ); ?>" aria-label="<?php esc_attr_e( '开始时间', 'wpdate-calendar' ); ?>" />
                    <span class="meta"><?php esc_html_e( '至', 'wpdate-calendar' ); ?></span>
                    <input type="time" id="wpdate-work-end" name="wpdate_work_end" value="<?php echo esc_attr( $work_end ); ?>" aria-label="<?php esc_attr_e( '结束时间', 'wpdate-calendar' ); ?>" />
                </div>
            </div>
        </div>

        <?php if ( $has_woo ) : ?>
            <div class="field wenpai-field--center">
                <div class="field-label" id="wpdate-woo-notice-t">
                    <span><?php esc_html_e( 'WooCommerce 商品页假期物流提示', 'wpdate-calendar' ); ?></span>
                    <?php echo Wenpai_Admin_UI::tip_html( __( '节前 3 天及法定休假期间在商品购买按钮上方自动显示停发与恢复发货日期提示。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
                </div>
                <div class="field-ctl">
                    <?php
                    echo Wenpai_Admin_Settings::switch_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part.
                        array(
                            'name'       => 'wpdate_woo_shipping_notice',
                            'id'         => 'wpdate-woo-shipping-notice',
                            'checked'    => $woo_notice,
                            'labelledby' => 'wpdate-woo-notice-t',
                        )
                    );
                    ?>
                </div>
            </div>
        <?php else : ?>
            <input type="hidden" name="wpdate_woo_shipping_notice" value="<?php echo $woo_notice ? '1' : '0'; ?>" />
        <?php endif; ?>

        <div class="field">
            <div class="field-label">
                <label for="wpdate-custom-overrides"><?php esc_html_e( '自定义特例规则', 'wpdate-calendar' ); ?></label>
                <?php echo Wenpai_Admin_UI::tip_html( __( '每行一条，格式为「日期或区间 | 名称 | 休或班」，例如：2027-02-02..2027-02-04 | 春节物流提前停发 | 休。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <textarea id="wpdate-custom-overrides" name="wpdate_custom_overrides" rows="4" placeholder="2027-02-02..2027-02-04 | 春节物流提前停发 | 休" aria-describedby="wpdate-overrides-help"><?php echo esc_textarea( $custom_overrides ); ?></textarea>
                <p class="field-help" id="wpdate-overrides-help"><?php esc_html_e( '特例优先于法定休班表，将改变全站工作日结果。', 'wpdate-calendar' ); ?></p>
            </div>
        </div>

        <?php
        Wenpai_Admin_UI::card_foot(
            array(
                'actions' => array(
                    array(
                        'label'   => __( '保存设置', 'wpdate-calendar' ),
                        'variant' => 'primary',
                        'type'    => 'submit',
                    ),
                ),
            )
        );
        Wenpai_Admin_UI::card_close();
        Wenpai_Admin_UI::savebar();
        ?>
    </form>

    <?php
    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '数据版本与手动校验', 'wpdate-calendar' ),
            'icon'  => 'refresh',
            'tip'   => __( '对比本地内置快照与远端公共网关发布版本，校验 SHA-256 摘要与国务院来源字段。', 'wpdate-calendar' ),
        )
    );

    Wenpai_Admin_UI::status_list(
        array(
            'compact' => true,
            'items'   => array(
                array(
                    'label' => __( '本地内置年份', 'wpdate-calendar' ),
                    'value' => '' !== $wpdate_bundled_list ? $wpdate_bundled_list : __( '无', 'wpdate-calendar' ),
                ),
                array(
                    'label'      => __( '远端日历版本', 'wpdate-calendar' ),
                    'value_html' => '<span id="wpdate-remote-release">' . esc_html( $wpdate_remote_release ) . '</span>',
                ),
                array(
                    'label'      => __( '最近校验时间', 'wpdate-calendar' ),
                    'value_html' => '<span id="wpdate-last-sync">' . esc_html( $wpdate_last_sync ) . '</span>',
                ),
                array(
                    'label'      => __( '当前生效数据源', 'wpdate-calendar' ),
                    'value_html' => '<span id="wpdate-active-source">' . esc_html( $wpdate_active_source ) . '</span>',
                ),
            ),
        )
    );
    ?>
    <div class="card-foot start">
        <div class="wpdate-sync-bar">
            <button type="button" id="wpdate-manual-sync-btn" class="btn btn-secondary"><?php esc_html_e( '立即刷新并校验远端日历', 'wpdate-calendar' ); ?></button>
            <span id="wpdate-sync-feedback" class="meta" aria-live="polite"></span>
        </div>
    </div>
    <?php
    Wenpai_Admin_UI::card_close();

    Wenpai_Admin_UI::disclosure(
        array(
            'title'        => __( '本地快照校验摘要', 'wpdate-calendar' ),
            'meta'         => $wpdate_bundled_list,
            'icon'         => 'server',
            'open'         => false,
            'body_html'    => '<pre class="wpdate-json-pre"><code id="wpdate-snapshot-json">' . esc_html( $wpdate_snapshot_json ) . '</code></pre>',
            'control_html' => Wenpai_Admin_UI::copy_button_html(
                array(
                    'text'    => $wpdate_snapshot_json,
                    'label'   => __( '复制快照摘要', 'wpdate-calendar' ),
                    'variant' => 'secondary',
                    'class'   => 'btn-sm',
                )
            ),
            'note'         => __( '包含本地内置年份的 SHA-256 摘要前缀与当前同步记录。', 'wpdate-calendar' ),
        )
    );
    ?>
</div>
