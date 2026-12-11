<?php
/**
 * WPDate Statutory Holiday & Makeup Workday Data Store (China State Council).
 *
 * Implements offline-first three-tier lookup:
 * L1 In-memory + WP Transient remote synced snapshot ->
 * L2 Persistent WP Option synced backup ->
 * L3 Bundled data/holiday-cn-{year}.json official snapshot ->
 * L4 Standard Monday-Friday weekday fallback.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Holiday_Store {

    const TRANSIENT_PREFIX = 'wpdate_cn_year_';
    const BACKUP_OPT_PREFIX = 'wpdate_cn_backup_';

    /** @var string */
    private $data_dir;

    /** @var array<int, array<string, mixed>> */
    private $memory_cache = array();

    /** @var bool */
    private $prefer_bundled_only = false;

    public function __construct( ?string $data_dir = null ) {
        if ( null !== $data_dir ) {
            $this->data_dir = rtrim( $data_dir, '/\\' );
        } elseif ( defined( 'WPDATE_PLUGIN_DIR' ) ) {
            $this->data_dir = rtrim( WPDATE_PLUGIN_DIR, '/\\' ) . '/data';
        } else {
            $this->data_dir = dirname( __DIR__ ) . '/data';
        }
    }

    public function set_bundled_only( bool $bundled_only ): void {
        $this->prefer_bundled_only = $bundled_only;
        $this->memory_cache        = array();
    }

    public function flush_memory_cache(): void {
        $this->memory_cache = array();
    }

    /**
     * List bundled snapshot years present in data/holiday-cn-*.json.
     *
     * @return array<int, int>
     */
    public function get_bundled_years(): array {
        $files = glob( $this->data_dir . '/holiday-cn-*.json' );
        if ( ! is_array( $files ) ) {
            return array();
        }
        $years = array();
        foreach ( $files as $file ) {
            if ( preg_match( '/holiday-cn-(\d{4})\.json$/', $file, $m ) ) {
                $years[] = (int) $m[1];
            }
        }
        sort( $years );
        return $years;
    }

    /**
     * Return normalized year calendar dataset with source metadata.
     *
     * @param int $year Target Gregorian year.
     * @return array<string, mixed>
     */
    public function get_year_data( int $year ): array {
        if ( isset( $this->memory_cache[ $year ] ) ) {
            return $this->memory_cache[ $year ];
        }

        if ( ! $this->prefer_bundled_only ) {
            $cached = $this->read_transient( self::TRANSIENT_PREFIX . $year );
            if ( is_array( $cached ) ) {
                $valid = self::validate_and_normalize_year_payload( $cached, $year );
                if ( null !== $valid ) {
                    $valid['data_source']        = 'remote_cache';
                    $this->memory_cache[ $year ] = $valid;
                    return $valid;
                }
            }

            $backup = $this->read_option( self::BACKUP_OPT_PREFIX . $year );
            if ( is_array( $backup ) ) {
                $valid = self::validate_and_normalize_year_payload( $backup, $year );
                if ( null !== $valid ) {
                    $valid['data_source']        = 'remote_backup';
                    $this->memory_cache[ $year ] = $valid;
                    return $valid;
                }
            }
        }

        $bundled = $this->load_bundled_year( $year );
        if ( null !== $bundled ) {
            $bundled['data_source']      = 'bundled';
            $this->memory_cache[ $year ] = $bundled;
            return $bundled;
        }

        $fallback = array(
            'schema_version' => '1.0',
            'region'         => 'CN',
            'timezone'       => 'Asia/Shanghai',
            'year'           => $year,
            'published'      => false,
            'papers'         => array(),
            'days'           => array(),
            'overrides'      => array(),
            'data_source'    => 'weekday_fallback',
        );

        $this->memory_cache[ $year ] = $fallback;
        return $fallback;
    }

    /**
     * Query override entry for a specific YYYY-MM-DD date if present.
     *
     * @param string $ymd Date in YYYY-MM-DD format.
     * @return array{override: ?array<string, mixed>, data_source: string}
     */
    public function get_date_override( string $ymd ): array {
        if ( class_exists( 'WPDate_Overrides' ) ) {
            $custom_map = WPDate_Overrides::get_active_map();
            if ( isset( $custom_map[ $ymd ] ) ) {
                return array(
                    'override'        => $custom_map[ $ymd ],
                    'data_source'     => 'custom_override',
                    'schedule_status' => 'custom',
                );
            }
        }

        if ( class_exists( 'WPDate_I18n' ) && ! WPDate_I18n::use_cn_statutory() ) {
            return array(
                'override'        => null,
                'data_source'     => 'lunar_only',
                'schedule_status' => 'lunar_only',
            );
        }

        $year      = (int) substr( $ymd, 0, 4 );
        $year_data = $this->get_year_data( $year );
        $override  = isset( $year_data['overrides'][ $ymd ] ) ? $year_data['overrides'][ $ymd ] : null;
        $status    = ! empty( $year_data['published'] ) ? 'published' : 'pending_announcement';

        return array(
            'override'        => $override,
            'data_source'     => $year_data['data_source'],
            'schedule_status' => $status,
        );
    }

    /**
     * Load and validate bundled data/holiday-cn-{year}.json file.
     *
     * @return array<string, mixed>|null
     */
    public function load_bundled_year( int $year ): ?array {
        $file = sprintf( '%s/holiday-cn-%04d.json', $this->data_dir, $year );
        if ( ! is_readable( $file ) ) {
            return null;
        }
        $raw = file_get_contents( $file );
        if ( false === $raw || '' === $raw ) {
            return null;
        }
        $decoded = json_decode( $raw, true );
        if ( ! is_array( $decoded ) ) {
            return null;
        }
        $normalized = self::validate_and_normalize_year_payload( $decoded, $year );
        if ( null !== $normalized ) {
            $normalized['file_sha256'] = hash( 'sha256', $raw );
        }
        return $normalized;
    }

    /**
     * Store a verified remote payload into WP Transient and persistent backup option.
     *
     * @param int                  $year    Calendar year.
     * @param array<string, mixed> $payload Verified payload.
     * @param int                  $ttl     Transient TTL in seconds.
     */
    public function save_synced_year( int $year, array $payload, int $ttl = 43200 ): bool {
        $normalized = self::validate_and_normalize_year_payload( $payload, $year );
        if ( null === $normalized ) {
            return false;
        }
        $normalized['synced_at'] = gmdate( 'c' );
        $this->write_transient( self::TRANSIENT_PREFIX . $year, $normalized, $ttl );
        $this->write_option( self::BACKUP_OPT_PREFIX . $year, $normalized );
        unset( $this->memory_cache[ $year ] );
        return true;
    }

    /**
     * Validate and normalize a holiday-cn / api.wpcy.com/date/v1 year JSON payload.
     *
     * Enforces:
     * 1. Exact year match, valid YYYY-MM-DD dates, no duplicate dates, boolean off-day flag.
     * 2. At least one official gov.cn paper URL.
     * 3. Total entries within [20, 50] and statutory off-days >= 20.
     *
     * @param array<string, mixed> $payload       Decoded JSON object.
     * @param int|null             $expected_year Optional expected year.
     * @param string|null          $error_reason  Populated with validation error message if invalid.
     * @return array<string, mixed>|null
     */
    public static function validate_and_normalize_year_payload(
        array $payload,
        ?int $expected_year = null,
        ?string &$error_reason = null
    ): ?array {
        if ( ! isset( $payload['year'] ) || ! is_int( $payload['year'] ) ) {
            $error_reason = 'missing_or_invalid_year';
            return null;
        }
        $year = $payload['year'];
        if ( null !== $expected_year && $year !== $expected_year ) {
            $error_reason = 'year_mismatch';
            return null;
        }
        if ( $year < 2000 || $year > 2100 ) {
            $error_reason = 'year_out_of_bounds';
            return null;
        }

        if ( empty( $payload['papers'] ) || ! is_array( $payload['papers'] ) ) {
            $error_reason = 'missing_papers';
            return null;
        }
        $has_gov_paper = false;
        $papers        = array();
        foreach ( $payload['papers'] as $paper ) {
            if ( ! is_string( $paper ) || '' === trim( $paper ) ) {
                continue;
            }
            $papers[] = $paper;
            if ( preg_match( '#^https?://([a-z0-9.-]+\.)?gov\.cn/#i', $paper ) ) {
                $has_gov_paper = true;
            }
        }
        if ( ! $has_gov_paper ) {
            $error_reason = 'missing_gov_cn_authority_url';
            return null;
        }

        if ( empty( $payload['days'] ) || ! is_array( $payload['days'] ) ) {
            $error_reason = 'missing_days';
            return null;
        }
        $total_days = count( $payload['days'] );
        if ( $total_days < 20 || $total_days > 50 ) {
            $error_reason = 'days_count_out_of_threshold';
            return null;
        }

        $overrides     = array();
        $days_out      = array();
        $off_day_count = 0;

        foreach ( $payload['days'] as $entry ) {
            if ( ! is_array( $entry ) || empty( $entry['date'] ) || ! is_string( $entry['date'] ) ) {
                $error_reason = 'invalid_day_entry';
                return null;
            }
            $ymd = $entry['date'];
            if ( ! preg_match( '/^(\d{4})-(\d{2})-(\d{2})$/', $ymd, $m ) ) {
                $error_reason = 'invalid_date_format';
                return null;
            }
            $ey = (int) $m[1];
            $em = (int) $m[2];
            $ed = (int) $m[3];
            if ( $ey !== $year || ! checkdate( $em, $ed, $ey ) ) {
                $error_reason = 'invalid_calendar_date';
                return null;
            }
            if ( isset( $overrides[ $ymd ] ) ) {
                $error_reason = 'duplicate_date_entry';
                return null;
            }

            $is_off = null;
            if ( array_key_exists( 'isOffDay', $entry ) && is_bool( $entry['isOffDay'] ) ) {
                $is_off = $entry['isOffDay'];
            } elseif ( array_key_exists( 'is_off_day', $entry ) && is_bool( $entry['is_off_day'] ) ) {
                $is_off = $entry['is_off_day'];
            }
            if ( null === $is_off ) {
                $error_reason = 'non_boolean_is_off_day';
                return null;
            }

            $name = isset( $entry['name'] ) && is_string( $entry['name'] ) ? trim( $entry['name'] ) : '';
            if ( '' === $name ) {
                $error_reason = 'empty_holiday_name';
                return null;
            }

            if ( $is_off ) {
                $off_day_count++;
            }
            $kind = $is_off ? 'statutory_holiday' : 'workday_override';

            $overrides[ $ymd ] = array(
                'name'       => $name,
                'isOffDay'   => $is_off,
                'is_off_day' => $is_off,
                'kind'       => $kind,
            );
            $days_out[]        = array(
                'date'       => $ymd,
                'name'       => $name,
                'isOffDay'   => $is_off,
                'is_off_day' => $is_off,
                'kind'       => $kind,
            );
        }

        if ( $off_day_count < 20 ) {
            $error_reason = 'insufficient_statutory_off_days';
            return null;
        }

        usort(
            $days_out,
            static function ( array $a, array $b ): int {
                return strcmp( $a['date'], $b['date'] );
            }
        );
        ksort( $overrides );

        return array(
            'schema_version' => '1.0',
            'region'         => 'CN',
            'timezone'       => 'Asia/Shanghai',
            'year'           => $year,
            'source'         => isset( $payload['source'] ) && is_string( $payload['source'] ) ? $payload['source'] : 'holiday-cn',
            'published'      => true,
            'release_id'     => isset( $payload['release_id'] ) && is_string( $payload['release_id'] ) ? $payload['release_id'] : '',
            'papers'         => $papers,
            'days'           => $days_out,
            'overrides'      => $overrides,
        );
    }

    private function read_transient( string $key ) {
        return function_exists( 'get_transient' ) ? get_transient( $key ) : false;
    }

    private function write_transient( string $key, $value, int $ttl ): void {
        if ( function_exists( 'set_transient' ) ) {
            set_transient( $key, $value, $ttl );
        }
    }

    private function read_option( string $key ) {
        return function_exists( 'get_option' ) ? get_option( $key, false ) : false;
    }

    private function write_option( string $key, $value ): void {
        if ( function_exists( 'update_option' ) ) {
            update_option( $key, $value, false );
        }
    }
}
