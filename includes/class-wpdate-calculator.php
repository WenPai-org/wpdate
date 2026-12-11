<?php
/**
 * WPDate DayInfo Facade, Workday & Business-Hours Calculator.
 *
 * Implements China State Council statutory holiday + weekend makeup workday
 * semantics aligned 100% with DianChat business_clock.py.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Calculator {

    const MAX_RANGE_DAYS = 3660;

    private static $weekday_labels = array(
        1 => '星期一',
        2 => '星期二',
        3 => '星期三',
        4 => '星期四',
        5 => '星期五',
        6 => '星期六',
        7 => '星期日',
    );

    /** @var WPDate_Holiday_Store */
    private $store;

    public function __construct( WPDate_Holiday_Store $store ) {
        $this->store = $store;
    }

    public function get_store(): WPDate_Holiday_Store {
        return $this->store;
    }

    /**
     * Normalize date input to YYYY-MM-DD in Asia/Shanghai, or null if invalid.
     */
    public static function normalize_ymd( ?string $date = null ): ?string {
        $tz = new DateTimeZone( 'Asia/Shanghai' );
        if ( null === $date || '' === trim( $date ) ) {
            return ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y-m-d' );
        }
        $raw = trim( $date );
        if ( preg_match( '/^(\d{4})-(\d{1,2})-(\d{1,2})(?:[ T]\d{1,2}:\d{2}(?::\d{2})?(?:[+-]\d{2}:?\d{2}|Z)?)?$/', $raw, $m ) ) {
            $y = (int) $m[1];
            $mo = (int) $m[2];
            $d = (int) $m[3];
            if ( ! checkdate( $mo, $d, $y ) ) {
                return null;
            }
            return sprintf( '%04d-%02d-%02d', $y, $mo, $d );
        }
        return null;
    }

    /**
     * Build complete day information (Gregorian, Lunar, Solar Term, Statutory Holiday, Workday).
     *
     * @param string|null $date Target YYYY-MM-DD (defaults to today in Asia/Shanghai).
     * @return array<string, mixed>|null
     */
    public function get_day_info( ?string $date = null ): ?array {
        $ymd = self::normalize_ymd( $date );
        if ( null === $ymd ) {
            return null;
        }

        $tz      = new DateTimeZone( 'Asia/Shanghai' );
        $dt      = new DateTimeImmutable( $ymd . ' 12:00:00', $tz );
        $year    = (int) $dt->format( 'Y' );
        $month   = (int) $dt->format( 'n' );
        $day     = (int) $dt->format( 'j' );
        $weekday = (int) $dt->format( 'N' );

        $lookup          = $this->store->get_date_override( $ymd );
        $override        = $lookup['override'];
        $data_source     = $lookup['data_source'];
        $schedule_status = isset( $lookup['schedule_status'] ) ? (string) $lookup['schedule_status'] : 'published';

        $is_weekend          = $weekday >= 6;
        $is_holiday          = false;
        $is_workday_override = false;
        $holiday_name        = '';

        if ( is_array( $override ) ) {
            $holiday_name = class_exists( 'WPDate_I18n' ) ? WPDate_I18n::text( (string) $override['name'] ) : (string) $override['name'];
            if ( true === $override['is_off_day'] ) {
                $is_workday = false;
                $is_holiday = true;
                $day_type   = ! empty( $override['is_custom'] ) ? 'custom_holiday' : 'statutory_holiday';
                $badge      = '休';
            } else {
                $is_workday          = true;
                $is_workday_override = true;
                $day_type            = ! empty( $override['is_custom'] ) ? 'custom_workday' : 'workday_override';
                $badge               = '班';
            }
        } else {
            $is_workday = ! $is_weekend;
            $day_type   = $is_weekend ? 'weekend' : 'workday';
            $badge      = '';
        }

        $lunar = WPDate_Lunar::solar_to_lunar( $year, $month, $day );
        if ( is_array( $lunar ) && class_exists( 'WPDate_I18n' ) ) {
            $lunar = WPDate_I18n::localize_lunar_array( $lunar );
        }

        return array(
            'date'                    => $ymd,
            'year'                    => $year,
            'month'                   => $month,
            'day'                     => $day,
            'weekday'                 => $weekday,
            'weekday_cn'              => self::$weekday_labels[ $weekday ],
            'is_weekend'              => $is_weekend,
            'is_workday'              => $is_workday,
            'is_off_day'              => ! $is_workday,
            'is_holiday'              => $is_holiday,
            'is_workday_override'     => $is_workday_override,
            'day_type'                => $day_type,
            'badge'                   => $badge,
            'holiday_name'            => $holiday_name,
            'holiday_schedule_status' => $schedule_status,
            'data_source'             => $data_source,
            'lunar'                   => $lunar,
        );
    }

    public function is_workday( ?string $date = null ): bool {
        $info = $this->get_day_info( $date );
        return null !== $info ? (bool) $info['is_workday'] : false;
    }

    public function is_holiday( ?string $date = null ): bool {
        $info = $this->get_day_info( $date );
        return null !== $info ? (bool) $info['is_holiday'] : false;
    }

    public function is_makeup_workday( ?string $date = null ): bool {
        $info = $this->get_day_info( $date );
        return null !== $info ? (bool) $info['is_workday_override'] : false;
    }

    /**
     * Find the Nth workday relative to $date (supports positive, negative, and 0 offset).
     */
    public function next_workday( ?string $date = null, int $offset = 1 ): ?string {
        $ymd = self::normalize_ymd( $date );
        if ( null === $ymd ) {
            return null;
        }
        $tz  = new DateTimeZone( 'Asia/Shanghai' );
        $cur = new DateTimeImmutable( $ymd . ' 12:00:00', $tz );

        if ( 0 === $offset ) {
            for ( $i = 0; $i < self::MAX_RANGE_DAYS; $i++ ) {
                $d = $cur->format( 'Y-m-d' );
                if ( $this->is_workday( $d ) ) {
                    return $d;
                }
                $cur = $cur->modify( '+1 day' );
            }
            return null;
        }

        $step      = $offset > 0 ? '+1 day' : '-1 day';
        $remaining = abs( $offset );

        for ( $i = 0; $i < self::MAX_RANGE_DAYS; $i++ ) {
            $cur = $cur->modify( $step );
            $d   = $cur->format( 'Y-m-d' );
            if ( $this->is_workday( $d ) ) {
                $remaining--;
                if ( 0 === $remaining ) {
                    return $d;
                }
            }
        }
        return null;
    }

    /**
     * Summarize workdays, statutory holidays, and makeup workdays across [start_date, end_date].
     *
     * @return array<string, mixed>|null
     */
    public function get_workdays_summary( string $start_date, string $end_date ): ?array {
        $start_ymd = self::normalize_ymd( $start_date );
        $end_ymd   = self::normalize_ymd( $end_date );
        if ( null === $start_ymd || null === $end_ymd || strcmp( $start_ymd, $end_ymd ) > 0 ) {
            return null;
        }

        $tz       = new DateTimeZone( 'Asia/Shanghai' );
        $start_dt = new DateTimeImmutable( $start_ymd . ' 12:00:00', $tz );
        $end_dt   = new DateTimeImmutable( $end_ymd . ' 12:00:00', $tz );
        $diff_d   = (int) $start_dt->diff( $end_dt )->days + 1;
        if ( $diff_d > self::MAX_RANGE_DAYS ) {
            return null;
        }

        $workdays           = array();
        $statutory_holidays = array();
        $makeup_workdays    = array();
        $cur                = $start_dt;

        for ( $i = 0; $i < $diff_d; $i++ ) {
            $d    = $cur->format( 'Y-m-d' );
            $info = $this->get_day_info( $d );
            if ( null !== $info ) {
                if ( $info['is_workday'] ) {
                    $workdays[] = $d;
                }
                if ( $info['is_holiday'] ) {
                    $statutory_holidays[] = array(
                        'date' => $d,
                        'name' => $info['holiday_name'],
                    );
                }
                if ( $info['is_workday_override'] ) {
                    $makeup_workdays[] = array(
                        'date' => $d,
                        'name' => $info['holiday_name'],
                    );
                }
            }
            $cur = $cur->modify( '+1 day' );
        }

        return array(
            'start_date'               => $start_ymd,
            'end_date'                 => $end_ymd,
            'total_days'               => $diff_d,
            'workdays_count'           => count( $workdays ),
            'off_days_count'           => $diff_d - count( $workdays ),
            'statutory_holidays_count' => count( $statutory_holidays ),
            'makeup_workdays_count'    => count( $makeup_workdays ),
            'workdays'                 => $workdays,
            'statutory_holidays'       => $statutory_holidays,
            'makeup_workdays'          => $makeup_workdays,
        );
    }

    public function count_workdays( string $start_date, string $end_date ): int {
        $summary = $this->get_workdays_summary( $start_date, $end_date );
        return null !== $summary ? (int) $summary['workdays_count'] : 0;
    }

    /**
     * Add (or subtract) working hours using interval integration in Asia/Shanghai.
     *
     * Default working window: 09:30 - 17:30 Asia/Shanghai.
     *
     * @param string               $start_datetime Start datetime string.
     * @param float                $hours          Working hours to add (>= 0 or < 0).
     * @param array<string, mixed> $schedule       Optional ['start' => '09:30', 'end' => '17:30'].
     */
    public function add_work_hours( string $start_datetime, float $hours, array $schedule = array() ): ?string {
        $win = $this->resolve_work_window( $schedule );
        if ( null === $win ) {
            return null;
        }
        list( $win_start, $win_end, $tz ) = $win;

        $dt = $this->parse_datetime( $start_datetime, $tz );
        if ( null === $dt ) {
            return null;
        }

        $remaining = (int) round( abs( $hours ) * 3600 );
        $cur_date  = new DateTimeImmutable( $dt->format( 'Y-m-d' ) . ' 00:00:00', $tz );
        $cur_sec   = (int) $dt->format( 'G' ) * 3600 + (int) $dt->format( 'i' ) * 60 + (int) $dt->format( 's' );

        if ( $hours < 0 ) {
            return $this->subtract_work_seconds( $cur_date, $cur_sec, $remaining, $win_start, $win_end );
        }

        for ( $i = 0; $i < self::MAX_RANGE_DAYS; $i++ ) {
            $ymd = $cur_date->format( 'Y-m-d' );
            if ( $this->is_workday( $ymd ) ) {
                $eff_start = max( $cur_sec, $win_start );
                if ( 0 === $remaining && $eff_start <= $win_end ) {
                    return $ymd . ' ' . self::format_hms( $eff_start );
                }
                if ( $eff_start < $win_end ) {
                    $avail = $win_end - $eff_start;
                    if ( $remaining <= $avail ) {
                        return $ymd . ' ' . self::format_hms( $eff_start + $remaining );
                    }
                    $remaining -= $avail;
                }
            }
            $cur_date = $cur_date->modify( '+1 day' );
            $cur_sec  = $win_start;
        }
        return null;
    }

    /**
     * Compute elapsed working hours between two datetimes in Asia/Shanghai.
     *
     * @param array<string, mixed> $schedule Optional ['start' => '09:30', 'end' => '17:30'].
     */
    public function diff_work_hours( string $start_datetime, string $end_datetime, array $schedule = array() ): ?float {
        $win = $this->resolve_work_window( $schedule );
        if ( null === $win ) {
            return null;
        }
        list( $win_start, $win_end, $tz ) = $win;

        $dt1 = $this->parse_datetime( $start_datetime, $tz );
        $dt2 = $this->parse_datetime( $end_datetime, $tz );
        if ( null === $dt1 || null === $dt2 ) {
            return null;
        }

        $sign = 1.0;
        if ( $dt1 > $dt2 ) {
            $tmp  = $dt1;
            $dt1  = $dt2;
            $dt2  = $tmp;
            $sign = -1.0;
        }

        $start_day = new DateTimeImmutable( $dt1->format( 'Y-m-d' ) . ' 00:00:00', $tz );
        $end_day   = new DateTimeImmutable( $dt2->format( 'Y-m-d' ) . ' 00:00:00', $tz );
        $days_span = (int) $start_day->diff( $end_day )->days + 1;
        if ( $days_span > self::MAX_RANGE_DAYS ) {
            return null;
        }

        $s1_sec    = (int) $dt1->format( 'G' ) * 3600 + (int) $dt1->format( 'i' ) * 60 + (int) $dt1->format( 's' );
        $s2_sec    = (int) $dt2->format( 'G' ) * 3600 + (int) $dt2->format( 'i' ) * 60 + (int) $dt2->format( 's' );
        $total_sec = 0;
        $cur       = $start_day;

        for ( $i = 0; $i < $days_span; $i++ ) {
            $ymd = $cur->format( 'Y-m-d' );
            if ( $this->is_workday( $ymd ) ) {
                $from = ( 0 === $i ) ? max( $s1_sec, $win_start ) : $win_start;
                $to   = ( $days_span - 1 === $i ) ? min( $s2_sec, $win_end ) : $win_end;
                if ( $to > $from ) {
                    $total_sec += ( $to - $from );
                }
            }
            $cur = $cur->modify( '+1 day' );
        }

        return round( ( $total_sec / 3600.0 ) * $sign, 4 );
    }

    /**
     * Build complete monthly calendar grid for [wpdate_calendar] and REST /month/{year}/{month}.
     *
     * @return array<string, mixed>|null
     */
    public function get_month_grid( int $year, int $month ): ?array {
        if ( $year < 1901 || $year > 2100 || $month < 1 || $month > 12 ) {
            return null;
        }
        $tz          = new DateTimeZone( 'Asia/Shanghai' );
        $first       = new DateTimeImmutable( sprintf( '%04d-%02d-01 12:00:00', $year, $month ), $tz );
        $days_in_mon = (int) $first->format( 't' );
        $days        = array();

        for ( $d = 1; $d <= $days_in_mon; $d++ ) {
            $info = $this->get_day_info( sprintf( '%04d-%02d-%02d', $year, $month, $d ) );
            if ( null !== $info ) {
                $days[] = $info;
            }
        }

        return array(
            'year'          => $year,
            'month'         => $month,
            'first_weekday' => (int) $first->format( 'N' ),
            'days_in_month' => $days_in_mon,
            'days'          => $days,
        );
    }

    private function subtract_work_seconds(
        DateTimeImmutable $cur_date,
        int $cur_sec,
        int $remaining,
        int $win_start,
        int $win_end
    ): ?string {
        for ( $i = 0; $i < self::MAX_RANGE_DAYS; $i++ ) {
            $ymd = $cur_date->format( 'Y-m-d' );
            if ( $this->is_workday( $ymd ) ) {
                $eff_end = min( $cur_sec, $win_end );
                if ( $eff_end > $win_start ) {
                    $avail = $eff_end - $win_start;
                    if ( $remaining <= $avail ) {
                        return $ymd . ' ' . self::format_hms( $eff_end - $remaining );
                    }
                    $remaining -= $avail;
                }
            }
            $cur_date = $cur_date->modify( '-1 day' );
            $cur_sec  = $win_end;
        }
        return null;
    }

    /**
     * @param array<string, mixed> $schedule
     * @return array{0: int, 1: int, 2: DateTimeZone}|null
     */
    private function resolve_work_window( array $schedule ): ?array {
        $default_start = function_exists( 'get_option' ) ? (string) get_option( 'wpdate_work_start', '09:30' ) : '09:30';
        $default_end   = function_exists( 'get_option' ) ? (string) get_option( 'wpdate_work_end', '17:30' ) : '17:30';

        $start_str = isset( $schedule['start'] ) ? (string) $schedule['start'] : $default_start;
        $end_str   = isset( $schedule['end'] ) ? (string) $schedule['end'] : $default_end;
        $tz_name   = isset( $schedule['timezone'] ) ? (string) $schedule['timezone'] : 'Asia/Shanghai';

        $win_start = self::parse_hm_seconds( $start_str );
        $win_end   = self::parse_hm_seconds( $end_str );
        if ( null === $win_start || null === $win_end || $win_end <= $win_start ) {
            return null;
        }

        try {
            $tz = new DateTimeZone( $tz_name );
        } catch ( Exception $e ) {
            return null;
        }
        return array( $win_start, $win_end, $tz );
    }

    private function parse_datetime( string $raw, DateTimeZone $tz ): ?DateTimeImmutable {
        $trimmed = trim( $raw );
        if ( '' === $trimmed ) {
            return null;
        }
        try {
            $dt = new DateTimeImmutable( $trimmed, $tz );
            return $dt->setTimezone( $tz );
        } catch ( Exception $e ) {
            return null;
        }
    }

    private static function parse_hm_seconds( string $hm ): ?int {
        if ( ! preg_match( '/^(\d{1,2}):(\d{2})(?::(\d{2}))?$/', trim( $hm ), $m ) ) {
            return null;
        }
        $h = (int) $m[1];
        $i = (int) $m[2];
        $s = isset( $m[3] ) ? (int) $m[3] : 0;
        if ( $h < 0 || $h > 24 || $i < 0 || $i > 59 || $s < 0 || $s > 59 ) {
            return null;
        }
        $total = $h * 3600 + $i * 60 + $s;
        return $total <= 86400 ? $total : null;
    }

    private static function format_hms( int $sec ): string {
        $h = intdiv( $sec, 3600 );
        $m = intdiv( $sec % 3600, 60 );
        $s = $sec % 60;
        return sprintf( '%02d:%02d:%02d', $h, $m, $s );
    }
}
