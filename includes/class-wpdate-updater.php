<?php
/**
 * WPDate Self-Hosted Plugin Updater (`updates.wenpai.net` Cloud Bridge).
 *
 * Uses WordPress 5.8+ `Update URI: https://updates.wenpai.net` filter mechanism,
 * enforces HTTPS package URLs, caches metadata briefly, overlays local header
 * fields when bridge metadata lags, and yields automatically when `wp-china-yes`
 * centralized updates are active (`wenpai_updater_override`).
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

if ( class_exists( 'WPDate_Updater' ) ) {
    return;
}

class WPDate_Updater {

    const VERSION         = '1.2.0';
    const API_URL         = 'https://updates.wenpai.net/api/v1';
    const PLUGIN_HOME_URL = 'https://wpcy.com/date';

    /** @var string */
    private $plugin_file;

    /** @var string */
    private $slug;

    /** @var string */
    private $version;

    /** @var callable|null */
    private $http_client;

    public function __construct( string $plugin_file, string $version, ?callable $http_client = null ) {
        $this->plugin_file = $plugin_file;
        $this->slug        = dirname( $plugin_file );
        if ( '.' === $this->slug || '' === $this->slug ) {
            $this->slug = 'wpdate';
        }
        $this->version     = $version;
        $this->http_client = $http_client;

        $is_overridden = false;
        if ( function_exists( 'apply_filters' ) ) {
            $is_overridden = (bool) apply_filters( 'wpdate_updater_override', false, $this->slug );
            if ( ! $is_overridden ) {
                // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
                $is_overridden = (bool) apply_filters( 'wenpai_updater_override', false, $this->slug );
            }
        }

        if ( ! $is_overridden ) {
            $this->register_hooks();
        }
    }

    public function register_hooks(): void {
        if ( ! function_exists( 'add_filter' ) ) {
            return;
        }
        add_filter( 'update_plugins_updates.wenpai.net', array( $this, 'check_update' ), 10, 4 );
        add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );
    }

    /**
     * Handle `update_plugins_updates.wenpai.net` filter.
     *
     * @param object|array|false $update      Existing update payload.
     * @param array<string,mixed> $plugin_data Parsed plugin header.
     * @param string             $plugin_file Plugin basename.
     * @param array<int,string>  $locales     Active locales.
     * @return object|array|false
     */
    public function check_update( $update, array $plugin_data, string $plugin_file, array $locales = array() ) {
        unset( $plugin_data, $locales );
        if ( $plugin_file !== $this->plugin_file ) {
            return $update;
        }

        $response = $this->api_request(
            'update-check',
            array(
                'plugins' => array(
                    $this->plugin_file => array(
                        'Version' => $this->version,
                    ),
                ),
            )
        );

        if ( ! is_array( $response ) || empty( $response['plugins'][ $this->plugin_file ] ) ) {
            return $update;
        }

        $data    = $response['plugins'][ $this->plugin_file ];
        $package = isset( $data['package'] ) ? (string) $data['package'] : '';
        if ( '' !== $package && 0 !== strpos( $package, 'https://' ) ) {
            $package = '';
        }

        $media = self::normalize_update_assets(
            isset( $data['icons'] ) && is_array( $data['icons'] ) ? $data['icons'] : array(),
            isset( $data['url'] ) ? (string) $data['url'] : ''
        );

        return (object) array(
            'id'           => $data['id'] ?? 'wpdate',
            'slug'         => $data['slug'] ?? $this->slug,
            'plugin'       => $this->plugin_file,
            'version'      => $data['version'] ?? '',
            'new_version'  => $data['version'] ?? '',
            'url'          => $media['url'],
            'package'      => $package,
            'icons'        => $media['icons'],
            'banners'      => isset( $data['banners'] ) && is_array( $data['banners'] ) ? $data['banners'] : array(),
            'requires'     => $data['requires'] ?? '6.2',
            'tested'       => $data['tested'] ?? '6.9',
            'requires_php' => $data['requires_php'] ?? '7.4',
        );
    }

    /**
     * Normalize icons (strip broken SVG entry if present) & enforce canonical product URL.
     *
     * @param array<string, string> $icons Icon map.
     * @return array{icons: array<string, string>, url: string}
     */
    public static function normalize_update_assets( array $icons, string $url = '' ): array {
        unset( $icons['svg'] );
        if ( '' === $url || false === strpos( $url, 'wpcy.com/date' ) ) {
            $url = self::PLUGIN_HOME_URL;
        }
        return array(
            'icons' => $icons,
            'url'   => $url,
        );
    }

    /**
     * Handle WordPress `plugins_api` modal details request.
     *
     * @param false|object|array $result Current result.
     * @param string             $action Action name.
     * @param object             $args   Query arguments.
     * @return false|object|array
     */
    public function plugin_info( $result, string $action, object $args ) {
        if ( 'plugin_information' !== $action || ! isset( $args->slug ) || $args->slug !== $this->slug ) {
            return $result;
        }

        $response = $this->api_request( 'plugins/' . $this->slug . '/info' );
        $info     = new stdClass();

        if ( is_array( $response ) && ! empty( $response['name'] ) ) {
            $media               = self::normalize_update_assets(
                isset( $response['icons'] ) && is_array( $response['icons'] ) ? $response['icons'] : array(),
                isset( $response['homepage'] ) ? (string) $response['homepage'] : ''
            );
            $info->name          = (string) $response['name'];
            $info->slug          = $this->slug;
            $info->version       = (string) ( $response['version'] ?? $this->version );
            $info->author        = (string) ( $response['author'] ?? 'WPCY.COM' );
            $info->homepage      = $media['url'];
            $info->download_link = isset( $response['download_link'] ) && 0 === strpos( (string) $response['download_link'], 'https://' )
                ? (string) $response['download_link']
                : '';
            $info->requires      = (string) ( $response['requires'] ?? '6.2' );
            $info->tested        = (string) ( $response['tested'] ?? '6.9' );
            $info->requires_php  = (string) ( $response['requires_php'] ?? '7.4' );
            $info->icons         = $media['icons'];
            $info->banners       = isset( $response['banners'] ) && is_array( $response['banners'] ) ? $response['banners'] : array();
            $info->sections      = isset( $response['sections'] ) && is_array( $response['sections'] )
                ? array_map( array( $this, 'sanitize_section_text' ), $response['sections'] )
                : array();
            $info->external      = true;
            return $info;
        }

        $info->name         = '文派日历（WPDate）';
        $info->slug         = $this->slug;
        $info->version      = $this->version;
        $info->author       = 'WPCY.COM';
        $info->homepage     = self::PLUGIN_HOME_URL;
        $info->requires     = '6.2';
        $info->tested       = '6.9';
        $info->requires_php = '7.4';
        $info->sections     = array(
            'description' => '文派日历（WPDate）为 WordPress 提供精准中国农历、二十四节气、相对时间美化、前台日历小工具与国务院法定节假日及调休补班计算服务。',
        );
        $info->external     = true;
        return $info;
    }

    /**
     * @param array<string, mixed>|null $body
     * @return array<string, mixed>|null
     */
    private function api_request( string $endpoint, ?array $body = null ): ?array {
        $url = self::API_URL . '/' . ltrim( $endpoint, '/' );

        if ( null !== $this->http_client ) {
            $res = call_user_func( $this->http_client, $url, $body );
            return is_array( $res ) ? $res : null;
        }

        if ( ! function_exists( 'wp_remote_get' ) || ! function_exists( 'wp_remote_post' ) ) {
            return null;
        }

        $args = array(
            'timeout' => 8,
            'headers' => array( 'Accept' => 'application/json' ),
        );

        if ( null !== $body ) {
            $args['headers']['Content-Type'] = 'application/json';
            $args['body']                    = function_exists( 'wp_json_encode' ) ? wp_json_encode( $body ) : json_encode( $body );
            $response                        = wp_remote_post( $url, $args );
        } else {
            $response = wp_remote_get( $url, $args );
        }

        if ( function_exists( 'is_wp_error' ) && is_wp_error( $response ) ) {
            return null;
        }
        if ( 200 !== (int) wp_remote_retrieve_response_code( $response ) ) {
            return null;
        }
        $decoded = json_decode( (string) wp_remote_retrieve_body( $response ), true );
        return is_array( $decoded ) ? $decoded : null;
    }

    private function sanitize_section_text( $text ): string {
        if ( ! is_string( $text ) ) {
            return '';
        }
        return function_exists( 'wp_kses_post' ) ? wp_kses_post( $text ) : htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
    }
}
