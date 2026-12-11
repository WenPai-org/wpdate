<?php
/**
 * WPDate Public Developer PHP API Functions.
 *
 * Provides global `wpdate_*` helper functions for WordPress themes, plugins,
 * multisite networks, WooCommerce integrations, and SLA calculators.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

/**
 * Retrieve shared WPDate service container array (store, sync, calculator).
 *
 * @return array{store: WPDate_Holiday_Store, sync: WPDate_Sync, calculator: WPDate_Calculator}
 */
function wpdate_services(): array {
    static $services = null;
    if ( null === $services ) {
        $store      = new WPDate_Holiday_Store();
        $sync       = new WPDate_Sync( $store );
        $calculator = new WPDate_Calculator( $store );
        $services   = array(
            'store'      => $store,
            'sync'       => $sync,
            'calculator' => $calculator,
        );
    }
    return $services;
}

/**
 * Get full Gregorian, Lunar, Solar Term, Statutory Holiday & Workday info for a date.
 *
 * @param string|null $date YYYY-MM-DD (defaults to today in Asia/Shanghai).
 * @return array<string, mixed>|null
 */
function wpdate_get_day_info( ?string $date = null ): ?array {
    return wpdate_services()['calculator']->get_day_info( $date );
}

/**
 * Determine whether a date is a statutory working day in China (accounts for makeup weekends).
 */
function wpdate_is_workday( ?string $date = null ): bool {
    return wpdate_services()['calculator']->is_workday( $date );
}

/**
 * Determine whether a date is a statutory holiday off-day in China.
 */
function wpdate_is_holiday( ?string $date = null ): bool {
    return wpdate_services()['calculator']->is_holiday( $date );
}

/**
 * Determine whether a date is a weekend makeup workday (调休补班).
 */
function wpdate_is_makeup_workday( ?string $date = null ): bool {
    return wpdate_services()['calculator']->is_makeup_workday( $date );
}

/**
 * Get the Nth workday after (or before, if negative) $date.
 */
function wpdate_next_workday( ?string $date = null, int $offset = 1 ): ?string {
    return wpdate_services()['calculator']->next_workday( $date, $offset );
}

/**
 * Count statutory workdays across an inclusive [start_date, end_date] interval.
 */
function wpdate_count_workdays( string $start_date, string $end_date ): int {
    return wpdate_services()['calculator']->count_workdays( $start_date, $end_date );
}

/**
 * Get detailed workdays, statutory holidays, and makeup workdays across [start_date, end_date].
 *
 * @return array<string, mixed>|null
 */
function wpdate_get_workdays( string $start_date, string $end_date ): ?array {
    return wpdate_services()['calculator']->get_workdays_summary( $start_date, $end_date );
}

/**
 * Add working hours to a start datetime in Asia/Shanghai (default 09:30-17:30).
 *
 * @param array<string, mixed> $schedule Optional ['start' => '09:30', 'end' => '17:30'].
 */
function wpdate_add_work_hours( string $start_datetime, float $hours, array $schedule = array() ): ?string {
    return wpdate_services()['calculator']->add_work_hours( $start_datetime, $hours, $schedule );
}

/**
 * Calculate elapsed working hours between two datetimes in Asia/Shanghai.
 *
 * @param array<string, mixed> $schedule Optional ['start' => '09:30', 'end' => '17:30'].
 */
function wpdate_diff_work_hours( string $start_datetime, string $end_datetime, array $schedule = array() ): ?float {
    return wpdate_services()['calculator']->diff_work_hours( $start_datetime, $end_datetime, $schedule );
}

/**
 * Retrieve the full year statutory holiday & makeup workday dataset.
 *
 * @return array<string, mixed>
 */
function wpdate_get_year_holidays( int $year ): array {
    return wpdate_services()['store']->get_year_data( $year );
}

/**
 * Format a timestamp or datetime string as Chinese relative time.
 *
 * @param int|string $datetime Unix timestamp or datetime string.
 */
function wpdate_relative_time( $datetime, ?int $now_ts = null ): string {
    if ( is_int( $datetime ) || ( is_string( $datetime ) && ctype_digit( $datetime ) ) ) {
        $ts = (int) $datetime;
    } else {
        $tz = new DateTimeZone( 'Asia/Shanghai' );
        try {
            $ts = ( new DateTimeImmutable( (string) $datetime, $tz ) )->getTimestamp();
        } catch ( Exception $e ) {
            return '';
        }
    }
    return WPDate_Lunar::format_relative_time( $ts, $now_ts );
}

/**
 * Synchronize statutory holiday calendar(s) from api.wpcy.com/date/v1 (or api.wpcy.net/date/v1).
 *
 * @return array<string, mixed>
 */
function wpdate_sync_holidays( ?int $year = null, bool $force = false ): array {
    $sync = wpdate_services()['sync'];
    if ( null !== $year ) {
        return $sync->sync_year( $year, $force );
    }
    return $sync->sync_active_years( $force );
}
