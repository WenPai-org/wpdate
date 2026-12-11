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
                <p class="wpdate-subtitle">中国农历、二十四节气与国务院法定节假日调休工作日服务 · v<?php echo esc_html( WPDATE_VERSION ); ?></p>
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
        <a href="<?php echo esc_url( admin_url( 'options-general.php?page=' . WPDate_Admin::MENU_SLUG . '&tab=developer' ) ); ?>" class="wpdate-tab <?php echo 'developer' === $active_tab ? 'is-active' : ''; ?>">接口与短代码</a>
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
                        <label for="wpdate-gateway-mode">公共日历网关线路</label>
                        <small>用于同步国务院年度法定节假日与调休补班数据，断网时自动回退本地内置快照。</small>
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
            </div>

            <div class="wpdate-actions">
                <button type="submit" class="wpdate-btn wpdate-btn-primary">保存设置</button>
            </div>
        </form>
    <?php else : ?>
        <div class="wpdate-card">
            <h2 class="wpdate-section-title">WordPress REST 路由与公共网关调用参考</h2>
            <p class="wpdate-section-desc">以下只读接口可直接供站群主题、小程序、企业工单 SLA 时钟与自动化脚本调用。</p>

            <?php
            $snippets = array(
                '单日公农历与休班查询' => $rest_base . '/day?date=2026-02-14',
                '区间工作日与调休统计' => $rest_base . '/workdays?start=2026-02-14&end=2026-02-28',
                '跨节假日工作时长推算' => $rest_base . '/workdays?start_datetime=2026-02-14%2016:30:00&add_hours=2',
                '整年国务院节假日快照' => $rest_base . '/year/2026',
                '文派公共日历静态主源' => 'https://api.wpcy.com/date/v1/cn/latest.json',
                '文派公共日历海外镜像' => 'https://api.wpcy.net/date/v1/cn/latest.json',
                '文章内短代码调用示例' => '[wpdate_today]  [lunar_date format="%date% (%lunar%)"]  [wpdate_calendar year="2026" month="2"]',
                'PHP 开发者函数示例'   => "wpdate_is_workday('2026-02-14'); // true (春节前周六调休补班)",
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
