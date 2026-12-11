<?php
/**
 * WPDate Regional Holiday Policy & Simplified/Traditional Chinese Converter.
 *
 * Supports:
 * 1. Regional holiday modes:
 *    - `cn_statutory`: Mainland China State Council holidays & weekend makeup workdays (default)
 *    - `lunar_only`: Pure lunar & solar-term mode (hides mainland statutory makeup tags for HK/TW/overseas sites)
 * 2. Script variants (`auto` via WordPress `zh_TW`/`zh_HK` locale, `hans`, or `hant`).
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_I18n {

    /**
     * Exact Simplified -> Traditional mapping for lunar, astronomical, and calendar UI terms.
     *
     * @var array<string, string>
     */
    private static $hans_to_hant = array(
        '农历'       => '農曆',
        '闰'         => '閏',
        '腊'         => '臘',
        '惊蛰'       => '驚蟄',
        '谷雨'       => '穀雨',
        '小满'       => '小滿',
        '芒种'       => '芒種',
        '处暑'       => '處暑',
        '小雪'       => '小雪',
        '大雪'       => '大雪',
        '春节'       => '春節',
        '元宵节'     => '元宵節',
        '龙抬头'     => '龍抬頭',
        '端午节'     => '端午節',
        '七夕节'     => '七夕節',
        '中元节'     => '中元節',
        '中秋节'     => '中秋節',
        '重阳节'     => '重陽節',
        '寒衣节'     => '寒衣節',
        '下元节'     => '下元節',
        '腊八节'     => '臘八節',
        '妇女节'     => '婦女節',
        '植树节'     => '植樹節',
        '愚人节'     => '愚人節',
        '劳动节'     => '勞動節',
        '青年节'     => '青年節',
        '儿童节'     => '兒童節',
        '建党节'     => '建黨節',
        '建军节'     => '建軍節',
        '教师节'     => '教師節',
        '国庆节'     => '國慶節',
        '圣诞节'     => '聖誕節',
        '清明节'     => '清明節',
        '龙'         => '龍',
        '马'         => '馬',
        '鸡'         => '雞',
        '猪'         => '豬',
        '调休补班'   => '調休補班',
        '补班工作日' => '補班工作日',
        '法定休假'   => '法定休假',
        '周末休息'   => '週末休息',
        '休息日'     => '休息日',
        '刚刚'       => '剛剛',
        '分钟前'     => '分鐘前',
        '分钟后'     => '分鐘後',
        '小时前'     => '小時前',
        '小时后'     => '小時後',
        '天前'       => '天前',
        '天后'       => '天後',
        '后天'       => '後天',
        '今日宜'     => '今日宜',
        '今日忌'     => '今日忌',
        '距离'       => '距離',
        '还有'       => '還有',
        '上个月'     => '上個月',
        '下个月'     => '下個月',
        '回到今天'   => '回到今天',
        '节气'       => '節氣',
    );

    /**
     * Return active regional holiday mode: 'cn_statutory' or 'lunar_only'.
     */
    public static function get_region_mode(): string {
        if ( ! function_exists( 'get_option' ) ) {
            return 'cn_statutory';
        }
        $mode = (string) get_option( 'wpdate_region_mode', 'cn_statutory' );
        return 'lunar_only' === $mode ? 'lunar_only' : 'cn_statutory';
    }

    /**
     * Check whether mainland statutory holiday & makeup badges should be applied.
     */
    public static function use_cn_statutory(): bool {
        return 'cn_statutory' === self::get_region_mode();
    }

    /**
     * Determine whether Traditional Chinese (`hant`) output should be used.
     */
    public static function is_traditional( ?string $override_variant = null ): bool {
        $variant = $override_variant;
        if ( null === $variant && function_exists( 'get_option' ) ) {
            $variant = (string) get_option( 'wpdate_script_variant', 'auto' );
        }
        if ( 'hant' === $variant ) {
            return true;
        }
        if ( 'hans' === $variant ) {
            return false;
        }

        $locale = '';
        if ( function_exists( 'determine_locale' ) ) {
            $locale = (string) determine_locale();
        } elseif ( function_exists( 'get_locale' ) ) {
            $locale = (string) get_locale();
        }

        return (bool) preg_match( '/^(zh_(TW|HK|MO)|zh-Hant)/i', $locale );
    }

    /**
     * Convert calendar text to Traditional Chinese when `is_traditional()` is active.
     */
    public static function text( string $hans_text, ?string $override_variant = null ): string {
        if ( '' === $hans_text || ! self::is_traditional( $override_variant ) ) {
            return $hans_text;
        }
        return strtr( $hans_text, self::$hans_to_hant );
    }

    /**
     * Localize a Lunar DTO array in-place when Traditional Chinese is active.
     *
     * @param array<string, mixed> $lunar Lunar DTO from WPDate_Lunar.
     * @return array<string, mixed>
     */
    public static function localize_lunar_array( array $lunar, ?string $override_variant = null ): array {
        if ( ! self::is_traditional( $override_variant ) ) {
            return $lunar;
        }
        $fields = array(
            'zodiac',
            'animal',
            'year_cn',
            'month_short',
            'month_cn',
            'day_cn',
            'full_cn',
            'solar_term',
            'lunar_festival',
            'solar_festival',
            'festival',
        );
        foreach ( $fields as $f ) {
            if ( isset( $lunar[ $f ] ) && is_string( $lunar[ $f ] ) ) {
                $lunar[ $f ] = self::text( $lunar[ $f ], 'hant' );
            }
        }
        return $lunar;
    }
}
