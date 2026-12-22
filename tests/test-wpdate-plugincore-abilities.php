<?php
/**
 * Offline PHP CLI test for WPDate PluginCore UpdaterClient and WP 6.9+ Abilities.
 *
 * Usage: php tests/test-wpdate-plugincore-abilities.php
 *
 * @package WPDate
 */

declare( strict_types=1 );

define( 'WPDATE_CLI_TEST', true );
define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['wpdate_pc_actions']         = array();
$GLOBALS['wpdate_pc_filters']         = array();
$GLOBALS['wpdate_pc_options']         = array();
$GLOBALS['wpdate_pc_site_transients'] = array();
$GLOBALS['wpdate_pc_can_manage']      = false;
$GLOBALS['wpdate_pc_ability_cats']    = array();
$GLOBALS['wpdate_pc_abilities']       = array();

class WP_Error {
    public $code;
    public $message;
    public $data;
    public function __construct( $code = '', $message = '', $data = '' ) {
        $this->code    = (string) $code;
        $this->message = (string) $message;
        $this->data    = $data;
    }
    public function get_error_code() { return $this->code; }
    public function get_error_message() { return $this->message; }
    public function get_error_data() { return $this->data; }
}

function is_wp_error( $thing ): bool { return $thing instanceof WP_Error; }
function __( string $text, string $domain = 'default' ): string { return $text; }
function plugin_basename( string $file ): string { return 'wpdate/wpdate.php'; }
function plugin_dir_path( string $file ): string { return rtrim( dirname( $file ), '/\\' ) . '/'; }
function plugin_dir_url( string $file ): string { return 'https://example.test/wp-content/plugins/wpdate/'; }
function add_action( string $hook, $cb, int $priority = 10, int $args = 1 ): bool {
    $GLOBALS['wpdate_pc_actions'][ $hook ][ $priority ][] = $cb;
    return true;
}
function add_filter( string $hook, $cb, int $priority = 10, int $args = 1 ): bool {
    $GLOBALS['wpdate_pc_filters'][ $hook ][ $priority ][] = array( 'cb' => $cb, 'args' => $args );
    return true;
}
function remove_all_filters( string $hook ): bool {
    unset( $GLOBALS['wpdate_pc_filters'][ $hook ] );
    return true;
}
function has_filter( string $hook ): bool {
    return ! empty( $GLOBALS['wpdate_pc_filters'][ $hook ] );
}
function apply_filters( string $hook, $value, ...$extra ) {
    if ( empty( $GLOBALS['wpdate_pc_filters'][ $hook ] ) ) {
        return $value;
    }
    $prios = $GLOBALS['wpdate_pc_filters'][ $hook ];
    ksort( $prios );
    foreach ( $prios as $items ) {
        foreach ( $items as $item ) {
            $all       = array_merge( array( $value ), $extra );
            $call_args = $item['args'] > 0 ? array_slice( $all, 0, $item['args'] ) : array();
            $value     = call_user_func_array( $item['cb'], $call_args );
        }
    }
    return $value;
}
function do_action( string $hook ): void {
    if ( empty( $GLOBALS['wpdate_pc_actions'][ $hook ] ) ) {
        return;
    }
    $prios = $GLOBALS['wpdate_pc_actions'][ $hook ];
    ksort( $prios );
    foreach ( $prios as $cbs ) {
        foreach ( $cbs as $cb ) {
            call_user_func( $cb );
        }
    }
}
function get_option( string $key, $default = false ) {
    return array_key_exists( $key, $GLOBALS['wpdate_pc_options'] ) ? $GLOBALS['wpdate_pc_options'][ $key ] : $default;
}
function update_option( string $key, $value, $autoload = null ): bool {
    $GLOBALS['wpdate_pc_options'][ $key ] = $value;
    return true;
}
function get_site_transient( string $key ) {
    return array_key_exists( $key, $GLOBALS['wpdate_pc_site_transients'] ) ? $GLOBALS['wpdate_pc_site_transients'][ $key ] : false;
}
function set_site_transient( string $key, $value, int $ttl = 0 ): bool {
    $GLOBALS['wpdate_pc_site_transients'][ $key ] = $value;
    return true;
}
function delete_site_transient( string $key ): bool {
    unset( $GLOBALS['wpdate_pc_site_transients'][ $key ] );
    return true;
}
function current_user_can( string $cap ): bool {
    return 'manage_options' === $cap && ! empty( $GLOBALS['wpdate_pc_can_manage'] );
}
function wp_register_ability_category( string $slug, array $args ): bool {
    $GLOBALS['wpdate_pc_ability_cats'][ $slug ] = $args;
    return true;
}
function wp_has_ability_category( string $slug ): bool {
    return isset( $GLOBALS['wpdate_pc_ability_cats'][ $slug ] );
}
function wp_register_ability( string $name, array $args ): bool {
    $GLOBALS['wpdate_pc_abilities'][ $name ] = $args;
    return true;
}
function wp_has_ability( string $name ): bool {
    return isset( $GLOBALS['wpdate_pc_abilities'][ $name ] );
}
function wp_parse_url( string $url, int $component = -1 ) {
    return parse_url( $url, $component );
}
function wp_json_encode( $data, int $options = 0, int $depth = 512 ) {
    return json_encode( $data, $options, max( 1, $depth ) );
}

$passed = 0;
$failed = 0;
$assert = static function ( bool $cond, string $label ) use ( &$passed, &$failed ): void {
    if ( $cond ) {
        ++$passed;
        echo "PASS: {$label}\n";
    } else {
        ++$failed;
        fwrite( STDERR, "FAIL: {$label}\n" );
    }
};

require_once dirname( __DIR__ ) . '/wpdate.php';
do_action( 'plugins_loaded' );

$assert( class_exists( '\WenPai\PluginCore\Updater\UpdaterClient' ), 'UpdaterClient boots via lib/wenpai-admin-ui/core/load.php' );

add_filter(
    'wenpai_core_pre_resolve_host',
    static function ( $pre, $host ) {
        return 'updates.wenpai.net' === $host ? array( '93.184.216.34' ) : $pre;
    },
    10,
    2
);

// 1. UpdaterClient registration and override filter.
$updater = WPDate_Updater::instance();
$assert( $updater instanceof WPDate_Updater && $updater->is_registered(), 'WPDate_Updater boots on plugins_loaded@20 and registers hooks' );
$assert( $updater->get_client() instanceof \WenPai\PluginCore\Updater\UpdaterClient, 'WPDate_Updater delegates to PluginCore UpdaterClient' );
$assert( has_filter( 'update_plugins_updates.wenpai.net' ), 'update_plugins_updates.wenpai.net filter registered' );
$assert( has_filter( 'plugins_api' ), 'plugins_api filter registered' );
$assert( has_filter( 'upgrader_pre_download' ), 'upgrader_pre_download integrity guard registered' );

add_filter( 'wpdate_updater_override', static function () { return true; } );
$yielded = new WPDate_Updater( 'wpdate/wpdate.php', WPDATE_VERSION );
$assert( ! $yielded->is_registered(), 'WPDate_Updater yields when wpdate_updater_override is true' );

$direct_yielded = new \WenPai\PluginCore\Updater\UpdaterClient(
    'wpdate/wpdate.php',
    WPDATE_VERSION,
    array( 'slug' => 'wpdate', 'home_url' => WPDate_Updater::PLUGIN_HOME_URL )
);
$assert( ! $direct_yielded->register(), 'UpdaterClient honors wpdate_updater_override directly' );
remove_all_filters( 'wpdate_updater_override' );

$captured_url = '';
$mock_client  = new \WenPai\PluginCore\Updater\UpdaterClient(
    'wpdate/wpdate.php',
    WPDATE_VERSION,
    array(
        'slug'      => 'wpdate',
        'home_url'  => WPDate_Updater::PLUGIN_HOME_URL,
        'api_url'   => WPDate_Updater::API_URL,
        'transport' => static function ( string $url ) use ( &$captured_url ): array {
            $captured_url = $url;
            return array(
                'response' => array( 'code' => 200 ),
                'body'     => wp_json_encode(
                    array(
                        'plugins' => array(
                            'wpdate/wpdate.php' => array(
                                'slug'    => 'wpdate',
                                'version' => '2.2.0',
                                'package' => 'https://updates.wenpai.net/downloads/wpdate-2.2.0.zip',
                                'sha256'  => str_repeat( 'b', 64 ),
                            ),
                        ),
                    )
                ),
            );
        },
    )
);
$upd = $mock_client->check_update( false, array( 'Version' => WPDATE_VERSION ), 'wpdate/wpdate.php', array() );
$assert( 'https://updates.wenpai.net/api/v1/update-check' === $captured_url, 'UpdaterClient posts to https://updates.wenpai.net/api/v1/update-check' );
$assert( is_object( $upd ) && '2.2.0' === ( $upd->new_version ?? '' ), 'UpdaterClient parses newer release payload cleanly' );

// 2. WP 6.9+ Core Ability (`wpdate/status`).
do_action( 'wp_abilities_api_categories_init' );
do_action( 'wp_abilities_api_init' );

$assert( isset( $GLOBALS['wpdate_pc_ability_cats']['wpdate'] ), 'wpdate ability category registered' );
$assert( isset( $GLOBALS['wpdate_pc_abilities']['wpdate/status'] ), 'wpdate/status ability registered' );

$ability = $GLOBALS['wpdate_pc_abilities']['wpdate/status'];
$ann     = $ability['meta']['annotations'] ?? array();
$assert( true === ( $ann['readonly'] ?? null ) && false === ( $ann['destructive'] ?? null ) && true === ( $ann['idempotent'] ?? null ), 'wpdate/status annotations are readonly=true, destructive=false, idempotent=true' );

$GLOBALS['wpdate_pc_can_manage'] = false;
$assert( false === call_user_func( $ability['permission_callback'] ), 'wpdate/status denies non-admin (manage_options = false)' );

$GLOBALS['wpdate_pc_can_manage'] = true;
$assert( true === call_user_func( $ability['permission_callback'] ), 'wpdate/status allows admin (manage_options = true)' );

$secret_canary                                     = 'wpdate_secret_canary_value_456789';
$GLOBALS['wpdate_pc_options']['wpdate_secret_key'] = $secret_canary;
$status = call_user_func( $ability['execute_callback'], array() );
$json   = (string) wp_json_encode( $status );
$assert( 'wpdate' === ( $status['plugin'] ?? '' ) && WPDATE_VERSION === ( $status['version'] ?? '' ) && true === ( $status['active'] ?? false ), 'wpdate/status returns plugin slug, version, and active=true' );
$assert( '' !== ( $status['core_version'] ?? '' ), 'wpdate/status reports non-empty core_version' );
$assert( false === strpos( $json, $secret_canary ), 'wpdate/status leaks zero secrets' );

echo sprintf( "Assertions: %d | Failures: %d\n", $passed + $failed, $failed );
exit( $failed > 0 ? 1 : 0 );
