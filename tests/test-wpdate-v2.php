<?php
/**
 * WPDate v2.0 Offline PHP CLI Unit Test Suite.
 *
 * Covers:
 * 1. 1900-2100 Lunar & 24 Solar Term accuracy (2050-2100 high years, leap months,
 *    29-day small-month Chuxi 2025-2027, target-date solar festivals, relative time).
 * 2. China State Council 2026 & 2027 statutory holidays, Spring Festival, National Day,
 *    weekend makeup workdays (调休补班), and 2026->2027 cross-year transitions.
 * 3. Working-hours interval integration (`wpdate_add_work_hours` & `wpdate_diff_work_hours`)
 *    across 9-day Spring Festival, 7-day National Day, and cross-year holidays.
 * 4. Gateway synchronization (`api.wpcy.com/date/v1` primary -> `api.wpcy.net/date/v1`
 *    overseas mirror failover), SHA-256 & schema tamper rejection, WP Transient caching,
 *    bundled snapshot fallback, and out-of-range weekday fallback.
 * 5. WordPress REST API controller (`/day`, `/workdays`, `/year/{year}`, `/month/{y}/{m}`)
 *    and frontend machine-date format protection (`<time datetime="...">` safety).
 *
 * Usage: php tests/test-wpdate-v2.php
 *
 * @package WPDate
 */

declare(strict_types=1);

define( 'WPDATE_CLI_TEST', true );
define( 'ABSPATH', dirname( __DIR__ ) . '/' );

// Minimal in-memory WordPress option & transient harness for offline CLI verification.
$GLOBALS['_wpdate_test_options']    = array();
$GLOBALS['_wpdate_test_transients'] = array();

function get_option( string $key, $default = false ) {
    return array_key_exists( $key, $GLOBALS['_wpdate_test_options'] )
        ? $GLOBALS['_wpdate_test_options'][ $key ]
        : $default;
}

function add_option( string $key, $value ): bool {
    if ( ! array_key_exists( $key, $GLOBALS['_wpdate_test_options'] ) ) {
        $GLOBALS['_wpdate_test_options'][ $key ] = $value;
    }
    return true;
}

function update_option( string $key, $value, $autoload = null ): bool {
    $GLOBALS['_wpdate_test_options'][ $key ] = $value;
    return true;
}

function delete_option( string $key ): bool {
    unset( $GLOBALS['_wpdate_test_options'][ $key ] );
    return true;
}

function get_transient( string $key ) {
    return array_key_exists( $key, $GLOBALS['_wpdate_test_transients'] )
        ? $GLOBALS['_wpdate_test_transients'][ $key ]
        : false;
}

function set_transient( string $key, $value, int $expiration = 0 ): bool {
    $GLOBALS['_wpdate_test_transients'][ $key ] = $value;
    return true;
}

function delete_transient( string $key ): bool {
    unset( $GLOBALS['_wpdate_test_transients'][ $key ] );
    return true;
}

function esc_html( string $text ): string {
    return htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
}

require_once dirname( __DIR__ ) . '/wpdate.php';

$assertions = 0;
$failures   = 0;

function assert_eq( $expected, $actual, string $label ): void {
    global $assertions, $failures;
    $assertions++;
    if ( $expected !== $actual ) {
        $failures++;
        fwrite(
            STDERR,
            sprintf(
                "[FAIL] %s\n  expected: %s\n  actual:   %s\n",
                $label,
                json_encode( $expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ),
                json_encode( $actual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES )
            )
        );
    }
}

function assert_true( bool $cond, string $label ): void {
    assert_eq( true, $cond, $label );
}

echo "=== WPDate v2.0 Offline Unit Test Suite ===\n";

// ---------------------------------------------------------------------------
// 1. Lunar Calendar, Leap Months, Dynamic Chuxi & 24 Solar Terms (1900-2100)
// ---------------------------------------------------------------------------
$leap_2025 = WPDate_Lunar::solar_to_lunar( 2025, 7, 25 );
assert_true( is_array( $leap_2025 ), '2025-07-25 lunar result exists' );
assert_eq( true, $leap_2025['is_leap_month'], '2025-07-25 is leap month' );
assert_eq( '闰六月', $leap_2025['month_cn'], '2025-07-25 preserves 闰 prefix (闰六月)' );
assert_eq( '初一', $leap_2025['day_cn'], '2025-07-25 is 初一' );

// Dynamic Chuxi on 29-day 12th lunar months (2025, 2026, 2027 solar Chuxi).
foreach ( array( '2025-01-28', '2026-02-16', '2027-02-05' ) as $chuxi_ymd ) {
    list( $cy, $cm, $cd ) = array_map( 'intval', explode( '-', $chuxi_ymd ) );
    $cx = WPDate_Lunar::solar_to_lunar( $cy, $cm, $cd );
    assert_eq( 29, $cx['day'], "$chuxi_ymd is 腊月廿九 (29-day small month)" );
    assert_eq( '除夕', $cx['lunar_festival'], "$chuxi_ymd dynamically recognized as 除夕" );
}

// 2050-2100 high-year coverage (previously out-of-bounds in v1.0).
$y2055 = WPDate_Lunar::solar_to_lunar( 2055, 1, 28 );
assert_true( is_array( $y2055 ), '2055-01-28 does not trigger out-of-bounds error' );
assert_eq( 1, $y2055['month'], '2055-01-28 is 正月' );
assert_eq( 1, $y2055['day'], '2055-01-28 is 初一' );

$y2100 = WPDate_Lunar::solar_to_lunar( 2100, 12, 31 );
assert_true( is_array( $y2100 ), '2100-12-31 upper bound supported cleanly' );
assert_eq( null, WPDate_Lunar::solar_to_lunar( 2101, 1, 1 ), '2101-01-01 out-of-range returns null cleanly' );
assert_eq( null, WPDate_Lunar::solar_to_lunar( 2026, 2, 29 ), 'Invalid date 2026-02-29 returns null cleanly' );

// Backward-compatible WPLC_Lunar_Converter & WPDate_Lunar_Calendar facade.
$bc_lunar = WPLC_Lunar_Converter::solar_to_lunar( 2026, 2, 17 );
assert_true( is_array( $bc_lunar ), 'BC WPLC_Lunar_Converter::solar_to_lunar works' );
assert_eq( '春节', $bc_lunar['lunar_festival'], '2026-02-17 is 春节' );
assert_true(
    false !== strpos( WPDate_Lunar_Calendar::get_instance()->get_lunar_date( '2026-02-17' ), '春节' ),
    'BC WPDate_Lunar_Calendar::get_lunar_date formats 2026-02-17 with 春节'
);

// 24 Solar terms (Jean Meeus astronomical longitude in Asia/Shanghai).
assert_eq( '立春', WPDate_Lunar::get_solar_term( 2025, 2, 3 ), '2025-02-03 is 立春' );
assert_eq( '立春', WPDate_Lunar::get_solar_term( 2026, 2, 4 ), '2026-02-04 is 立春' );
assert_eq( '清明', WPDate_Lunar::get_solar_term( 2026, 4, 5 ), '2026-04-05 is 清明' );
assert_eq( '冬至', WPDate_Lunar::get_solar_term( 2026, 12, 22 ), '2026-12-22 is 冬至' );
assert_eq( '春分', WPDate_Lunar::get_solar_term( 2027, 3, 21 ), '2027-03-21 is 春分' );

// Target-date solar festival (fixing v1.0 server-today bug) & relative time.
$oct1 = WPDate_Lunar::solar_to_lunar( 2026, 10, 1 );
$mar3 = WPDate_Lunar::solar_to_lunar( 2026, 3, 17 );
assert_eq( '国庆节', $oct1['solar_festival'], '2026-10-01 solar festival is 国庆节' );
assert_eq( '', $mar3['solar_festival'], '2026-03-17 ordinary day has empty solar festival' );
assert_eq( '15 分钟前', WPDate_Lunar::format_relative_time( 1000000 - 900, 1000000 ), 'Relative time 15 minutes ago' );
assert_eq( '昨天', WPDate_Lunar::format_relative_time( 1000000 - 90000, 1000000 ), 'Relative time yesterday' );

// ---------------------------------------------------------------------------
// 2. Statutory Holidays, Spring Festival, National Day, Makeup Workdays & Cross-Year
// ---------------------------------------------------------------------------
assert_eq( true, wpdate_is_workday( '2026-02-14' ), '2026-02-14 (Sat before Spring Festival) is makeup workday' );
assert_eq( true, wpdate_is_makeup_workday( '2026-02-14' ), '2026-02-14 flagged as makeup workday' );
assert_eq( false, wpdate_is_workday( '2026-02-15' ), '2026-02-15 Spring Festival Day 1 is off-day' );
assert_eq( true, wpdate_is_holiday( '2026-02-17' ), '2026-02-17 Spring Festival is statutory holiday' );
assert_eq( false, wpdate_is_workday( '2026-02-23' ), '2026-02-23 Spring Festival Day 9 is off-day' );
assert_eq( true, wpdate_is_workday( '2026-02-24' ), '2026-02-24 first workday after Spring Festival' );
assert_eq( true, wpdate_is_workday( '2026-02-28' ), '2026-02-28 (Sat after Spring Festival) is makeup workday' );

// 2026 National Day & Mid-Autumn makeup workdays.
assert_eq( true, wpdate_is_workday( '2026-09-20' ), '2026-09-20 (Sun) is makeup workday' );
assert_eq( false, wpdate_is_workday( '2026-09-25' ), '2026-09-25 Mid-Autumn is off-day' );
assert_eq( false, wpdate_is_workday( '2026-10-01' ), '2026-10-01 National Day is off-day' );
assert_eq( false, wpdate_is_workday( '2026-10-07' ), '2026-10-07 National Day Day 7 is off-day' );
assert_eq( true, wpdate_is_workday( '2026-10-10' ), '2026-10-10 (Sat) is makeup workday' );

// Cross-year 2026 -> 2027 transition & 2027 Spring Festival makeup days.
assert_eq( '2027-01-04', wpdate_next_workday( '2026-12-31', 1 ), 'Cross-year next workday skips 2027-01-01..03 New Year' );
assert_eq( '2026-12-31', wpdate_next_workday( '2027-01-04', -1 ), 'Cross-year backward workday returns 2026-12-31' );
assert_eq( true, wpdate_is_workday( '2027-01-31' ), '2027-01-31 (Sun) is 2027 Spring Festival makeup workday' );
assert_eq( false, wpdate_is_workday( '2027-02-05' ), '2027-02-05 (2027 Chuxi) is statutory holiday' );
assert_eq( true, wpdate_is_workday( '2027-02-14' ), '2027-02-14 (Sun) is post-Spring-Festival makeup workday' );
assert_eq( 6, wpdate_count_workdays( '2026-02-14', '2026-02-28' ), 'Workdays count in 2026-02-14..02-28 equals 6 (02-14, 24, 25, 26, 27, 28)' );

// ---------------------------------------------------------------------------
// 3. Working-Hours Interval Integration (Asia/Shanghai 09:30-17:30)
// ---------------------------------------------------------------------------
assert_eq(
    '2026-02-24 10:30:00',
    wpdate_add_work_hours( '2026-02-14 16:30:00', 2.0 ),
    'Spec DoD: 2026-02-14 16:30 + 2 work hours crosses 9-day Spring Festival -> 2026-02-24 10:30:00'
);
assert_eq(
    '2026-02-14 16:30:00',
    wpdate_add_work_hours( '2026-02-24 10:30:00', -2.0 ),
    'Reverse -2 work hours from 2026-02-24 10:30:00 -> 2026-02-14 16:30:00'
);
assert_eq(
    2.0,
    wpdate_diff_work_hours( '2026-02-14 16:30:00', '2026-02-24 10:30:00' ),
    'Elapsed work hours across 2026 Spring Festival equals 2.0h'
);
assert_eq(
    '2026-10-08 13:30:00',
    wpdate_add_work_hours( '2026-09-30 20:00:00', 4.0 ),
    'After-hours 2026-09-30 20:00 + 4h skips 7-day National Day -> 2026-10-08 13:30:00'
);
assert_eq(
    '2027-01-04 11:00:00',
    wpdate_add_work_hours( '2026-12-31 16:00:00', 3.0 ),
    'Cross-year 2026-12-31 16:00 + 3h -> 2027-01-04 11:00:00'
);

// ---------------------------------------------------------------------------
// 4. Gateway Sync, SHA-256 Verification, Mirror Failover & Offline Fallback
// ---------------------------------------------------------------------------
$services = wpdate_services();
$store    = $services['store'];
$sync     = $services['sync'];

$bundled_2026 = $store->load_bundled_year( 2026 );
$remote_2026  = array(
    'schema_version' => '1.0',
    'year'           => 2026,
    'release_id'     => '2026.12.11-test',
    'papers'         => $bundled_2026['papers'],
    'days'           => $bundled_2026['days'],
);
$remote_2026_json = json_encode( $remote_2026, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
$remote_2026_sha  = hash( 'sha256', (string) $remote_2026_json );
$remote_meta_json = json_encode(
    array(
        'schema_version' => '1.0',
        'release_id'     => '2026.12.11-test',
        'years'          => array( 2026 ),
        'files'          => array(
            'cn/2026.json' => array(
                'sha256' => $remote_2026_sha,
                'bytes'  => strlen( (string) $remote_2026_json ),
            ),
        ),
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

// Case 4a: Primary api.wpcy.com down (502) -> automatically fails over to overseas mirror api.wpcy.net!
$sync->set_http_fetcher(
    static function ( string $url ) use ( $remote_meta_json, $remote_2026_json ): array {
        if ( 0 === strpos( $url, 'https://api.wpcy.com/' ) ) {
            return array( 'ok' => false, 'status' => 502, 'body' => '', 'error' => 'http_502' );
        }
        if ( 'https://api.wpcy.net/date/v1/meta.json' === $url ) {
            return array( 'ok' => true, 'status' => 200, 'body' => (string) $remote_meta_json, 'error' => '' );
        }
        if ( 'https://api.wpcy.net/date/v1/cn/2026.json' === $url ) {
            return array( 'ok' => true, 'status' => 200, 'body' => (string) $remote_2026_json, 'error' => '' );
        }
        return array( 'ok' => false, 'status' => 404, 'body' => '', 'error' => 'http_404' );
    }
);

$failover_res = $sync->sync_year( 2026, true, 'auto' );
assert_eq( true, $failover_res['ok'], 'Auto gateway mode fails over from api.wpcy.com to api.wpcy.net' );
assert_eq( 'https://api.wpcy.net/date/v1', $failover_res['gateway'], 'Synced from overseas mirror api.wpcy.net' );
assert_eq( 'remote_cache', $store->get_year_data( 2026 )['data_source'], 'Year 2026 now served from verified transient cache' );

// Case 4b: Tampered SHA-256 payload on remote -> rejected and falls back cleanly to local bundled snapshot!
delete_transient( 'wpdate_cn_year_2027' );
delete_option( 'wpdate_cn_backup_2027' );
$store->flush_memory_cache();

$tampered_meta = json_encode(
    array(
        'schema_version' => '1.0',
        'release_id'     => '2026.12.11-tampered',
        'years'          => array( 2027 ),
        'files'          => array(
            'cn/2027.json' => array(
                'sha256' => str_repeat( 'a', 64 ),
                'bytes'  => 123,
            ),
        ),
    )
);

$sync->set_http_fetcher(
    static function ( string $url ) use ( $tampered_meta, $remote_2026_json ): array {
        if ( false !== strpos( $url, '/meta.json' ) ) {
            return array( 'ok' => true, 'status' => 200, 'body' => (string) $tampered_meta, 'error' => '' );
        }
        return array( 'ok' => true, 'status' => 200, 'body' => (string) $remote_2026_json, 'error' => '' );
    }
);

$tamper_res = $sync->sync_year( 2027, true, 'auto' );
assert_eq( false, $tamper_res['ok'], 'Tampered SHA-256 payload is rejected by WPDate_Sync' );
assert_eq( true, $tamper_res['fallback_active'], 'Tampered sync activates automatic local snapshot fallback' );
assert_eq( 'bundled', $tamper_res['source'], 'Year 2027 falls back to bundled data/holiday-cn-2027.json' );

// Case 4c: Future unbundled year (2035) degrades to standard Mon-Fri weekday rule.
$y2035_mon = wpdate_get_day_info( '2035-05-07' );
$y2035_sat = wpdate_get_day_info( '2035-05-05' );
assert_eq( 'weekday_fallback', $y2035_mon['data_source'], 'Unbundled year 2035 uses weekday_fallback' );
assert_eq( true, $y2035_mon['is_workday'], '2035-05-07 Monday is workday in fallback mode' );
assert_eq( false, $y2035_sat['is_workday'], '2035-05-05 Saturday is off-day in fallback mode' );

// ---------------------------------------------------------------------------
// 5. WordPress REST Controller & Frontend Machine-Date Safety
// ---------------------------------------------------------------------------
$rest = new WPDate_REST_Controller( $services['calculator'] );

$day_resp = $rest->handle_get_day( array( 'date' => '2026-02-14' ) );
assert_eq( 200, $day_resp['status'], 'REST /day?date=2026-02-14 returns HTTP 200' );
assert_eq( true, $day_resp['data']['is_workday_override'], 'REST /day identifies 2026-02-14 makeup workday' );

$bad_resp = $rest->handle_get_day( array( 'date' => '2026-02-30' ) );
assert_eq( 400, $bad_resp['status'], 'REST /day?date=2026-02-30 returns HTTP 400 error' );

$wd_range = $rest->handle_get_workdays( array( 'start' => '2026-10-01', 'end' => '2026-10-10' ) );
assert_eq( 200, $wd_range['status'], 'REST /workdays range query returns HTTP 200' );
assert_eq( 3, $wd_range['data']['workdays_count'], '2026-10-01..10-10 has 3 workdays (10-08, 10-09, 10-10 makeup)' );

$wd_hours = $rest->handle_get_workdays(
    array(
        'start_datetime' => '2026-02-14 16:30:00',
        'add_hours'      => '2',
    )
);
assert_eq( '2026-02-24 10:30:00', $wd_hours['data']['target_datetime'], 'REST /workdays add_hours matches 2026-02-24 10:30:00' );

$yr_resp = $rest->handle_get_year( array( 'year' => 2026 ) );
assert_eq( 200, $yr_resp['status'], 'REST /year/2026 returns HTTP 200' );
assert_eq( 39, $yr_resp['data']['summary']['total_records'], 'REST /year/2026 has 39 statutory records' );
assert_eq( 33, $yr_resp['data']['summary']['statutory_off_days'], 'REST /year/2026 has 33 off-days' );
assert_eq( 6, $yr_resp['data']['summary']['makeup_workdays'], 'REST /year/2026 has 6 makeup workdays' );

assert_true( WPDate_Frontend::is_machine_date_format( 'c' ), 'ISO-8601 format c protected from HTML injection' );
assert_true( WPDate_Frontend::is_machine_date_format( 'Y-m-d' ), 'Y-m-d attribute format protected from HTML injection' );
assert_true( WPDate_Frontend::is_machine_date_format( 'U' ), 'Unix timestamp format U protected from HTML injection' );
assert_eq( false, WPDate_Frontend::is_machine_date_format( 'Y年n月j日' ), 'Human Chinese date format eligible for decoration' );

$front = new WPDate_Frontend( $services['calculator'] );
$today_html = $front->shortcode_today( array( 'date' => '2026-02-14' ) );
assert_true( false !== strpos( $today_html, '调休补班' ), '[wpdate_today date="2026-02-14"] renders 调休补班 badge' );

// ---------------------------------------------------------------------------
// 6. WPDate v2.1: Custom Store Overrides, Regional Lunar-Only & zh-Hant Mode,
//    On-Demand Monthly Cloud Almanac & Three Dual-Mode Widgets
// ---------------------------------------------------------------------------

// 6a. Custom store shipping cutoff override (2026-02-12..2026-02-13 | 春节物流提前停发 | 休).
update_option( 'wpdate_custom_overrides', "2026-02-12..2026-02-13 | 春节物流提前停发 | 休\n2026-02-08 | 节前仓库加急发货 | 班" );
WPDate_Overrides::flush_cache();

$ov_feb12 = wpdate_get_day_info( '2026-02-12' );
$ov_feb08 = wpdate_get_day_info( '2026-02-08' );
assert_eq( false, $ov_feb12['is_workday'], 'Custom override marks Thursday 2026-02-12 as store holiday' );
assert_eq( 'custom_holiday', $ov_feb12['day_type'], '2026-02-12 day_type is custom_holiday' );
assert_eq( '春节物流提前停发', $ov_feb12['holiday_name'], '2026-02-12 preserves custom holiday name' );
assert_eq( true, $ov_feb08['is_workday'], 'Custom override marks Sunday 2026-02-08 as custom workday' );
assert_eq(
    '2026-02-14 10:30:00',
    wpdate_add_work_hours( '2026-02-11 16:30:00', 2.0 ),
    'Work hours skip custom 02-12..02-13 cutoff and land on Saturday makeup workday 2026-02-14 10:30:00'
);

// Reset custom overrides.
update_option( 'wpdate_custom_overrides', '' );
WPDate_Overrides::flush_cache();

// 6b. Regional LUNAR_ONLY mode & Traditional Chinese (`hant`) conversion (HK/TW/Overseas).
update_option( 'wpdate_region_mode', 'lunar_only' );
update_option( 'wpdate_script_variant', 'hant' );

$hk_feb14 = wpdate_get_day_info( '2026-02-14' );
$hk_mar05 = wpdate_get_day_info( '2026-03-05' );
assert_eq( 'lunar_only', $hk_feb14['holiday_schedule_status'], 'LUNAR_ONLY mode sets holiday_schedule_status=lunar_only' );
assert_eq( false, $hk_feb14['is_workday_override'], 'LUNAR_ONLY mode hides mainland Saturday makeup workday on 2026-02-14' );
assert_eq( '驚蟄', $hk_mar05['lunar']['solar_term'], 'Traditional Chinese mode converts 惊蛰 -> 驚蟄' );
assert_eq( '農曆', WPDate_I18n::text( '农历' ), 'Traditional Chinese mode converts 农历 -> 農曆' );

update_option( 'wpdate_region_mode', 'cn_statutory' );
update_option( 'wpdate_script_variant', 'hans' );

// 6c. Future unannounced year honest `pending_announcement` status.
$y2035_info = wpdate_get_day_info( '2035-05-07' );
assert_eq( 'pending_announcement', $y2035_info['holiday_schedule_status'], 'Unannounced year 2035 reports pending_announcement' );

// 6d. On-demand monthly almanac pull & Three Dual-Mode Widgets (`WPDate_Widgets`).
$sample_almanac_month = json_encode(
    array(
        'schema_version' => '1.0',
        'year'           => 2026,
        'month'          => 2,
        'days'           => array(
            array(
                'date'    => '2026-02-17',
                'almanac' => array(
                    'yi' => array( '祭祀', '祈福', '出行' ),
                    'ji' => array( '动土', '破土' ),
                ),
            ),
        ),
    ),
    JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
);

$sync->set_http_fetcher(
    static function ( string $url ) use ( $sample_almanac_month ): array {
        if ( 'https://api.wpcy.com/date/v1/almanac/2026/02.json' === $url ) {
            return array( 'ok' => true, 'status' => 200, 'body' => (string) $sample_almanac_month, 'error' => '' );
        }
        return array( 'ok' => false, 'status' => 404, 'body' => '', 'error' => 'http_404' );
    }
);

$widgets = new WPDate_Widgets( $services['calculator'], $sync );

// Today card default (almanac hidden by default per D1).
$card_clean = $widgets->render_today_card( array( 'date' => '2026-02-17', 'show_almanac' => false ) );
assert_true( false !== strpos( $card_clean, '法定休假' ), 'Today card renders 法定休假 on 2026-02-17' );
assert_eq( false, strpos( $card_clean, 'wpdate-almanac-rows' ), 'Today card hides Yi/Ji almanac by default' );

// Today card with show_almanac=true consumes api.wpcy.com monthly shard.
$card_alm = $widgets->render_today_card( array( 'date' => '2026-02-17', 'show_almanac' => true ) );
assert_true( false !== strpos( $card_alm, '祈福' ), 'Today card with show_almanac=true renders cloud Yi/Ji tags' );

// Live today card includes static-cache hydration marker `data-wpdate-live="today"`.
$card_live = $widgets->render_today_card( array() );
assert_true( false !== strpos( $card_live, 'data-wpdate-live="today"' ), 'Default today card embeds client midnight-hydration attribute' );

// Mini month calendar uses button navigation (zero ?month= crawler trap) & role="grid".
$mini_cal = $widgets->render_mini_calendar( array( 'year' => 2026, 'month' => 2 ) );
assert_true( false !== strpos( $mini_cal, 'role="grid"' ), 'Mini calendar renders accessible role="grid"' );
assert_true( false !== strpos( $mini_cal, 'data-wpdate-nav="next"' ), 'Mini calendar uses client button navigation' );
assert_eq( false, strpos( $mini_cal, '?month=' ), 'Mini calendar contains zero SEO crawler query links' );

// Holiday countdown & store business banner (pre-holiday countdown vs during-holiday notice).
$banner_pre = $widgets->render_holiday_banner( array( 'date' => '2026-02-10', 'lead_days' => 7 ) );
$banner_on  = $widgets->render_holiday_banner( array( 'date' => '2026-02-17' ) );
assert_true( false !== strpos( $banner_pre, '2026-02-15' ), 'Pre-holiday banner previews 2026-02-15 Spring Festival start' );
assert_true( false !== strpos( $banner_on, '2026-02-24' ), 'Active holiday banner displays 2026-02-24 resume workday' );

// 6e. WPDate_Updater (`updates.wenpai.net` cloud bridge + HTTPS enforcement + local fallback).
$updater = new WPDate_Updater(
    'wpdate/wpdate.php',
    '2.1.1',
    static function ( string $url ): ?array {
        if ( false !== strpos( $url, 'update-check' ) ) {
            return array(
                'plugins' => array(
                    'wpdate/wpdate.php' => array(
                        'version' => '2.2.0',
                        'package' => 'https://downloads.feicode.com/WenPai-org/wpdate/releases/download/v2.2.0/wpdate-2.2.0.zip',
                        'icons'   => array(
                            '1x'  => 'https://updates.wenpai.net/assets/wpdate/icon-128x128.png',
                            'svg' => 'https://updates.wenpai.net/assets/wpdate/icon-256x256.svg',
                        ),
                        'url'     => '',
                    ),
                ),
            );
        }
        return null;
    }
);

$upd_res = $updater->check_update( false, array(), 'wpdate/wpdate.php', array() );
assert_true( is_object( $upd_res ), 'WPDate_Updater returns update object on new version' );
assert_eq( '2.2.0', $upd_res->new_version, 'WPDate_Updater parses new_version 2.2.0' );
assert_eq( 'https://wpcy.com/date', $upd_res->url, 'WPDate_Updater normalizes product homepage to https://wpcy.com/date' );
assert_eq( false, isset( $upd_res->icons['svg'] ), 'WPDate_Updater strips broken svg icon entry' );

$insecure_updater = new WPDate_Updater(
    'wpdate/wpdate.php',
    '2.1.1',
    static function (): array {
        return array(
            'plugins' => array(
                'wpdate/wpdate.php' => array(
                    'version' => '2.2.0',
                    'package' => 'http://insecure.invalid/wpdate.zip',
                ),
            ),
        );
    }
);
$insecure_res = $insecure_updater->check_update( false, array(), 'wpdate/wpdate.php', array() );
assert_eq( '', $insecure_res->package, 'WPDate_Updater rejects non-HTTPS package URL' );

$info_args       = new stdClass();
$info_args->slug = 'wpdate';
$info_res        = $updater->plugin_info( false, 'plugin_information', $info_args );
assert_true( is_object( $info_res ), 'WPDate_Updater::plugin_info falls back to local header info on 404' );
assert_eq( 'https://wpcy.com/date', $info_res->homepage, 'WPDate_Updater::plugin_info fallback homepage is https://wpcy.com/date' );

echo sprintf( "Assertions: %d | Failures: %d\n", $assertions, $failures );
if ( $failures > 0 ) {
    exit( 1 );
}
echo "ALL TESTS PASSED.\n";
