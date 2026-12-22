<?php
/**
 * Offline unit tests for WPDate Golden Template v0.16.2:
 * - MULTISITE-STD-2026-20 (M2 site-scoped store, blog_id isolation, scope banner, wp_delete_site cleanup)
 * - SuiteRegistrar (multisite_profile: M2) + D-54 UsageBeacon opt-in telemetry (default OFF, zero PII)
 * - DEMO-STD-2026-21 DemoFixtures + WP-CLI command (prod guard, idempotent backup, 4 states, exact reset)
 * - Declarative .tushuo/wpdate.json recipe selectors, .distignore, and <=500L / <=320L file budgets
 *
 * @package WPDate
 */

declare(strict_types=1);

error_reporting( E_ALL );

$php_issues = array();
set_error_handler(
	static function ( int $errno, string $errstr, string $errfile, int $errline ) use ( &$php_issues ): bool {
		$php_issues[] = sprintf( '[%d] %s (%s:%d)', $errno, $errstr, basename( $errfile ), $errline );
		return true;
	}
);

$root     = dirname( __DIR__ );
$tmp_base = sys_get_temp_dir() . '/wpdate-golden-tests-' . getmypid();
$content  = $tmp_base . '/wp-content';
if ( ! is_dir( $content ) ) {
	mkdir( $content, 0777, true );
}

define( 'ABSPATH', $tmp_base . '/' );
define( 'WP_CONTENT_DIR', $content );
define( 'WP_PLUGIN_DIR', dirname( $root ) );
define( 'WPDATE_CLI_TEST', true );
define( 'WENPAI_CORE_UNIT_TEST', true );
define( 'DAY_IN_SECONDS', 86400 );
define( 'HOUR_IN_SECONDS', 3600 );

$wp_version = '6.8';

if ( ! class_exists( 'WP_Error', false ) ) {
	class WP_Error {
		private string $code;
		private string $message;
		private $data;
		public function __construct( $code = '', $message = '', $data = '' ) {
			$this->code    = (string) $code;
			$this->message = (string) $message;
			$this->data    = $data;
		}
		public function get_error_code(): string { return $this->code; }
		public function get_error_message(): string { return $this->message; }
		public function get_error_data() { return $this->data; }
	}
}

if ( ! class_exists( 'WP_CLI', false ) ) {
	class WP_CLI {
		public static array $commands  = array();
		public static array $successes = array();
		public static array $errors    = array();
		public static array $lines     = array();
		public static function add_command( string $name, $callable ): bool {
			self::$commands[ $name ] = $callable;
			return true;
		}
		public static function success( string $msg ): void { self::$successes[] = $msg; }
		public static function error( string $msg ): void { self::$errors[] = $msg; }
		public static function line( string $msg ): void { self::$lines[] = $msg; }
	}
}
define( 'WP_CLI', true );

$GLOBALS['wpdate_gs'] = array(
	'blog_options' => array( 1 => array(), 2 => array() ),
	'site_options' => array(),
	'transients'   => array( 1 => array(), 2 => array() ),
	'filters'      => array(),
	'actions'      => array(),
	'crons'        => array( 1 => array(), 2 => array() ),
	'is_multisite' => false,
	'is_network'   => false,
	'current_blog' => 1,
	'blog_stack'   => array(),
	'env_type'     => 'local',
	'redirect_to'  => '',
	'died_msg'     => '',
	'caps'         => array(
		'manage_options'         => true,
		'manage_network_options' => true,
	),
	'sites'        => array(
		1 => (object) array( 'blog_id' => 1, 'domain' => 'site1.local', 'path' => '/' ),
		2 => (object) array( 'blog_id' => 2, 'domain' => 'site2.local', 'path' => '/' ),
	),
);

function is_wp_error( $thing ): bool { return $thing instanceof WP_Error; }
function wp_get_environment_type(): string { return (string) $GLOBALS['wpdate_gs']['env_type']; }
function is_multisite(): bool { return (bool) $GLOBALS['wpdate_gs']['is_multisite']; }
function is_network_admin(): bool { return (bool) $GLOBALS['wpdate_gs']['is_network']; }
function is_admin(): bool { return true; }
function get_current_blog_id(): int { return (int) $GLOBALS['wpdate_gs']['current_blog']; }
function get_site( $blog_id ) { return $GLOBALS['wpdate_gs']['sites'][ (int) $blog_id ] ?? null; }
function get_sites( $args = array() ): array {
	$ids = array_keys( $GLOBALS['wpdate_gs']['sites'] );
	if ( is_array( $args ) && ( $args['fields'] ?? '' ) === 'ids' ) {
		return $ids;
	}
	return array_values( $GLOBALS['wpdate_gs']['sites'] );
}
function switch_to_blog( $blog_id ): bool {
	$GLOBALS['wpdate_gs']['blog_stack'][] = $GLOBALS['wpdate_gs']['current_blog'];
	$GLOBALS['wpdate_gs']['current_blog'] = (int) $blog_id;
	if ( ! isset( $GLOBALS['wpdate_gs']['blog_options'][ (int) $blog_id ] ) ) {
		$GLOBALS['wpdate_gs']['blog_options'][ (int) $blog_id ] = array();
	}
	return true;
}
function restore_current_blog(): bool {
	$prev = array_pop( $GLOBALS['wpdate_gs']['blog_stack'] );
	if ( null !== $prev ) {
		$GLOBALS['wpdate_gs']['current_blog'] = (int) $prev;
	}
	return true;
}
function get_option( $name, $default = false ) {
	$bid = get_current_blog_id();
	return array_key_exists( $name, $GLOBALS['wpdate_gs']['blog_options'][ $bid ] )
		? $GLOBALS['wpdate_gs']['blog_options'][ $bid ][ $name ]
		: $default;
}
function add_option( $name, $value = '', $deprecated = '', $autoload = 'yes' ): bool {
	unset( $deprecated, $autoload );
	$bid = get_current_blog_id();
	if ( ! array_key_exists( $name, $GLOBALS['wpdate_gs']['blog_options'][ $bid ] ) ) {
		$GLOBALS['wpdate_gs']['blog_options'][ $bid ][ $name ] = $value;
		return true;
	}
	return false;
}
function update_option( $name, $value, $autoload = null ): bool {
	unset( $autoload );
	$bid = get_current_blog_id();
	$old = $GLOBALS['wpdate_gs']['blog_options'][ $bid ][ $name ] ?? null;
	$GLOBALS['wpdate_gs']['blog_options'][ $bid ][ $name ] = $value;
	do_action( 'update_option_' . $name, $old, $value, $name );
	return true;
}
function delete_option( $name ): bool {
	$bid = get_current_blog_id();
	unset( $GLOBALS['wpdate_gs']['blog_options'][ $bid ][ $name ] );
	return true;
}
function delete_blog_option( $blog_id, $name ): bool {
	unset( $GLOBALS['wpdate_gs']['blog_options'][ (int) $blog_id ][ $name ] );
	return true;
}
function get_site_option( $name, $default = false ) {
	return array_key_exists( $name, $GLOBALS['wpdate_gs']['site_options'] )
		? $GLOBALS['wpdate_gs']['site_options'][ $name ]
		: $default;
}
function update_site_option( $name, $value ): bool {
	$GLOBALS['wpdate_gs']['site_options'][ $name ] = $value;
	return true;
}
function delete_site_option( $name ): bool {
	unset( $GLOBALS['wpdate_gs']['site_options'][ $name ] );
	return true;
}
function get_transient( $name ) {
	$bid = get_current_blog_id();
	return $GLOBALS['wpdate_gs']['transients'][ $bid ][ $name ] ?? false;
}
function set_transient( $name, $value, $exp = 0 ): bool {
	unset( $exp );
	$bid = get_current_blog_id();
	$GLOBALS['wpdate_gs']['transients'][ $bid ][ $name ] = $value;
	return true;
}
function delete_transient( $name ): bool {
	$bid = get_current_blog_id();
	unset( $GLOBALS['wpdate_gs']['transients'][ $bid ][ $name ] );
	return true;
}
function get_site_transient( $name ) { return $GLOBALS['wpdate_gs']['site_options'][ '_st_' . $name ] ?? false; }
function set_site_transient( $name, $val, $exp = 0 ): bool { unset( $exp ); $GLOBALS['wpdate_gs']['site_options'][ '_st_' . $name ] = $val; return true; }
function delete_site_transient( $name ): bool { unset( $GLOBALS['wpdate_gs']['site_options'][ '_st_' . $name ] ); return true; }
function current_user_can( $cap ): bool { return ! empty( $GLOBALS['wpdate_gs']['caps'][ (string) $cap ] ); }
function add_filter( $tag, $cb, $prio = 10, $accepted = 1 ): bool {
	$GLOBALS['wpdate_gs']['filters'][ $tag ][ (int) $prio ][] = array( 'cb' => $cb, 'args' => (int) $accepted );
	return true;
}
function apply_filters( $tag, $value, ...$extra ) {
	if ( empty( $GLOBALS['wpdate_gs']['filters'][ $tag ] ) ) {
		return $value;
	}
	ksort( $GLOBALS['wpdate_gs']['filters'][ $tag ] );
	foreach ( $GLOBALS['wpdate_gs']['filters'][ $tag ] as $list ) {
		foreach ( $list as $item ) {
			$all   = array_merge( array( $value ), $extra );
			$slice = array_slice( $all, 0, max( 1, $item['args'] ) );
			$value = call_user_func_array( $item['cb'], $slice );
		}
	}
	return $value;
}
function add_action( $tag, $cb, $prio = 10, $accepted = 1 ): bool { return add_filter( $tag, $cb, $prio, $accepted ); }
function do_action( $tag, ...$args ): void {
	if ( empty( $GLOBALS['wpdate_gs']['filters'][ $tag ] ) ) {
		return;
	}
	ksort( $GLOBALS['wpdate_gs']['filters'][ $tag ] );
	foreach ( $GLOBALS['wpdate_gs']['filters'][ $tag ] as $list ) {
		foreach ( $list as $item ) {
			$slice = array_slice( $args, 0, max( 0, $item['args'] ) );
			call_user_func_array( $item['cb'], $slice );
		}
	}
}
function doing_action( $tag = null ): bool { unset( $tag ); return false; }
function wp_doing_cron(): bool { return false; }
function wp_next_scheduled( $hook ) {
	$bid = get_current_blog_id();
	return $GLOBALS['wpdate_gs']['crons'][ $bid ][ $hook ] ?? false;
}
function wp_schedule_event( $ts, $rec, $hook ): bool {
	unset( $rec );
	$bid = get_current_blog_id();
	$GLOBALS['wpdate_gs']['crons'][ $bid ][ $hook ] = (int) $ts;
	return true;
}
function wp_clear_scheduled_hook( $hook ): int {
	$bid = get_current_blog_id();
	unset( $GLOBALS['wpdate_gs']['crons'][ $bid ][ $hook ] );
	return 1;
}
function register_activation_hook( $file, $cb ): void { unset( $file, $cb ); }
function register_deactivation_hook( $file, $cb ): void { unset( $file ); $GLOBALS['wpdate_gs']['deact_cb'] = $cb; }
function plugin_dir_path( $file ): string { return rtrim( dirname( (string) $file ), '/\\' ) . '/'; }
function plugin_dir_url( $file ): string { unset( $file ); return '/wp-content/plugins/wpdate/'; }
function plugin_basename( $file ): string { return 'wpdate/' . basename( (string) $file ); }
function __( $text, $domain = 'default' ): string { unset( $domain ); return (string) $text; }
function _e( $text, $domain = 'default' ): void { unset( $domain ); echo (string) $text; }
function esc_html( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ): string { return htmlspecialchars( (string) $url, ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $url ): string { return (string) $url; }
function esc_html__( $text, $domain = 'default' ): string { unset( $domain ); return esc_html( $text ); }
function esc_attr__( $text, $domain = 'default' ): string { unset( $domain ); return esc_attr( $text ); }
function esc_html_e( $text, $domain = 'default' ): void { unset( $domain ); echo esc_html( $text ); }
function esc_attr_e( $text, $domain = 'default' ): void { unset( $domain ); echo esc_attr( $text ); }
function wp_kses_post( $html ): string { return (string) $html; }
function sanitize_key( $key ): string { return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $key ) ); }
function sanitize_text_field( $str ): string { return trim( strip_tags( (string) $str ) ); }
function sanitize_html_class( $cls, $fallback = '' ): string {
	$clean = (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $cls );
	return '' !== $clean ? $clean : (string) $fallback;
}
function absint( $val ): int { return abs( (int) $val ); }
function wp_parse_args( $args, $defaults = array() ): array { return is_array( $args ) ? array_merge( $defaults, $args ) : $defaults; }
function disabled( $disabled, $current = true, $display = true ): string {
	$res = ( (bool) $disabled === (bool) $current ) ? ' disabled="disabled"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function wp_nonce_field( $action = -1, $name = '_wpnonce', $referer = true, $display = true ): string {
	unset( $referer );
	$out = '<input type="hidden" name="' . esc_attr( $name ) . '" value="' . esc_attr( wp_create_nonce( $action ) ) . '" />';
	if ( $display ) { echo $out; }
	return $out;
}
function wp_unslash( $val ) { return $val; }
function wp_json_encode( $data, $opts = 0 ) { return json_encode( $data, $opts | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ); }
function wp_parse_url( $url, $component = -1 ) { return parse_url( (string) $url, $component ); }
function admin_url( $path = '' ): string { return '/wp-admin/' . ltrim( (string) $path, '/' ); }
function network_admin_url( $path = '' ): string { return '/wp-admin/network/' . ltrim( (string) $path, '/' ); }
function home_url( $path = '' ): string { return '/site-root/' . ltrim( (string) $path, '/' ); }
function rest_url( $path = '' ): string { return '/wp-json/' . ltrim( (string) $path, '/' ); }
function wp_salt( $scheme = 'auth' ): string { return 'wpdate-unit-salt-' . $scheme; }
function get_bloginfo( $show = '' ): string { return 'version' === $show ? '6.8' : '文派演示站'; }
function get_locale(): string { return 'zh_CN'; }
function add_query_arg( $args, $url = '' ): string {
	$sep = false === strpos( (string) $url, '?' ) ? '?' : '&';
	return (string) $url . $sep . http_build_query( (array) $args );
}
function wp_create_nonce( $action = -1 ): string { return 'nonce-' . (string) $action; }
function check_admin_referer( $action = -1, $query_arg = '_wpnonce' ): bool {
	$given = $_POST[ $query_arg ] ?? '';
	if ( $given !== 'nonce-' . (string) $action ) {
		throw new RuntimeException( 'Invalid nonce' );
	}
	return true;
}
function settings_fields( $group ): void { echo '<input type="hidden" name="option_page" value="' . esc_attr( $group ) . '" />'; }
function checked( $checked, $current = true, $display = true ): string {
	$res = ( (bool) $checked === (bool) $current ) ? ' checked="checked"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function selected( $selected, $current = true, $display = true ): string {
	$res = ( (string) $selected === (string) $current ) ? ' selected="selected"' : '';
	if ( $display ) { echo $res; }
	return $res;
}
function date_i18n( $format, $ts = false ): string { return gmdate( (string) $format, false === $ts ? time() : (int) $ts ); }
function number_format_i18n( $num, $dec = 0 ): string { return number_format( (float) $num, (int) $dec ); }
function add_menu_page( $pt, $mt, $cap, $slug ): string { unset( $pt, $mt, $cap ); $GLOBALS['wpdate_gs']['menus'][ $slug ] = true; return 'toplevel_page_' . $slug; }
function add_submenu_page( $parent, $pt, $mt, $cap, $slug ): string { unset( $pt, $mt, $cap ); $GLOBALS['wpdate_gs']['menus'][ $slug ] = $parent; return $parent . '_page_' . $slug; }
function add_options_page( $pt, $mt, $cap, $slug ): string { return add_submenu_page( 'options-general.php', $pt, $mt, $cap, $slug ); }
function wp_safe_redirect( $loc ): bool { $GLOBALS['wpdate_gs']['redirect_to'] = (string) $loc; return true; }
function wp_die( $msg = '' ): void { $GLOBALS['wpdate_gs']['died_msg'] = (string) $msg; }
function register_block_type( $name, $args = array() ): bool { unset( $name, $args ); return true; }

require_once $root . '/wpdate.php';
do_action( 'plugins_loaded' );

$passed = 0;
$failed = 0;
$assert = static function ( bool $cond, string $label ) use ( &$passed, &$failed ): void {
	if ( $cond ) {
		++$passed;
	} else {
		++$failed;
		fwrite( STDERR, "FAIL: {$label}\n" );
	}
};

// 1. SuiteRegistrar M2 + UsageBeacon default OFF & zero-PII verification.
$beacon = \WenPai\PluginCore\Ecosystem\SuiteRegistrar::beacon( 'wpdate' );
$assert( null !== $beacon, 'SuiteRegistrar registered UsageBeacon for wpdate' );
$assert( false === WPDate_Telemetry::is_opted_in(), 'telemetry_opt_in defaults strictly to false' );
$assert( false === $beacon->is_opted_in() && false === $beacon->can_send(), 'UsageBeacon cannot send when opt-in is default false' );
$assert( false === wp_next_scheduled( WPDate_Telemetry::CRON_HOOK ), 'No telemetry cron scheduled while opted out' );
$assert( isset( WP_CLI::$commands['wpdate demo'] ), 'WP-CLI command wp wpdate demo is registered' );

$diag = apply_filters( 'wenpai_site_diagnostics', array() );
$assert(
	isset( $diag['wpdate']['multisite'] ) && 'M2' === ( $diag['wpdate']['multisite']['profile'] ?? '' ) && 'site_only' === ( $diag['wpdate']['multisite']['mode'] ?? '' ),
	'SuiteRegistrar exposes multisite_profile=M2 and mode=site_only in wenpai_site_diagnostics'
);

$payload      = $beacon->build_payload();
$payload_json = (string) wp_json_encode( $payload );
$assert(
	false === strpos( $payload_json, 'site-root' )
		&& 'wpdate' === ( $payload['extra']['plugin_slug'] ?? '' )
		&& is_array( $payload['extra']['enabled_features'] ?? null ),
	'UsageBeacon payload contains zero raw site URL/PII and includes enabled_features'
);

// Opt-in via POST handler requires manage_options & valid nonce.
$GLOBALS['wpdate_gs']['caps']['manage_options'] = false;
WPDate_Telemetry::handle_post_save();
$assert( '' !== $GLOBALS['wpdate_gs']['died_msg'] && false === WPDate_Telemetry::is_opted_in(), 'Telemetry POST handler blocks non-admin users' );
$GLOBALS['wpdate_gs']['caps']['manage_options'] = true;
$_POST['_wpnonce']                              = 'nonce-' . WPDate_Telemetry::NONCE_ACTION;
$_POST[ WPDate_Telemetry::OPT_IN_OPTION ]       = '1';
WPDate_Telemetry::handle_post_save();
$assert( true === WPDate_Telemetry::is_opted_in() && false !== wp_next_scheduled( WPDate_Telemetry::CRON_HOOK ), 'Telemetry opt-in enables flag and schedules weekly cron' );
WPDate_Telemetry::set_opt_in( false );
$assert( false === WPDate_Telemetry::is_opted_in() && false === wp_next_scheduled( WPDate_Telemetry::CRON_HOOK ), 'Disabling telemetry unschedules weekly cron' );

// 2. Multisite M2 site isolation, hide-subsite-menu, scope banner, and wp_delete_site cleanup.
$GLOBALS['wpdate_gs']['is_multisite'] = true;
WPDate_Multisite_Store::reset_for_tests();
WPDate_Multisite_Store::register_cleanup_hook();

WPDate_Multisite_Store::save_site_values( array( 'wpdate_region_mode' => 'cn_statutory', 'wplc_display_format' => '%date% [主站]' ) );
switch_to_blog( 2 );
WPDate_Multisite_Store::save_site_values( array( 'wpdate_region_mode' => 'lunar_only', 'wplc_display_format' => '%date% [子站]' ) );
$blog2_cache = WPDate_Multisite_Store::scoped_cache_dir();
if ( ! is_dir( $blog2_cache ) ) {
	mkdir( $blog2_cache, 0777, true );
}
file_put_contents( $blog2_cache . 'probe.json', '{}' );
$assert( 'lunar_only' === WPDate_Multisite_Store::get_option( 'wpdate_region_mode' ), 'Blog 2 reads isolated lunar_only region mode' );
restore_current_blog();
$assert( 'cn_statutory' === WPDate_Multisite_Store::get_option( 'wpdate_region_mode' ), 'Blog 1 retains cn_statutory region mode without cross-site bleed' );

$store = WPDate_Multisite_Store::store();
$store->set_subsite_menu_hidden( true );
$GLOBALS['wpdate_gs']['caps']['manage_network_options'] = false;
$assert( true === WPDate_Multisite_Store::should_hide_subsite_menu(), 'Subsite menu hidden for non-super-admin when network hide flag is set' );
$GLOBALS['wpdate_gs']['caps']['manage_network_options'] = true;
$store->set_subsite_menu_hidden( false );

ob_start();
WPDate_Multisite_Store::render_scope_banner();
$banner_html = (string) ob_get_clean();
$assert(
	false !== strpos( $banner_html, 'data-wenpai-ms-scope="site"' )
		&& false !== strpos( $banner_html, '文派多站点' )
		&& false === strpos( $banner_html, '文派' . '站群' ),
	'Multisite M2 scope banner uses 文派多站点 terminology and data-wenpai-ms-scope="site"'
);

do_action( 'wp_delete_site', (object) array( 'blog_id' => 2 ) );
switch_to_blog( 2 );
$blog2_after = get_option( WPDate_Multisite_Store::STORE_OPTION, null );
$blog2_fmt   = get_option( 'wplc_display_format', null );
restore_current_blog();
$assert( null === $blog2_after && null === $blog2_fmt && ! is_dir( $blog2_cache ), 'wp_delete_site purges deleted subsite options and scoped cache directory' );

// 3. DemoFixtures + WP-CLI: production guard, idempotent backup, 4 states, exact reset.
$GLOBALS['wpdate_gs']['is_multisite'] = false;
$GLOBALS['wpdate_gs']['blog_options'] = array( 1 => array(), 2 => array() );
update_option( 'wplc_display_format', '%date% [原始配置]' );

$GLOBALS['wpdate_gs']['env_type'] = 'production';
$blocked = WPDate_Demo_Fixtures::seed( 'demo', false );
$assert( is_wp_error( $blocked ) && 'wpdate_demo_prod_blocked' === $blocked->get_error_code(), 'DemoFixtures refuses production environment without --allow-prod' );
$allowed_prod = WPDate_Demo_Fixtures::seed( 'demo', true );
$assert( is_array( $allowed_prod ) && true === $allowed_prod['active'], 'DemoFixtures allows production when allow_prod=true' );
WPDate_Demo_Fixtures::reset( true );
$GLOBALS['wpdate_gs']['env_type'] = 'local';
$assert( '%date% [原始配置]' === get_option( 'wplc_display_format' ), 'Reset restores exact pre-demo option value' );

$cli = new WPDate_Demo_CLI();
foreach ( array( 'empty', 'demo', 'error', 'multisite' ) as $st ) {
	$cli->seed( array(), array( 'state' => $st ) );
	$cur = WPDate_Demo_Fixtures::status();
	$assert( true === $cur['active'] && $st === $cur['state'] && true === $cur['has_backup'], "WP-CLI demo seed applies state={$st} with idempotent backup" );
}
$assert( null === WPDate_Demo_Fixtures::active_notice(), 'Multisite state clears error notice' );
WPDate_Demo_Fixtures::seed( 'error' );
$err_notice = WPDate_Demo_Fixtures::active_notice();
$assert( is_array( $err_notice ) && false !== strpos( $err_notice['text'], '演示故障态' ), 'Error demo state exposes controlled offline fallback notice' );

$cli->reset( array(), array() );
$after_reset = WPDate_Demo_Fixtures::status();
$residual    = array_filter(
	array_keys( $GLOBALS['wpdate_gs']['blog_options'][1] ),
	static function ( string $k ): bool { return 0 === strpos( $k, '_wpdate_demo_' ); }
);
$assert(
	false === $after_reset['active']
		&& '%date% [原始配置]' === get_option( 'wplc_display_format' )
		&& null === get_option( 'wpdate_custom_overrides', null )
		&& empty( $residual ),
	'DemoFixtures::reset restores exact prior state, deletes newly added keys, and leaves zero _wpdate_demo_* keys'
);

// 4. Declarative .tushuo/wpdate.json selectors against rendered views + budgets + .distignore.
$recipe_raw = (string) file_get_contents( $root . '/.tushuo/wpdate.json' );
$recipe     = json_decode( $recipe_raw, true );
$assert(
	is_array( $recipe )
		&& 'tutorial' === ( $recipe['preset'] ?? '' )
		&& 'options-general.php?page=wpdate' === ( $recipe['wpAdminPath'] ?? '' )
		&& 4 === count( $recipe['shots'] ?? array() ),
	'.tushuo/wpdate.json parses cleanly with portable wpAdminPath, tutorial preset, and 4 shots'
);

WPDate_Demo_Fixtures::seed( 'demo' );
$admin = WPDate_Lunar_Calendar::get_instance()->get_admin();

$rendered_tabs = array();
foreach ( array( 'overview', 'display', 'gateway', 'help' ) as $tab ) {
	$_GET['tab'] = $tab;
	ob_start();
	$admin->render_page();
	$rendered_tabs[ $tab ] = (string) ob_get_clean();
}
WPDate_Demo_Fixtures::reset();

$assert(
	false !== strpos( $rendered_tabs['overview'], 'id="wpdate-overview-stats"' )
		&& false !== strpos( $rendered_tabs['overview'], 'id="wpdate-overview-preview"' )
		&& false !== strpos( $rendered_tabs['overview'], 'id="wpdate-overview-features"' ),
	'Overview view contains all .tushuo overview shot selectors'
);
$assert(
	false !== strpos( $rendered_tabs['display'], 'id="wpdate-enable-lunar-t"' )
		&& false !== strpos( $rendered_tabs['display'], 'id="wpdate-display-format"' )
		&& false !== strpos( $rendered_tabs['display'], 'id="lunar_date_preview"' )
		&& false !== strpos( $rendered_tabs['display'], 'id="wpdate-script-variant"' ),
	'Display view contains all .tushuo display-and-lunar shot selectors'
);
$assert(
	false !== strpos( $rendered_tabs['gateway'], 'id="wpdate-region-mode"' )
		&& false !== strpos( $rendered_tabs['gateway'], 'id="wpdate-gateway-mode"' )
		&& false !== strpos( $rendered_tabs['gateway'], 'id="wpdate-custom-overrides"' )
		&& false !== strpos( $rendered_tabs['gateway'], 'id="wpdate-manual-sync-btn"' ),
	'Gateway view contains all .tushuo holidays-and-gateway shot selectors'
);
$assert(
	false !== strpos( $rendered_tabs['help'], 'data-wenpai-telemetry-card="1"' )
		&& false !== strpos( $rendered_tabs['help'], 'wpcy.com/document' ),
	'Help view contains D-54 telemetry opt-in card and canonical wpcy.com/document footer link'
);

// White-label hides telemetry card cleanly.
add_filter(
	'wenpai_plugin_display',
	static function ( $d, $slug = '' ) {
		if ( 'wpdate' === $slug && is_array( $d ) ) {
			$d['whitelabel'] = true;
			$d['hide_links'] = true;
		}
		return $d;
	},
	50,
	2
);
$_GET['tab'] = 'help';
ob_start();
$admin->render_page();
$wl_help_html = (string) ob_get_clean();
$assert( false === strpos( $wl_help_html, 'data-wenpai-telemetry-card="1"' ), 'White-label mode suppresses D-54 telemetry card completely' );

$distignore = (string) file_get_contents( $root . '/.distignore' );
$assert( false !== strpos( $distignore, '.tushuo' ), '.distignore excludes .tushuo directory' );

// Verify uninstall.php cleans new options & telemetry cron across single-site and multisite.
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	define( 'WP_UNINSTALL_PLUGIN', true );
}
$GLOBALS['wpdate_gs']['is_multisite'] = true;
update_option( 'wpdate_ms_store', array( 'a' => 1 ) );
update_option( 'wpdate_telemetry_opt_in', 1 );
update_option( '_wpdate_demo_backup', array( 'b' => 1 ) );
update_site_option( 'wenpai_core_hide_subsite_menu_wpdate', true );
wp_schedule_event( time() + 60, 'weekly', 'wenpai_core_usage_beacon_wpdate' );
require $root . '/uninstall.php';
$assert(
	null === get_option( 'wpdate_ms_store', null )
		&& null === get_option( 'wpdate_telemetry_opt_in', null )
		&& null === get_option( '_wpdate_demo_backup', null )
		&& null === get_site_option( 'wenpai_core_hide_subsite_menu_wpdate', null )
		&& false === wp_next_scheduled( 'wenpai_core_usage_beacon_wpdate' ),
	'uninstall.php removes M2 store, telemetry opt-in, demo options, network hide-menu option, and telemetry cron'
);

// File line budgets & zero PHP warnings/notices.
$over_500 = array();
$it       = new RecursiveIteratorIterator( new RecursiveDirectoryIterator( $root . '/includes' ) );
foreach ( $it as $f ) {
	if ( $f->isFile() && 'php' === $f->getExtension() ) {
		$lc = count( file( $f->getPathname() ) );
		if ( $lc > 500 ) {
			$over_500[] = $f->getFilename() . ':' . $lc;
		}
	}
}
$assert( empty( $over_500 ) && count( file( $root . '/wpdate.php' ) ) <= 500, 'All WPDate business PHP files are <= 500 lines' );
$assert(
	count( file( $root . '/includes/demo/class-wpdate-demo-catalog.php' ) ) <= 320
		&& count( file( $root . '/includes/demo/class-wpdate-demo-fixtures.php' ) ) <= 320
		&& count( file( $root . '/includes/demo/class-wpdate-demo-cli.php' ) ) <= 320,
	'All WPDate Demo module files are <= 320 lines'
);
$assert( empty( $php_issues ), 'Zero PHP warnings/notices during WPDate Golden Template unit tests: ' . implode( '; ', $php_issues ) );

echo "WPDate Golden Template v0.16.2 unit tests: {$passed} passed, {$failed} failed.\n";
exit( $failed > 0 ? 1 : 0 );
