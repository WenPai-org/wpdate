<?php
/**
 * WPDate Public Calendar Gateway Synchronizer & Signature/Schema Verifier.
 *
 * Pulls static holiday calendars from Wenpai unified API gateways:
 * - Primary: https://api.wpcy.com/date/v1
 * - Overseas Mirror: https://api.wpcy.net/date/v1
 *
 * Verifies SHA-256 checksums against meta.json (and optional Ed25519 detached
 * signature when present), validates JSON schema, writes WP Transients, and
 * falls back automatically to bundled local snapshots on any failure.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Sync {

    const GATEWAY_PRIMARY = 'https://api.wpcy.com/date/v1';
    const GATEWAY_MIRROR  = 'https://api.wpcy.net/date/v1';

    const META_TRANSIENT  = 'wpdate_remote_meta';
    const STATUS_OPTION   = 'wpdate_sync_status';
    const CRON_HOOK       = 'wpdate_daily_calendar_sync';

    /** @var WPDate_Holiday_Store */
    private $store;

    /** @var callable|null */
    private $http_fetcher;

    public function __construct( WPDate_Holiday_Store $store, ?callable $http_fetcher = null ) {
        $this->store        = $store;
        $this->http_fetcher = $http_fetcher;
    }

    public function set_http_fetcher( ?callable $fetcher ): void {
        $this->http_fetcher = $fetcher;
    }

    /**
     * Return ordered gateway base URLs according to saved gateway mode.
     *
     * Supported modes:
     * - 'auto': primary (api.wpcy.com) -> overseas mirror (api.wpcy.net)
     * - 'primary': api.wpcy.com only
     * - 'mirror': api.wpcy.net -> primary fallback
     * - 'mirror_only': api.wpcy.net only
     *
     * @param string|null $mode Optional explicit mode override.
     * @return array<int, string>
     */
    public function get_gateway_endpoints( ?string $mode = null ): array {
        if ( null === $mode ) {
            $mode = function_exists( 'get_option' )
                ? (string) get_option( 'wpdate_gateway_mode', 'auto' )
                : 'auto';
        }

        switch ( $mode ) {
            case 'primary':
                return array( self::GATEWAY_PRIMARY );
            case 'mirror_only':
                return array( self::GATEWAY_MIRROR );
            case 'mirror':
                return array( self::GATEWAY_MIRROR, self::GATEWAY_PRIMARY );
            case 'auto':
            default:
                return array( self::GATEWAY_PRIMARY, self::GATEWAY_MIRROR );
        }
    }

    /**
     * Fetch and validate remote meta.json manifest across configured gateways.
     *
     * @param bool        $force Bypass transient cache.
     * @param string|null $mode  Gateway mode override.
     * @return array<string, mixed>
     */
    public function fetch_remote_meta( bool $force = false, ?string $mode = null ): array {
        if ( ! $force && function_exists( 'get_transient' ) ) {
            $cached = get_transient( self::META_TRANSIENT );
            if ( is_array( $cached ) && ! empty( $cached['ok'] ) ) {
                return $cached;
            }
        }

        $errors = array();
        foreach ( $this->get_gateway_endpoints( $mode ) as $base_url ) {
            $url = rtrim( $base_url, '/' ) . '/meta.json';
            $res = $this->http_get( $url );
            if ( ! $res['ok'] ) {
                $errors[] = $base_url . ': ' . $res['error'];
                continue;
            }

            $meta = json_decode( $res['body'], true );
            if ( ! is_array( $meta ) || empty( $meta['schema_version'] ) || empty( $meta['files'] ) || ! is_array( $meta['files'] ) ) {
                $errors[] = $base_url . ': invalid_meta_schema';
                continue;
            }

            if ( ! $this->verify_optional_signature( $res['body'], $meta ) ) {
                $errors[] = $base_url . ': invalid_ed25519_signature';
                continue;
            }

            $result = array(
                'ok'         => true,
                'gateway'    => $base_url,
                'release_id' => isset( $meta['release_id'] ) ? (string) $meta['release_id'] : '',
                'years'      => isset( $meta['years'] ) && is_array( $meta['years'] ) ? array_map( 'intval', $meta['years'] ) : array(),
                'files'      => $meta['files'],
                'fetched_at' => gmdate( 'c' ),
            );

            if ( function_exists( 'set_transient' ) ) {
                set_transient( self::META_TRANSIENT, $result, 6 * 3600 );
            }
            return $result;
        }

        return array(
            'ok'     => false,
            'error'  => implode( '; ', $errors ),
            'errors' => $errors,
        );
    }

    /**
     * Synchronize a single year's holiday dataset from api.wpcy.com/date/v1/cn/{year}.json
     * (or overseas mirror api.wpcy.net/date/v1/cn/{year}.json), verify SHA-256 & schema,
     * and gracefully fall back to local bundled snapshot if remote fails.
     *
     * @param int         $year  Target calendar year.
     * @param bool        $force Force refresh even if transient exists.
     * @param string|null $mode  Gateway mode override.
     * @return array<string, mixed>
     */
    public function sync_year( int $year, bool $force = false, ?string $mode = null ): array {
        $ttl = 12 * 3600;
        if ( ! $force && function_exists( 'get_transient' ) ) {
            $existing = get_transient( WPDate_Holiday_Store::TRANSIENT_PREFIX . $year );
            if ( is_array( $existing ) && isset( $existing['year'] ) && (int) $existing['year'] === $year ) {
                return array(
                    'ok'          => true,
                    'year'        => $year,
                    'source'      => 'transient_cache',
                    'release_id'  => isset( $existing['release_id'] ) ? (string) $existing['release_id'] : '',
                    'days_count'  => isset( $existing['days'] ) ? count( $existing['days'] ) : 0,
                );
            }
        }

        $meta          = $this->fetch_remote_meta( $force, $mode );
        $rel_path      = sprintf( 'cn/%04d.json', $year );
        $expected_hash = '';
        if ( ! empty( $meta['ok'] ) && isset( $meta['files'][ $rel_path ]['sha256'] ) ) {
            $expected_hash = strtolower( (string) $meta['files'][ $rel_path ]['sha256'] );
        }

        $errors = array();
        foreach ( $this->get_gateway_endpoints( $mode ) as $base_url ) {
            $url = sprintf( '%s/cn/%04d.json', rtrim( $base_url, '/' ), $year );
            $res = $this->http_get( $url );
            if ( ! $res['ok'] ) {
                $errors[] = $base_url . ': ' . $res['error'];
                continue;
            }

            $actual_hash = hash( 'sha256', $res['body'] );
            if ( '' !== $expected_hash && ! hash_equals( $expected_hash, $actual_hash ) ) {
                $errors[] = $base_url . ': sha256_mismatch';
                continue;
            }

            $decoded = json_decode( $res['body'], true );
            if ( ! is_array( $decoded ) ) {
                $errors[] = $base_url . ': invalid_json';
                continue;
            }

            if ( ! $this->verify_payload_integrity( $decoded ) ) {
                $errors[] = $base_url . ': payload_integrity_mismatch';
                continue;
            }

            $reason     = null;
            $normalized = WPDate_Holiday_Store::validate_and_normalize_year_payload( $decoded, $year, $reason );
            if ( null === $normalized ) {
                $errors[] = $base_url . ': schema_' . (string) $reason;
                continue;
            }

            if ( '' === $normalized['release_id'] && ! empty( $meta['release_id'] ) ) {
                $normalized['release_id'] = (string) $meta['release_id'];
            }
            $normalized['sha256']  = $actual_hash;
            $normalized['gateway'] = $base_url;

            $this->store->save_synced_year( $year, $normalized, $ttl );
            $status = array(
                'ok'           => true,
                'year'         => $year,
                'source'       => 'remote_synced',
                'gateway'      => $base_url,
                'sha256'       => $actual_hash,
                'release_id'   => $normalized['release_id'],
                'days_count'   => count( $normalized['days'] ),
                'last_sync_at' => gmdate( 'c' ),
            );
            $this->record_sync_status( $status );
            return $status;
        }

        // Graceful fallback to local bundled snapshot or weekday fallback.
        $fallback_data = $this->store->get_year_data( $year );
        $fallback_res  = array(
            'ok'              => false,
            'fallback_active' => true,
            'year'            => $year,
            'source'          => $fallback_data['data_source'],
            'days_count'      => count( $fallback_data['days'] ),
            'error'           => implode( '; ', $errors ),
            'last_sync_at'    => gmdate( 'c' ),
        );
        $this->record_sync_status( $fallback_res );
        return $fallback_res;
    }

    /**
     * Synchronize bundled + current/next calendar years in one batch.
     *
     * @param bool        $force Force refresh.
     * @param string|null $mode  Gateway mode override.
     * @return array<string, mixed>
     */
    public function sync_active_years( bool $force = false, ?string $mode = null ): array {
        $tz           = new DateTimeZone( 'Asia/Shanghai' );
        $current_year = (int) ( new DateTimeImmutable( 'now', $tz ) )->format( 'Y' );
        $years        = array_unique(
            array_merge(
                $this->store->get_bundled_years(),
                array( $current_year, $current_year + 1 )
            )
        );
        sort( $years );

        $results = array();
        $any_ok  = false;
        foreach ( $years as $yr ) {
            $res              = $this->sync_year( (int) $yr, $force, $mode );
            $results[ $yr ]   = $res;
            $any_ok           = $any_ok || ! empty( $res['ok'] );
        }

        return array(
            'ok'      => $any_ok,
            'years'   => $years,
            'results' => $results,
        );
    }

    /**
     * Fetch on-demand monthly full almanac shard (`/almanac/{year}/{mm}.json`)
     * with 30-day WP Transient caching and automatic mirror failover.
     *
     * @return array<string, mixed>
     */
    public function fetch_month_almanac( int $year, int $month, bool $force = false, ?string $mode = null ): array {
        if ( $year < 1901 || $year > 2100 || $month < 1 || $month > 12 ) {
            return array( 'ok' => false, 'error' => 'invalid_year_or_month' );
        }
        $tkey = sprintf( 'wpdate_almanac_%04d_%02d', $year, $month );
        if ( ! $force && function_exists( 'get_transient' ) ) {
            $cached = get_transient( $tkey );
            if ( is_array( $cached ) && ! empty( $cached['days'] ) ) {
                return array( 'ok' => true, 'source' => 'transient_cache', 'data' => $cached );
            }
        }

        foreach ( $this->get_gateway_endpoints( $mode ) as $base_url ) {
            $url = sprintf( '%s/almanac/%04d/%02d.json', rtrim( $base_url, '/' ), $year, $month );
            $res = $this->http_get( $url );
            if ( ! $res['ok'] ) {
                continue;
            }
            $decoded = json_decode( $res['body'], true );
            if ( ! is_array( $decoded ) || empty( $decoded['days'] ) || ! is_array( $decoded['days'] ) ) {
                continue;
            }
            if ( function_exists( 'set_transient' ) ) {
                set_transient( $tkey, $decoded, 30 * 86400 );
            }
            return array(
                'ok'      => true,
                'source'  => 'remote_synced',
                'gateway' => $base_url,
                'data'    => $decoded,
            );
        }

        return array( 'ok' => false, 'error' => 'remote_almanac_unavailable' );
    }

    /**
     * Return human-readable local & remote version status summary for settings UI.
     *
     * @return array<string, mixed>
     */
    public function get_version_summary(): array {
        $bundled_years = $this->store->get_bundled_years();
        $local_hashes  = array();
        foreach ( $bundled_years as $yr ) {
            $b = $this->store->load_bundled_year( $yr );
            if ( null !== $b && ! empty( $b['file_sha256'] ) ) {
                $local_hashes[ $yr ] = substr( $b['file_sha256'], 0, 12 );
            }
        }

        $last_status = function_exists( 'get_option' ) ? get_option( self::STATUS_OPTION, array() ) : array();
        $remote_meta = function_exists( 'get_transient' ) ? get_transient( self::META_TRANSIENT ) : false;

        return array(
            'plugin_version'  => defined( 'WPDATE_VERSION' ) ? WPDATE_VERSION : '2.0.0',
            'gateway_mode'    => function_exists( 'get_option' ) ? (string) get_option( 'wpdate_gateway_mode', 'auto' ) : 'auto',
            'primary_gateway' => self::GATEWAY_PRIMARY,
            'mirror_gateway'  => self::GATEWAY_MIRROR,
            'bundled_years'   => $bundled_years,
            'local_hashes'    => $local_hashes,
            'remote_release'  => is_array( $remote_meta ) && ! empty( $remote_meta['release_id'] ) ? (string) $remote_meta['release_id'] : '',
            'remote_gateway'  => is_array( $remote_meta ) && ! empty( $remote_meta['gateway'] ) ? (string) $remote_meta['gateway'] : '',
            'last_status'     => is_array( $last_status ) ? $last_status : array(),
        );
    }

    /**
     * Verify canonical payload SHA-256 when payload includes `content_sha256`.
     *
     * @param array<string, mixed> $decoded Decoded JSON payload.
     */
    private function verify_payload_integrity( array $decoded ): bool {
        if ( empty( $decoded['content_sha256'] ) || ! is_string( $decoded['content_sha256'] ) ) {
            return true;
        }
        if ( empty( $decoded['days'] ) || ! is_array( $decoded['days'] ) || empty( $decoded['year'] ) ) {
            return false;
        }
        $canonical_items = array();
        foreach ( $decoded['days'] as $item ) {
            if ( ! is_array( $item ) || empty( $item['date'] ) ) {
                return false;
            }
            $is_off = isset( $item['isOffDay'] ) ? (bool) $item['isOffDay'] : (bool) ( $item['is_off_day'] ?? false );
            $canonical_items[] = sprintf( '%s:%s:%d', $item['date'], $item['name'] ?? '', $is_off ? 1 : 0 );
        }
        sort( $canonical_items );
        $canonical_str = $decoded['year'] . '|' . implode( ',', $canonical_items );
        $computed      = hash( 'sha256', $canonical_str );
        return hash_equals( strtolower( $decoded['content_sha256'] ), $computed );
    }

    /**
     * Verify optional Ed25519 detached signature when `signature` & `public_key` exist.
     *
     * @param string               $raw_body Raw response body.
     * @param array<string, mixed> $meta     Parsed meta object.
     */
    private function verify_optional_signature( string $raw_body, array $meta ): bool {
        $pubkey_hex = defined( 'WPDATE_SIGNING_PUBKEY_HEX' ) ? (string) WPDATE_SIGNING_PUBKEY_HEX : '';
        if ( '' === $pubkey_hex || empty( $meta['signature'] ) || ! function_exists( 'sodium_crypto_sign_verify_detached' ) ) {
            return true;
        }
        $sig_bin = hex2bin( (string) $meta['signature'] );
        $key_bin = hex2bin( $pubkey_hex );
        if ( false === $sig_bin || false === $key_bin ) {
            return false;
        }
        $unsigned = $meta;
        unset( $unsigned['signature'] );
        $canonical = json_encode( $unsigned, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
        if ( false === $canonical ) {
            return false;
        }
        return sodium_crypto_sign_verify_detached( $sig_bin, $canonical, $key_bin );
    }

    /**
     * Perform HTTP GET via injected test callable or WordPress wp_remote_get().
     *
     * @return array{ok: bool, status: int, body: string, error: string}
     */
    private function http_get( string $url ): array {
        if ( null !== $this->http_fetcher ) {
            return call_user_func( $this->http_fetcher, $url );
        }

        if ( function_exists( 'wp_remote_get' ) ) {
            $resp = wp_remote_get(
                $url,
                array(
                    'timeout' => 5,
                    'headers' => array(
                        'Accept'     => 'application/json',
                        'User-Agent' => 'WPDate/' . ( defined( 'WPDATE_VERSION' ) ? WPDATE_VERSION : '2.0.0' ),
                    ),
                )
            );
            if ( function_exists( 'is_wp_error' ) && is_wp_error( $resp ) ) {
                return array(
                    'ok'     => false,
                    'status' => 0,
                    'body'   => '',
                    'error'  => $resp->get_error_message(),
                );
            }
            $code = (int) wp_remote_retrieve_response_code( $resp );
            $body = (string) wp_remote_retrieve_body( $resp );
            if ( 200 !== $code || '' === $body ) {
                return array(
                    'ok'     => false,
                    'status' => $code,
                    'body'   => '',
                    'error'  => 'http_' . $code,
                );
            }
            return array(
                'ok'     => true,
                'status' => 200,
                'body'   => $body,
                'error'  => '',
            );
        }

        return array(
            'ok'     => false,
            'status' => 0,
            'body'   => '',
            'error'  => 'http_client_unavailable',
        );
    }

    /**
     * Save latest sync status snapshot to WP options.
     *
     * @param array<string, mixed> $status Sync status payload.
     */
    private function record_sync_status( array $status ): void {
        if ( function_exists( 'update_option' ) ) {
            update_option( self::STATUS_OPTION, $status, false );
        }
    }
}
