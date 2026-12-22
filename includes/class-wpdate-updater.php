<?php
/**
 * WPDate Self-Hosted Plugin Updater (`updates.wenpai.net` Cloud Bridge).
 *
 * Thin adapter delegating runtime update checks, plugin modal details, and
 * package integrity verification to `\WenPai\PluginCore\Updater\UpdaterClient`
 * while preserving the `WPDate_Updater` class signature and offline test stubs.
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

    const VERSION         = '1.3.0';
    const API_URL         = 'https://updates.wenpai.net/api/v1';
    const PLUGIN_HOME_URL = 'https://wpcy.com/date';

    /** @var self|null */
    private static $instance = null;

    /** @var string */
    private $plugin_file;

    /** @var string */
    private $slug;

    /** @var string */
    private $version;

    /** @var callable|null */
    private $http_client;

    /** @var \WenPai\PluginCore\Updater\UpdaterClient|null */
    private $client = null;

    /** @var bool */
    private $hooks_registered = false;

    /**
     * Boot singleton updater on `plugins_loaded@20` (after PluginCore and WPCY hooks).
     *
     * @return self
     */
    public static function boot(): self {
        if ( null === self::$instance ) {
            $basename = function_exists( 'plugin_basename' ) && defined( 'WPDATE_PLUGIN_FILE' )
                ? plugin_basename( WPDATE_PLUGIN_FILE )
                : 'wpdate/wpdate.php';
            $version  = defined( 'WPDATE_VERSION' ) ? (string) WPDATE_VERSION : '2.1.1';
            self::$instance = new self( $basename, $version );
        }
        return self::$instance;
    }

    /**
     * Return booted singleton instance if initialized.
     *
     * @return self|null
     */
    public static function instance(): ?self {
        return self::$instance;
    }

    public function __construct( string $plugin_file, string $version, ?callable $http_client = null ) {
        $this->plugin_file = $plugin_file;
        $this->slug        = dirname( $plugin_file );
        if ( '.' === $this->slug || '' === $this->slug ) {
            $this->slug = 'wpdate';
        }
        $this->version     = $version;
        $this->http_client = $http_client;

        $this->ensure_core_loaded();
        $this->client = $this->build_core_client();

        if ( ! $this->is_overridden() ) {
            $this->register_hooks();
        }
    }

    /**
     * Return underlying PluginCore UpdaterClient when booted.
     *
     * @return \WenPai\PluginCore\Updater\UpdaterClient|null
     */
    public function get_client(): ?\WenPai\PluginCore\Updater\UpdaterClient {
        return $this->client;
    }

    /**
     * Whether standalone update hooks were registered by this instance.
     *
     * @return bool
     */
    public function is_registered(): bool {
        return $this->hooks_registered;
    }

    public function register_hooks(): void {
        if ( $this->hooks_registered || ! function_exists( 'add_filter' ) ) {
            return;
        }
        add_filter( 'update_plugins_updates.wenpai.net', array( $this, 'check_update' ), 10, 4 );
        add_filter( 'plugins_api', array( $this, 'plugin_info' ), 20, 3 );

        if ( null !== $this->client ) {
            $guard = $this->client->get_integrity_guard();
            add_filter( 'upgrader_pre_download', array( $guard, 'enforce_pre_download' ), 1, 4 );
            add_filter( 'upgrader_pre_download', array( $guard, 'verify_final_download' ), PHP_INT_MAX, 4 );
            if ( function_exists( 'add_action' ) ) {
                add_action( 'upgrader_process_complete', array( $this->client, 'on_upgrader_complete' ), 10, 2 );
            }
        }

        $this->hooks_registered = true;
    }

    /**
     * Handle `update_plugins_updates.wenpai.net` filter.
     *
     * @param object|array|false  $update      Existing update payload.
     * @param array<string,mixed> $plugin_data Parsed plugin header.
     * @param string              $plugin_file Plugin basename.
     * @param array<int,string>   $locales     Active locales.
     * @return object|array|false
     */
    public function check_update( $update, array $plugin_data, string $plugin_file, array $locales = array() ) {
        if ( $plugin_file !== $this->plugin_file || is_array( $update ) || is_object( $update ) ) {
            return $update;
        }

        if ( null !== $this->client && null === $this->http_client ) {
            if ( ! isset( $plugin_data['Version'] ) ) {
                $plugin_data['Version'] = $this->version;
            }
            return $this->client->check_update( $update, $plugin_data, $plugin_file, $locales );
        }

        $response = $this->legacy_api_request(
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
     * Normalize icons (strip broken SVG entry if present) and enforce canonical product URL.
     *
     * @param array<string, string> $icons Icon map.
     * @param string                $url   Candidate homepage URL.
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
        if ( is_object( $result ) || is_array( $result ) ) {
            return $result;
        }

        if ( null !== $this->client && null === $this->http_client ) {
            return $this->client->plugin_info( $result, $action, $args );
        }

        $response = $this->legacy_api_request( 'plugins/' . $this->slug . '/info' );
        $info     = new stdClass();

        if ( is_array( $response ) && ! empty( $response['name'] ) ) {
            $media               = self::normalize_update_assets(
                isset( $response['icons'] ) && is_array( $response['icons'] ) ? $response['icons'] : array(),
                isset( $response['homepage'] ) ? (string) $response['homepage'] : ''
            );
            $info->name          = (string) $response['name'];
            $info->slug          = $this->slug;
            $info->version       = (string) ( $response['version'] ?? $this->version );
            $info->author        = (string) ( $response['author'] ?? '文派开源' );
            $info->homepage      = $media['url'];
            $info->requires      = (string) ( $response['requires'] ?? '6.2' );
            $info->tested        = (string) ( $response['tested'] ?? '6.9' );
            $info->requires_php  = (string) ( $response['requires_php'] ?? '7.4' );
            $info->download_link = (string) ( $response['download_link'] ?? '' );
            $info->icons         = $media['icons'];
            $info->sections      = array();
            if ( isset( $response['sections'] ) && is_array( $response['sections'] ) ) {
                foreach ( $response['sections'] as $key => $value ) {
                    $info->sections[ (string) $key ] = $this->sanitize_section_text( $value );
                }
            }
            $info->external = true;
            return $info;
        }

        $info->name         = '文派日历';
        $info->slug         = $this->slug;
        $info->version      = $this->version;
        $info->author       = '文派开源';
        $info->homepage     = self::PLUGIN_HOME_URL;
        $info->requires     = '6.2';
        $info->tested       = '6.9';
        $info->requires_php = '7.4';
        $info->sections     = array(
            'description' => '文派日历（WPDate）：为 WordPress 提供中国农历、二十四节气、相对时间美化、前台日历小工具与国务院法定节假日及调休补班计算服务。',
        );
        $info->external     = true;
        return $info;
    }

    private function ensure_core_loaded(): void {
        if ( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
            return;
        }
        $core_loader = dirname( __DIR__ ) . '/lib/wenpai-admin-ui/core/load.php';
        if ( is_readable( $core_loader ) ) {
            require_once $core_loader;
        }
    }

    private function build_core_client(): ?\WenPai\PluginCore\Updater\UpdaterClient {
        if ( ! class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ) ) {
            return null;
        }
        $options = array(
            'slug'            => $this->slug,
            'home_url'        => self::PLUGIN_HOME_URL,
            'api_url'         => self::API_URL,
            'override_filter' => 'wpdate_updater_override',
        );
        if ( defined( 'WPDATE_PLUGIN_DIR' ) ) {
            $options['plugins_root'] = dirname( rtrim( (string) WPDATE_PLUGIN_DIR, '/\\' ) );
        }
        return new \WenPai\PluginCore\Updater\UpdaterClient( $this->plugin_file, $this->version, $options );
    }

    private function is_overridden(): bool {
        if ( ! function_exists( 'apply_filters' ) ) {
            return false;
        }
        if ( (bool) apply_filters( 'wpdate_updater_override', false, $this->slug, $this->plugin_file ) ) {
            return true;
        }
        // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound -- Shared WenPai updater takeover hook.
        return (bool) apply_filters( 'wenpai_updater_override', false, $this->slug, $this->plugin_file );
    }

    /**
     * Legacy test-stub transport path used only when a test injects $http_client.
     *
     * @param array<string, mixed>|null $body Optional POST payload.
     * @return array<string, mixed>|null
     */
    private function legacy_api_request( string $endpoint, ?array $body = null ): ?array {
        if ( null === $this->http_client ) {
            return null;
        }
        $url = self::API_URL . '/' . ltrim( $endpoint, '/' );
        $res = call_user_func( $this->http_client, $url, $body );
        return is_array( $res ) ? $res : null;
    }

    private function sanitize_section_text( $text ): string {
        if ( ! is_string( $text ) ) {
            return '';
        }
        return function_exists( 'wp_kses_post' ) ? wp_kses_post( $text ) : htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
    }
}
