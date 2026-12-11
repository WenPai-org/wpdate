<?php
/**
 * WPDate Admin Settings View Template.
 *
 * @package WPDate
 * @var string               $active_tab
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
 * @var string               $sample_text
 * @var string               $rest_base
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}
?>
<div class="wrap wpdate-admin-app">
    <header class="wpdate-header">
        <div class="wpdate-title-group">
            <svg class="wpdate-icon" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true">
                <rect x="3" y="4" width="18" height="18" rx="2"></rect>
                <line x1="16" y1="2" x2="16" y2="6"></line>
                <line x1="8" y1="2" x2="8" y2="6"></line>
                <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <div>
                <h1 class="wpdate-heading">文派日历</h1>
                <p class="wpdate-subtitle">中国农历、二十四节气、前台日历挂件与国务院法定节假日调休工作日服务 · v<?php echo esc_html( WPDATE_VERSION ); ?></p>
            </div>
        </div>
        <div class="wpdate-status-pill">
            <?php
            $years_label = ! empty( $summary['bundled_years'] ) ? implode( ' / ', $summary['bundled_years'] ) : '未发现快照';
            echo esc_html( '内置快照：' . $years_label );
            ?>
        </div>
    </header>

    <nav class="wpdate-tabs" aria-label="文派日历设置分区">
        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . WPDate_Admin::MENU_SLUG . '&tab=display' ) ); ?>" class="wpdate-tab <?php echo 'display' === $active_tab ? 'is-active' : ''; ?>">日历与显示</a>
        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . WPDate_Admin::MENU_SLUG . '&tab=gateway' ) ); ?>" class="wpdate-tab <?php echo 'gateway' === $active_tab ? 'is-active' : ''; ?>">节假日与网关</a>
        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . WPDate_Admin::MENU_SLUG . '&tab=developer' ) ); ?>" class="wpdate-tab <?php echo 'developer' === $active_tab ? 'is-active' : ''; ?>">挂件与接口</a>
    </nav>

    <?php if ( 'developer' !== $active_tab ) : ?>
        <form action="options.php" method="post" class="wpdate-card">
            <?php settings_fields( WPDate_Admin::OPTION_GROUP ); ?>

            <div class="wpdate-panel" <?php echo 'display' !== $active_tab ? 'hidden' : ''; ?>>
                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <span>启用文章日期增强</span>
                        <small>在前台文章日期旁展示农历、节气或休班标识，自动跳过 RSS、REST 与机器时间属性。</small>
                    </div>
                    <div class="wpdate-control">
                        <label class="wpdate-switch">
                            <input type="checkbox" id="wpdate-enable-lunar" name="wplc_enable_lunar" value="1" <?php checked( $enable_lunar ); ?>>
                            <span class="wpdate-slider"></span>
                        </label>
                    </div>
                </div>

                <div id="wpdate-lunar-subconfig" class="wpdate-subconfig" <?php echo ! $enable_lunar ? 'hidden' : ''; ?>>
                    <div class="wpdate-row">
                        <div class="wpdate-label">
                            <span>启用相对时间美化</span>
                            <small>近期发布时间自动显示为「3 分钟前」「昨天」，超过 30 天自动回退标准日期。</small>
                        </div>
                        <div class="wpdate-control">
                            <label class="wpdate-switch">
                                <input type="checkbox" name="wpdate_enable_relative_time" value="1" <?php checked( $enable_rel ); ?>>
                                <span class="wpdate-slider"></span>
                            </label>
                        </div>
                    </div>

                    <div class="wpdate-row">
                        <div class="wpdate-label">
                            <label for="wpdate-display-format">显示模板</label>
                            <small>支持变量：<code>%date%</code> <code>%relative%</code> <code>%lunar%</code> <code>%lunar_year%</code> <code>%lunar_month%</code> <code>%lunar_day%</code> <code>%zodiac%</code> <code>%solar_term%</code> <code>%festival%</code> <code>%holiday_badge%</code></small>
                        </div>
                        <div class="wpdate-control">
                            <input type="text" id="wpdate-display-format" name="wplc_display_format" value="<?php echo esc_attr( $format ); ?>" class="wpdate-input">
                            <div class="wpdate-preview-box">
                                <span class="wpdate-preview-tag">实时预览</span>
                                <span id="lunar_date_preview"><?php echo esc_html( $sample_text ); ?></span>
                            </div>
                        </div>
                    </div>

                    <div class="wpdate-row">
                        <div class="wpdate-label">
                            <span>参与组合的元素</span>
                            <small>勾选需要在模板中生效的农历与节庆字段。</small>
                        </div>
                        <div class="wpdate-control wpdate-checks">
                            <?php
                            $check_labels = array(
                                'year'           => '干支纪年',
                                'month'          => '农历月份（含闰月）',
                                'day'            => '农历初几',
                                'zodiac'         => '生肖属相',
                                'lunar_festival' => '传统农历节日',
                                'solar_festival' => '公历纪念节日',
                                'solar_term'     => '二十四节气',
                            );
                            foreach ( $check_labels as $ck => $clabel ) :
                                ?>
                                <label class="wpdate-check-item">
                                    <input type="checkbox" name="wplc_display_items[<?php echo esc_attr( $ck ); ?>]" value="1" <?php checked( ! empty( $items[ $ck ] ) ); ?>>
                                    <span><?php echo esc_html( $clabel ); ?></span>
                                </label>
                            <?php endforeach; ?>
                        </div>
                    </div>
                </div>

                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <label for="wpdate-script-variant">历法文字简繁字形</label>
                        <small>默认跟随 WordPress 站点语言环境自动适配简体中文与港澳台繁体专名。</small>
                    </div>
                    <div class="wpdate-control">
                        <select id="wpdate-script-variant" name="wpdate_script_variant" class="wpdate-select">
                            <option value="auto" <?php selected( $script_variant, 'auto' ); ?>>跟随站点语言自动适配（zh_TW / zh_HK 自动繁体）</option>
                            <option value="hans" <?php selected( $script_variant, 'hans' ); ?>>固定使用简体中文（农历 / 惊蛰 / 谷雨）</option>
                            <option value="hant" <?php selected( $script_variant, 'hant' ); ?>>固定使用繁体中文（農曆 / 驚蟄 / 穀雨）</option>
                        </select>
                    </div>
                </div>

                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <span>仪表盘今日农历提示</span>
                        <small>在后台仪表盘首页顶部安静显示当日农历、节气与法定休班状态。</small>
                    </div>
                    <div class="wpdate-control">
                        <label class="wpdate-switch">
                            <input type="checkbox" name="wplc_show_lunar_in_admin" value="1" <?php checked( $admin_greet ); ?>>
                            <span class="wpdate-slider"></span>
                        </label>
                    </div>
                </div>
            </div>

            <div class="wpdate-panel" <?php echo 'gateway' !== $active_tab ? 'hidden' : ''; ?>>
                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <label for="wpdate-region-mode">法定休班地域模式</label>
                        <small>面向港澳台或海外华人的站点可切为纯农历模式，隐藏中国大陆周末调休补班角标。</small>
                    </div>
                    <div class="wpdate-control">
                        <select id="wpdate-region-mode" name="wpdate_region_mode" class="wpdate-select">
                            <option value="cn_statutory" <?php selected( $region_mode, 'cn_statutory' ); ?>>中国大陆国务院法定节假日与调休补班（默认）</option>
                            <option value="lunar_only" <?php selected( $region_mode, 'lunar_only' ); ?>>纯农历与二十四节气模式（隐藏大陆法定休/班角标）</option>
                        </select>
                    </div>
                </div>

                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <label for="wpdate-gateway-mode">公共日历网关线路</label>
                        <small>用于同步年度法定节假日与按需加载月度黄历分片，断网时自动回退本地快照。</small>
                    </div>
                    <div class="wpdate-control">
                        <select id="wpdate-gateway-mode" name="wpdate_gateway_mode" class="wpdate-select">
                            <option value="auto" <?php selected( $gateway_mode, 'auto' ); ?>>自动主备切换（国内 api.wpcy.com 优先，失败转海外 api.wpcy.net）</option>
                            <option value="primary" <?php selected( $gateway_mode, 'primary' ); ?>>国内主网关（https://api.wpcy.com/date/v1）</option>
                            <option value="mirror" <?php selected( $gateway_mode, 'mirror' ); ?>>海外镜像优先（https://api.wpcy.net/date/v1）</option>
                            <option value="mirror_only" <?php selected( $gateway_mode, 'mirror_only' ); ?>>仅使用海外镜像（https://api.wpcy.net/date/v1）</option>
                        </select>
                    </div>
                </div>

                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <span>日历数据版本与手动校验</span>
                        <small>对比本地内置快照与远端公共网关发布版本，校验 SHA-256 摘要与国务院来源字段。</small>
                    </div>
                    <div class="wpdate-control">
                        <div class="wpdate-version-grid">
                            <div>
                                <span class="wpdate-meta-key">本地内置年份</span>
                                <span class="wpdate-meta-val"><?php echo esc_html( implode( ', ', $summary['bundled_years'] ) ?: '无' ); ?></span>
                            </div>
                            <div>
                                <span class="wpdate-meta-key">远端日历版本</span>
                                <span class="wpdate-meta-val" id="wpdate-remote-release"><?php echo esc_html( $summary['remote_release'] ?: '尚未拉取（使用本地快照）' ); ?></span>
                            </div>
                            <div>
                                <span class="wpdate-meta-key">最近校验时间</span>
                                <span class="wpdate-meta-val" id="wpdate-last-sync"><?php echo esc_html( $summary['last_status']['last_sync_at'] ?? '尚未触发远端同步' ); ?></span>
                            </div>
                            <div>
                                <span class="wpdate-meta-key">当前生效数据源</span>
                                <span class="wpdate-meta-val" id="wpdate-active-source"><?php echo esc_html( $summary['last_status']['source'] ?? 'bundled' ); ?></span>
                            </div>
                        </div>
                        <div class="wpdate-sync-actions">
                            <button type="button" id="wpdate-manual-sync-btn" class="wpdate-btn wpdate-btn-secondary">立即刷新并校验远端日历</button>
                            <span id="wpdate-sync-feedback" class="wpdate-sync-feedback" aria-live="polite"></span>
                        </div>
                        <details class="wpdate-fold">
                            <summary>查看本地快照校验摘要</summary>
                            <pre class="wpdate-code-block"><?php echo esc_html( (string) json_encode( $summary, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ); ?></pre>
                        </details>
                    </div>
                </div>

                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <span>默认每日工作时段</span>
                        <small>供 <code>wpdate_add_work_hours()</code> 与 REST 工作时长计算接口使用（北京时间 Asia/Shanghai）。</small>
                    </div>
                    <div class="wpdate-control wpdate-time-range">
                        <input type="time" name="wpdate_work_start" value="<?php echo esc_attr( $work_start ); ?>" class="wpdate-time-input">
                        <span>至</span>
                        <input type="time" name="wpdate_work_end" value="<?php echo esc_attr( $work_end ); ?>" class="wpdate-time-input">
                    </div>
                </div>

                <?php if ( $has_woo ) : ?>
                    <div class="wpdate-row">
                        <div class="wpdate-label">
                            <span>WooCommerce 商品页假期物流提示</span>
                            <small>节前 3 天及法定休假期间在商品购买按钮上方自动显示停发与恢复发货日期提示。</small>
                        </div>
                        <div class="wpdate-control">
                            <label class="wpdate-switch">
                                <input type="checkbox" name="wpdate_woo_shipping_notice" value="1" <?php checked( $woo_notice ); ?>>
                                <span class="wpdate-slider"></span>
                            </label>
                        </div>
                    </div>
                <?php endif; ?>

                <div class="wpdate-row">
                    <div class="wpdate-label">
                        <label for="wpdate-custom-overrides">站点自定义休班覆写（可选）</label>
                        <small>用于电商提前停发快递或店庆休假，优先级高于默认法定表。</small>
                    </div>
                    <div class="wpdate-control">
                        <details class="wpdate-fold" <?php echo '' !== trim( $custom_overrides ) ? 'open' : ''; ?>>
                            <summary>展开编辑自定义休/班日期区间</summary>
                            <textarea id="wpdate-custom-overrides" name="wpdate_custom_overrides" rows="4" class="wpdate-input" placeholder="2027-02-02..2027-02-04 | 春节物流提前停发 | 休"><?php echo esc_textarea( $custom_overrides ); ?></textarea>
                        </details>
                    </div>
                </div>
            </div>

            <div class="wpdate-actions">
                <button type="submit" class="wpdate-btn wpdate-btn-primary">保存设置</button>
            </div>
        </form>
    <?php else : ?>
        <div class="wpdate-card">
            <h2 class="wpdate-section-title">前台挂件、WordPress REST 路由与公共日历网关参考</h2>
            <p class="wpdate-section-desc">支持古腾堡原生区块（搜索「文派日历」）、经典侧栏小工具与以下短代码或只读接口。</p>

            <?php
            $snippets = array(
                '挂件 1 · 今日日历卡片（可选开启现代宜忌）' => '[wpdate_today_card show_almanac="0" theme="light"]',
                '挂件 2 · 紧凑迷你月历（客户端无刷新翻月）' => '[wpdate_calendar year="2026" month="2" theme="light"]',
                '挂件 3 · 假期倒计时与店铺营业提示条'       => '[wpdate_holiday_banner mode="auto" lead_days="7"]',
                'REST · 单日公农历与休班查询'               => $rest_base . '/day?date=2026-02-14',
                'REST · 跨节假日工作时长推算'               => $rest_base . '/workdays?start_datetime=2026-02-14%2016:30:00&add_hours=2',
                '公共网关 · 滚动三年国务院调休静态源'       => 'https://api.wpcy.com/date/v1/cn/latest.json',
                '公共网关 · 月度全量历法与现代黄历分片'     => 'https://api.wpcy.com/date/v1/almanac/2026/02.json',
                '公共网关 · OpenAPI 3.1 机器可读规范'       => 'https://api.wpcy.com/date/v1/openapi.json',
            );
            foreach ( $snippets as $title => $code ) :
                ?>
                <div class="wpdate-snippet-card">
                    <div class="wpdate-snippet-label"><?php echo esc_html( $title ); ?></div>
                    <div class="wpdate-snippet-bar">
                        <code class="wpdate-snippet-code"><?php echo esc_html( $code ); ?></code>
                        <button type="button" class="wpdate-copy-btn" data-copy="<?php echo esc_attr( $code ); ?>">复制</button>
                    </div>
                </div>
            <?php endforeach; ?>

            <footer class="wpdate-footer-links">
                <a href="https://wpcy.com/date" target="_blank" rel="noopener noreferrer">文派日历主页（wpcy.com/date）</a>
                <span>·</span>
                <a href="https://wenpai.org" target="_blank" rel="noopener noreferrer">文派开源（wenpai.org）</a>
            </footer>
        </div>
    <?php endif; ?>
</div>
