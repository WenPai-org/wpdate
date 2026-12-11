<?php
/**
 * WPDate Custom Site Holiday & Store Shipping Cutoff Override Parser.
 *
 * Allows WordPress / WooCommerce site owners to define custom store closures,
 * early courier cutoffs before Spring Festival, or special working days that
 * take precedence over default statutory schedules.
 *
 * Supported concise line syntax:
 *   2026-02-12..2026-02-14 | 春节物流停发 | 休
 *   2026-09-18 | 店庆盘点停业 | 休
 *   2026-02-08 | 节前加急发货 | 班
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Overrides {

    const OPTION_KEY     = 'wpdate_custom_overrides';
    const MAX_SPAN_DAYS  = 60;
    const MAX_RULE_LINES = 100;

    /** @var string|null */
    private static $cached_raw = null;

    /** @var array<string, array<string, mixed>> */
    private static $cached_map = array();

    /**
     * Return parsed custom override map from WP option `wpdate_custom_overrides`.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function get_active_map(): array {
        $raw = function_exists( 'get_option' ) ? (string) get_option( self::OPTION_KEY, '' ) : '';
        if ( self::$cached_raw === $raw ) {
            return self::$cached_map;
        }
        self::$cached_raw = $raw;
        self::$cached_map = self::parse_rules( $raw );
        return self::$cached_map;
    }

    public static function flush_cache(): void {
        self::$cached_raw = null;
        self::$cached_map = array();
    }

    /**
     * Sanitize multiline custom override text before saving to WP options.
     */
    public static function sanitize_rules_text( $raw ): string {
        if ( ! is_string( $raw ) ) {
            return '';
        }
        $lines = preg_split( '/\r\n|\r|\n/', trim( $raw ) );
        if ( ! is_array( $lines ) ) {
            return '';
        }
        $clean = array();
        foreach ( array_slice( $lines, 0, self::MAX_RULE_LINES ) as $line ) {
            $trimmed = trim( strip_tags( $line ) );
            if ( '' === $trimmed ) {
                continue;
            }
            $clean[] = $trimmed;
        }
        return implode( "\n", $clean );
    }

    /**
     * Parse multiline rule text into YYYY-MM-DD => override entry dictionary.
     *
     * @return array<string, array<string, mixed>>
     */
    public static function parse_rules( string $raw ): array {
        $trimmed = trim( $raw );
        if ( '' === $trimmed ) {
            return array();
        }

        $lines = preg_split( '/\r\n|\r|\n/', $trimmed );
        if ( ! is_array( $lines ) ) {
            return array();
        }

        $map  = array();
        $tz   = new DateTimeZone( 'Asia/Shanghai' );
        $rows = array_slice( $lines, 0, self::MAX_RULE_LINES );

        foreach ( $rows as $line ) {
            $line = trim( $line );
            if ( '' === $line || 0 === strpos( $line, '#' ) ) {
                continue;
            }

            $parts = array_map( 'trim', explode( '|', $line ) );
            if ( count( $parts ) < 2 ) {
                continue;
            }

            $date_spec = $parts[0];
            $name      = '' !== $parts[1] ? $parts[1] : '自定义安排';
            $flag_raw  = isset( $parts[2] ) ? strtolower( $parts[2] ) : '休';
            $is_off    = ! in_array( $flag_raw, array( '班', 'work', 'workday', 'open', '0', 'false' ), true );

            if ( preg_match( '/^(\d{4}-\d{2}-\d{2})\.\.(\d{4}-\d{2}-\d{2})$/', $date_spec, $m ) ) {
                $start_ymd = self::valid_ymd( $m[1] );
                $end_ymd   = self::valid_ymd( $m[2] );
                if ( null === $start_ymd || null === $end_ymd || strcmp( $start_ymd, $end_ymd ) > 0 ) {
                    continue;
                }
                $cur  = new DateTimeImmutable( $start_ymd . ' 12:00:00', $tz );
                $end  = new DateTimeImmutable( $end_ymd . ' 12:00:00', $tz );
                $span = (int) $cur->diff( $end )->days + 1;
                if ( $span > self::MAX_SPAN_DAYS ) {
                    continue;
                }
                for ( $i = 0; $i < $span; $i++ ) {
                    $d         = $cur->format( 'Y-m-d' );
                    $map[ $d ] = self::make_entry( $name, $is_off );
                    $cur       = $cur->modify( '+1 day' );
                }
            } else {
                $single = self::valid_ymd( $date_spec );
                if ( null !== $single ) {
                    $map[ $single ] = self::make_entry( $name, $is_off );
                }
            }
        }

        return $map;
    }

    /**
     * @return array<string, mixed>
     */
    private static function make_entry( string $name, bool $is_off ): array {
        return array(
            'name'       => $name,
            'isOffDay'   => $is_off,
            'is_off_day' => $is_off,
            'kind'       => $is_off ? 'custom_holiday' : 'custom_workday',
            'is_custom'  => true,
        );
    }

    private static function valid_ymd( string $ymd ): ?string {
        if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m ) ) {
            return null;
        }
        $y  = (int) $m[1];
        $mo = (int) $m[2];
        $d  = (int) $m[3];
        return checkdate( $mo, $d, $y ) ? $ymd : null;
    }
}
