<?php
/**
 * Backward-Compatible Adapter (`WPLC_Lunar_Converter`) delegating to `WPDate_Lunar`.
 *
 * Preserves `WPLC_Lunar_Converter::solar_to_lunar($year, $month, $day)` for any
 * external code calling the v1.0 static converter directly.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPLC_Lunar_Converter {

    /**
     * Convert Gregorian date to Lunar array (1900-01-31 to 2100-12-31).
     *
     * @param int $year  Gregorian year.
     * @param int $month Gregorian month.
     * @param int $day   Gregorian day.
     * @return array<string, mixed>|false
     */
    public static function solar_to_lunar( $year, $month, $day ) {
        $lunar = WPDate_Lunar::solar_to_lunar( (int) $year, (int) $month, (int) $day );
        return null !== $lunar ? $lunar : false;
    }

    public static function get_solar_term( $year, $month, $day ): string {
        return WPDate_Lunar::get_solar_term( (int) $year, (int) $month, (int) $day );
    }
}
