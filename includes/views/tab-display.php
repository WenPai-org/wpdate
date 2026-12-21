<?php
/**
 * WPDate Admin Tab Partial: Display and Calendar (`display`).
 *
 * @package WPDate
 * @var bool                 $enable_lunar
 * @var bool                 $enable_rel
 * @var bool                 $admin_greet
 * @var string               $format
 * @var string               $script_variant
 * @var array<string, mixed> $items
 * @var string               $sample_text
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

Wenpai_Admin_Shell::page_head( __( '显示与历法', 'wpdate-calendar' ) );
?>
<form action="<?php echo esc_url( admin_url( 'options.php' ) ); ?>" method="post" class="wenpai-stack">
    <?php settings_fields( WPDate_Admin::OPTION_GROUP_DISPLAY ); ?>
    <input type="hidden" name="wpdate_return_tab" value="display" />

    <?php
    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '文章日期增强', 'wpdate-calendar' ),
            'icon'  => 'eye',
            'tip'   => __( '控制前台文章与页面发布日期的农历、节气与相对时间展示。', 'wpdate-calendar' ),
        )
    );
    ?>
    <div class="field wenpai-field--center">
        <div class="field-label" id="wpdate-enable-lunar-t">
            <span><?php esc_html_e( '文章日期增强', 'wpdate-calendar' ); ?></span>
            <?php echo Wenpai_Admin_UI::tip_html( __( '在前台文章日期旁展示农历、节气或休班标识，自动跳过订阅源、只读接口与机器时间属性。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
        </div>
        <div class="field-ctl">
            <?php
            echo Wenpai_Admin_Settings::switch_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part.
                array(
                    'name'       => 'wplc_enable_lunar',
                    'id'         => 'wpdate-enable-lunar',
                    'checked'    => $enable_lunar,
                    'labelledby' => 'wpdate-enable-lunar-t',
                )
            );
            ?>
        </div>
    </div>

    <div id="wpdate-lunar-subconfig" class="wpdate-subconfig" data-wenpai-depends-on="wplc_enable_lunar" data-wenpai-depends-value="1"<?php echo $enable_lunar ? '' : ' hidden'; ?>>
        <div class="field wenpai-field--center">
            <div class="field-label" id="wpdate-rel-time-t">
                <span><?php esc_html_e( '相对时间美化', 'wpdate-calendar' ); ?></span>
                <?php echo Wenpai_Admin_UI::tip_html( __( '近期发布时间自动显示为「3 分钟前」「昨天」，超过 30 天自动恢复标准公历日期。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <?php
                echo Wenpai_Admin_Settings::switch_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part.
                    array(
                        'name'       => 'wpdate_enable_relative_time',
                        'id'         => 'wpdate-enable-relative-time',
                        'checked'    => $enable_rel,
                        'labelledby' => 'wpdate-rel-time-t',
                    )
                );
                ?>
            </div>
        </div>

        <div class="field">
            <div class="field-label">
                <label for="wpdate-display-format"><?php esc_html_e( '显示模板', 'wpdate-calendar' ); ?></label>
                <?php echo Wenpai_Admin_UI::tip_html( __( '支持模板变量：%date%、%relative%、%lunar%、%lunar_year%、%lunar_month%、%lunar_day%、%zodiac%、%solar_term%、%festival%、%holiday_badge%。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <input type="text" id="wpdate-display-format" name="wplc_display_format" value="<?php echo esc_attr( $format ); ?>" />
                <div class="wpdate-preview-wrap">
                    <div class="wenpai-preview wenpai-preview--line" aria-live="polite">
                        <div class="wenpai-preview__row">
                            <span class="wenpai-preview__k"><?php esc_html_e( '实时预览', 'wpdate-calendar' ); ?></span>
                            <span class="wenpai-preview__v" id="lunar_date_preview"><?php echo esc_html( $sample_text ); ?></span>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="field">
            <div class="field-label" id="wpdate-items-t">
                <span><?php esc_html_e( '参与组合的元素', 'wpdate-calendar' ); ?></span>
                <?php echo Wenpai_Admin_UI::tip_html( __( '选择在 %lunar% 与节庆变量中参与拼接的农历及节气字段。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
            </div>
            <div class="field-ctl">
                <input type="hidden" name="wplc_display_items[_present]" value="1" />
                <div class="wpdate-checks" role="group" aria-labelledby="wpdate-items-t" aria-describedby="wpdate-items-help">
                    <?php
                    $wpdate_check_labels = array(
                        'year'           => __( '干支纪年', 'wpdate-calendar' ),
                        'month'          => __( '农历月份（含闰月）', 'wpdate-calendar' ),
                        'day'            => __( '农历初几', 'wpdate-calendar' ),
                        'zodiac'         => __( '生肖属相', 'wpdate-calendar' ),
                        'lunar_festival' => __( '传统农历节日', 'wpdate-calendar' ),
                        'solar_festival' => __( '公历纪念节日', 'wpdate-calendar' ),
                        'solar_term'     => __( '二十四节气', 'wpdate-calendar' ),
                    );
                    foreach ( $wpdate_check_labels as $wpdate_ck => $wpdate_clabel ) :
                        ?>
                        <label class="wpdate-check-item">
                            <input type="checkbox" name="wplc_display_items[<?php echo esc_attr( $wpdate_ck ); ?>]" value="1"<?php checked( ! empty( $items[ $wpdate_ck ] ) ); ?> />
                            <span><?php echo esc_html( $wpdate_clabel ); ?></span>
                        </label>
                    <?php endforeach; ?>
                </div>
                <p class="field-help" id="wpdate-items-help"><?php esc_html_e( '全部取消勾选时，组合变量不输出农历与节庆文字。', 'wpdate-calendar' ); ?></p>
            </div>
        </div>
    </div>
    <?php Wenpai_Admin_UI::card_close(); ?>

    <?php
    Wenpai_Admin_UI::card_open(
        array(
            'title' => __( '字形与后台提示', 'wpdate-calendar' ),
            'icon'  => 'equalizer',
        )
    );
    ?>
    <div class="field wenpai-field--center">
        <div class="field-label">
            <label for="wpdate-script-variant"><?php esc_html_e( '历法文字简繁字形', 'wpdate-calendar' ); ?></label>
            <?php echo Wenpai_Admin_UI::tip_html( __( '默认跟随 WordPress 站点语言环境自动切换简体中文与港澳台繁体历法专名（如惊蛰 / 驚蟄、谷雨 / 穀雨）。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
        </div>
        <div class="field-ctl">
            <select id="wpdate-script-variant" name="wpdate_script_variant">
                <option value="auto"<?php selected( $script_variant, 'auto' ); ?>><?php esc_html_e( '跟随站点语言自动适配', 'wpdate-calendar' ); ?></option>
                <option value="hans"<?php selected( $script_variant, 'hans' ); ?>><?php esc_html_e( '固定使用简体中文', 'wpdate-calendar' ); ?></option>
                <option value="hant"<?php selected( $script_variant, 'hant' ); ?>><?php esc_html_e( '固定使用繁体中文', 'wpdate-calendar' ); ?></option>
            </select>
        </div>
    </div>

    <div class="field wenpai-field--center">
        <div class="field-label" id="wpdate-admin-greet-t">
            <span><?php esc_html_e( '仪表盘今日农历提示', 'wpdate-calendar' ); ?></span>
            <?php echo Wenpai_Admin_UI::tip_html( __( '在后台仪表盘首页顶部安静显示当日农历、节气与法定休班状态。', 'wpdate-calendar' ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part. ?>
        </div>
        <div class="field-ctl">
            <?php
            echo Wenpai_Admin_Settings::switch_html( // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped -- kit helper escapes every part.
                array(
                    'name'       => 'wplc_show_lunar_in_admin',
                    'id'         => 'wpdate-show-lunar-in-admin',
                    'checked'    => $admin_greet,
                    'labelledby' => 'wpdate-admin-greet-t',
                )
            );
            ?>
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
