<?php
/**
 * WPDate Lunar & Solar Term Engine (1900-01-31 to 2100-12-31, Asia/Shanghai).
 *
 * Uses the 201-year HKO-verified lunar month bitmask table and Jean Meeus
 * apparent geocentric solar longitude for 24 solar terms.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Lunar {

    /**
     * 1900-2100 lunar year bitmasks (201 entries).
     * Bit 16 (0x10000): leap month has 30 days (1) or 29 days (0).
     * Bits 15..4 (0x8000..0x0010): months 1..12 have 30 days (1) or 29 days (0).
     * Bits 3..0 (0x000f): leap month number (1..12, 0 if none).
     *
     * @var array<int, int>
     */
    private static $lunar_info = array(
        0x04bd8, 0x04ae0, 0x0a570, 0x054d5, 0x0d260, 0x0d950, 0x16554, 0x056a0, 0x09ad0, 0x055d2, // 1900-1909
        0x04ae0, 0x0a5b6, 0x0a4d0, 0x0d250, 0x1d255, 0x0b540, 0x0d6a0, 0x0ada2, 0x095b0, 0x14977, // 1910-1919
        0x04970, 0x0a4b0, 0x0b4b5, 0x06a50, 0x06d40, 0x1ab54, 0x02b60, 0x09570, 0x052f2, 0x04970, // 1920-1929
        0x06566, 0x0d4a0, 0x0ea50, 0x06e95, 0x05ad0, 0x02b60, 0x186e3, 0x092e0, 0x1c8d7, 0x0c950, // 1930-1939
        0x0d4a0, 0x1d8a6, 0x0b550, 0x056a0, 0x1a5b4, 0x025d0, 0x092d0, 0x0d2b2, 0x0a950, 0x0b557, // 1940-1949
        0x06ca0, 0x0b550, 0x15355, 0x04da0, 0x0a5b0, 0x14573, 0x052b0, 0x0a9a8, 0x0e950, 0x06aa0, // 1950-1959
        0x0aea6, 0x0ab50, 0x04b60, 0x0aae4, 0x0a570, 0x05260, 0x0f263, 0x0d950, 0x05b57, 0x056a0, // 1960-1969
        0x096d0, 0x04dd5, 0x04ad0, 0x0a4d0, 0x0d4d4, 0x0d250, 0x0d558, 0x0b540, 0x0b6a0, 0x195a6, // 1970-1979
        0x095b0, 0x049b0, 0x0a974, 0x0a4b0, 0x0b27a, 0x06a50, 0x06d40, 0x0af46, 0x0ab60, 0x09570, // 1980-1989
        0x04af5, 0x04970, 0x064b0, 0x074a3, 0x0ea50, 0x06b58, 0x05ac0, 0x0ab60, 0x096d5, 0x092e0, // 1990-1999
        0x0c960, 0x0d954, 0x0d4a0, 0x0da50, 0x07552, 0x056a0, 0x0abb7, 0x025d0, 0x092d0, 0x0cab5, // 2000-2009
        0x0a950, 0x0b4a0, 0x0baa4, 0x0ad50, 0x055d9, 0x04ba0, 0x0a5b0, 0x15176, 0x052b0, 0x0a930, // 2010-2019
        0x07954, 0x06aa0, 0x0ad50, 0x05b52, 0x04b60, 0x0a6e6, 0x0a4e0, 0x0d260, 0x0ea65, 0x0d530, // 2020-2029
        0x05aa0, 0x076a3, 0x096d0, 0x04afb, 0x04ad0, 0x0a4d0, 0x1d0b6, 0x0d250, 0x0d520, 0x0dd45, // 2030-2039
        0x0b5a0, 0x056d0, 0x055b2, 0x049b0, 0x0a577, 0x0a4b0, 0x0aa50, 0x1b255, 0x06d20, 0x0ada0, // 2040-2049
        0x14b63, 0x09370, 0x049f8, 0x04970, 0x064b0, 0x168a6, 0x0ea50, 0x06b20, 0x1a6c4, 0x0aae0, // 2050-2059
        0x0a2e0, 0x0d2e3, 0x0c960, 0x0d557, 0x0d4a0, 0x0da50, 0x05d55, 0x056a0, 0x0a6d0, 0x055d4, // 2060-2069
        0x052d0, 0x0a9b8, 0x0a950, 0x0b4a0, 0x0b6a6, 0x0ad50, 0x055a0, 0x0aba4, 0x0a5b0, 0x052b0, // 2070-2079
        0x0b273, 0x06930, 0x07337, 0x06aa0, 0x0ad50, 0x14b55, 0x04b60, 0x0a570, 0x054e4, 0x0d160, // 2080-2089
        0x0e968, 0x0d520, 0x0daa0, 0x16aa6, 0x056d0, 0x04ae0, 0x0a9d4, 0x0a2d0, 0x0d150, 0x0f252, // 2090-2099
        0x0d520, // 2100
    );

    private static $stems = array( '甲', '乙', '丙', '丁', '戊', '己', '庚', '辛', '壬', '癸' );
    private static $branches = array( '子', '丑', '寅', '卯', '辰', '巳', '午', '未', '申', '酉', '戌', '亥' );
    private static $zodiacs = array( '鼠', '牛', '虎', '兔', '龙', '蛇', '马', '羊', '猴', '鸡', '狗', '猪' );
    private static $months = array( '正', '二', '三', '四', '五', '六', '七', '八', '九', '十', '冬', '腊' );
    private static $days = array(
        '初一', '初二', '初三', '初四', '初五', '初六', '初七', '初八', '初九', '初十',
        '十一', '十二', '十三', '十四', '十五', '十六', '十七', '十八', '十九', '二十',
        '廿一', '廿二', '廿三', '廿四', '廿五', '廿六', '廿七', '廿八', '廿九', '三十',
    );

    private static $solar_terms_by_deg = array(
        0   => '春分', 15  => '清明', 30  => '谷雨', 45  => '立夏', 60  => '小满', 75  => '芒种',
        90  => '夏至', 105 => '小暑', 120 => '大暑', 135 => '立秋', 150 => '处暑', 165 => '白露',
        180 => '秋分', 195 => '寒露', 210 => '霜降', 225 => '立冬', 240 => '小雪', 255 => '大雪',
        270 => '冬至', 285 => '小寒', 300 => '大寒', 315 => '立春', 330 => '雨水', 345 => '惊蛰',
    );

    private static $lunar_festivals = array(
        '1-1'   => '春节',
        '1-15'  => '元宵节',
        '2-2'   => '龙抬头',
        '5-5'   => '端午节',
        '7-7'   => '七夕节',
        '7-15'  => '中元节',
        '8-15'  => '中秋节',
        '9-9'   => '重阳节',
        '10-1'  => '寒衣节',
        '10-15' => '下元节',
        '12-8'  => '腊八节',
        '12-23' => '小年',
    );

    private static $solar_festivals = array(
        '1-1'   => '元旦',
        '2-14'  => '情人节',
        '3-8'   => '妇女节',
        '3-12'  => '植树节',
        '4-1'   => '愚人节',
        '5-1'   => '劳动节',
        '5-4'   => '青年节',
        '6-1'   => '儿童节',
        '7-1'   => '建党节',
        '8-1'   => '建军节',
        '9-10'  => '教师节',
        '10-1'  => '国庆节',
        '12-24' => '平安夜',
        '12-25' => '圣诞节',
    );

    /** @var array<string, array<string, mixed>> */
    private static $cache = array();

    /**
     * Convert a Gregorian date (1900-01-31 .. 2100-12-31) to Lunar DTO.
     *
     * @param int $year  Gregorian year.
     * @param int $month Gregorian month (1..12).
     * @param int $day   Gregorian day (1..31).
     * @return array<string, mixed>|null
     */
    public static function solar_to_lunar( int $year, int $month, int $day ): ?array {
        if ( ! checkdate( $month, $day, $year ) ) {
            return null;
        }
        if ( $year < 1900 || $year > 2100 || ( 1900 === $year && ( 1 === $month && $day < 31 ) ) ) {
            return null;
        }

        $key = sprintf( '%04d-%02d-%02d', $year, $month, $day );
        if ( isset( self::$cache[ $key ] ) ) {
            return self::$cache[ $key ];
        }

        $offset = self::gregorian_to_jdn( $year, $month, $day ) - self::gregorian_to_jdn( 1900, 1, 31 );
        if ( $offset < 0 ) {
            return null;
        }

        $lunar_year = 1900;
        for ( $y = 1900; $y <= 2100; $y++ ) {
            $ydays = self::get_year_days( $y );
            if ( $offset < $ydays ) {
                $lunar_year = $y;
                break;
            }
            $offset -= $ydays;
            if ( 2100 === $y ) {
                return null;
            }
        }

        $leap        = self::get_leap_month( $lunar_year );
        $lunar_month = 1;
        $is_leap     = false;

        for ( $m = 1; $m <= 12; $m++ ) {
            $mdays = self::get_month_days( $lunar_year, $m );
            if ( $offset < $mdays ) {
                $lunar_month = $m;
                $is_leap     = false;
                break;
            }
            $offset -= $mdays;

            if ( $leap === $m ) {
                $ldays = self::get_leap_days( $lunar_year );
                if ( $offset < $ldays ) {
                    $lunar_month = $m;
                    $is_leap     = true;
                    break;
                }
                $offset -= $ldays;
            }
        }

        $lunar_day   = $offset + 1;
        $stem_idx    = ( ( $lunar_year - 4 ) % 10 + 10 ) % 10;
        $branch_idx  = ( ( $lunar_year - 4 ) % 12 + 12 ) % 12;
        $ganzhi      = self::$stems[ $stem_idx ] . self::$branches[ $branch_idx ];
        $zodiac      = self::$zodiacs[ $branch_idx ];
        $month_short = ( $is_leap ? '闰' : '' ) . self::$months[ $lunar_month - 1 ];
        $month_cn    = $month_short . '月';
        $day_cn      = self::$days[ $lunar_day - 1 ];
        $solar_term  = self::get_solar_term( $year, $month, $day );

        $lunar_festival = '';
        if ( ! $is_leap ) {
            $lf_key = $lunar_month . '-' . $lunar_day;
            if ( isset( self::$lunar_festivals[ $lf_key ] ) ) {
                $lunar_festival = self::$lunar_festivals[ $lf_key ];
            }
        }

        // Dynamic Chuxi: last day of the lunar year (29 or 30).
        if ( 12 === $lunar_month ) {
            if ( 12 === $leap && $is_leap && self::get_leap_days( $lunar_year ) === $lunar_day ) {
                $lunar_festival = '除夕';
            } elseif ( 12 !== $leap && ! $is_leap && self::get_month_days( $lunar_year, 12 ) === $lunar_day ) {
                $lunar_festival = '除夕';
            }
        }

        $sf_key         = $month . '-' . $day;
        $solar_festival = isset( self::$solar_festivals[ $sf_key ] ) ? self::$solar_festivals[ $sf_key ] : '';
        $combined       = array_values( array_filter( array( $lunar_festival, $solar_festival ) ) );

        $result = array(
            'year'           => $lunar_year,
            'month'          => $lunar_month,
            'day'            => $lunar_day,
            'is_leap_month'  => $is_leap,
            'leap'           => $is_leap,
            'gan_year'       => self::$stems[ $stem_idx ],
            'zhi_year'       => self::$branches[ $branch_idx ],
            'ganzhi_year'    => $ganzhi,
            'zodiac'         => $zodiac,
            'animal'         => $zodiac,
            'year_cn'        => $ganzhi . $zodiac . '年',
            'month_short'    => $month_short,
            'month_cn'       => $month_cn,
            'day_cn'         => $day_cn,
            'full_cn'        => $ganzhi . $zodiac . '年' . $month_cn . $day_cn,
            'solar_term'     => $solar_term,
            'lunar_festival' => $lunar_festival,
            'solar_festival' => $solar_festival,
            'festival'       => implode( '/', $combined ),
        );

        if ( count( self::$cache ) > 1024 ) {
            self::$cache = array();
        }
        self::$cache[ $key ] = $result;
        return $result;
    }

    /**
     * Exact 24 solar term determination on Beijing Time (UTC+8) calendar date.
     */
    public static function get_solar_term( int $year, int $month, int $day ): string {
        if ( ! checkdate( $month, $day, $year ) ) {
            return '';
        }
        $tz  = new DateTimeZone( 'Asia/Shanghai' );
        $dt0 = new DateTimeImmutable( sprintf( '%04d-%02d-%02d 00:00:00', $year, $month, $day ), $tz );
        $ts0 = $dt0->getTimestamp();
        $l0  = self::apparent_solar_longitude_deg( $ts0 / 86400.0 + 2440587.5 );
        $l1  = self::apparent_solar_longitude_deg( ( $ts0 + 86400 ) / 86400.0 + 2440587.5 );

        if ( $l1 < $l0 ) {
            return '春分';
        }
        $deg = (int) ( ceil( $l0 / 15.0 ) * 15 );
        if ( $deg < 360 && $deg >= $l0 && $deg < $l1 && isset( self::$solar_terms_by_deg[ $deg ] ) ) {
            return self::$solar_terms_by_deg[ $deg ];
        }
        return '';
    }

    /**
     * Format human-readable Chinese relative time with configurable fallback days.
     */
    public static function format_relative_time( int $target_ts, ?int $now_ts = null, int $max_days = 30 ): string {
        $now  = null !== $now_ts ? $now_ts : time();
        $diff = $now - $target_ts;

        if ( abs( $diff ) < 60 ) {
            return '刚刚';
        }
        $future = $diff < 0;
        $sec    = abs( $diff );
        $suffix = $future ? '后' : '前';

        if ( $sec < 3600 ) {
            return (int) floor( $sec / 60 ) . ' 分钟' . $suffix;
        }
        if ( $sec < 86400 ) {
            return (int) floor( $sec / 3600 ) . ' 小时' . $suffix;
        }
        $days = (int) floor( $sec / 86400 );
        if ( 1 === $days ) {
            return $future ? '明天' : '昨天';
        }
        if ( 2 === $days ) {
            return $future ? '后天' : '前天';
        }
        if ( $days <= $max_days ) {
            return $days . ' 天' . $suffix;
        }
        $tz = new DateTimeZone( 'Asia/Shanghai' );
        return ( new DateTimeImmutable( '@' . $target_ts ) )->setTimezone( $tz )->format( 'Y-m-d' );
    }

    private static function apparent_solar_longitude_deg( float $jd ): float {
        $y       = 2000.0 + ( $jd - 2451545.0 ) / 365.25;
        $t_dt    = ( $y - 2000.0 ) / 100.0;
        $delta_t = 62.92 + 32.217 * $t_dt + 55.89 * $t_dt * $t_dt;
        $jde     = $jd + $delta_t / 86400.0;
        $t       = ( $jde - 2451545.0 ) / 36525.0;

        $l0 = 280.46646 + 36000.76983 * $t + 0.0003032 * $t * $t;
        $m  = 357.52911 + 35999.05029 * $t - 0.0001537 * $t * $t;
        $mr = deg2rad( $m );

        $c = ( 1.914602 - 0.004817 * $t - 0.000014 * $t * $t ) * sin( $mr )
            + ( 0.019993 - 0.000101 * $t ) * sin( 2.0 * $mr )
            + 0.000289 * sin( 3.0 * $mr );

        $omega  = 125.04 - 1934.136 * $t;
        $lambda = fmod( $l0 + $c - 0.00569 - 0.00478 * sin( deg2rad( $omega ) ), 360.0 );
        return $lambda < 0.0 ? $lambda + 360.0 : $lambda;
    }

    private static function gregorian_to_jdn( int $y, int $m, int $d ): int {
        $a = intdiv( 14 - $m, 12 );
        $y = $y + 4800 - $a;
        $m = $m + 12 * $a - 3;
        return $d + intdiv( 153 * $m + 2, 5 ) + 365 * $y + intdiv( $y, 4 ) - intdiv( $y, 100 ) + intdiv( $y, 400 ) - 32045;
    }

    public static function get_year_days( int $year ): int {
        $code = self::$lunar_info[ $year - 1900 ];
        $sum  = 348;
        for ( $mask = 0x8000; $mask > 0x0008; $mask >>= 1 ) {
            if ( 0 !== ( $code & $mask ) ) {
                $sum++;
            }
        }
        return $sum + self::get_leap_days( $year );
    }

    public static function get_leap_month( int $year ): int {
        return self::$lunar_info[ $year - 1900 ] & 0x000f;
    }

    public static function get_leap_days( int $year ): int {
        if ( 0 !== self::get_leap_month( $year ) ) {
            return 0 !== ( self::$lunar_info[ $year - 1900 ] & 0x10000 ) ? 30 : 29;
        }
        return 0;
    }

    public static function get_month_days( int $year, int $month ): int {
        return 0 !== ( self::$lunar_info[ $year - 1900 ] & ( 0x10000 >> $month ) ) ? 30 : 29;
    }
}
