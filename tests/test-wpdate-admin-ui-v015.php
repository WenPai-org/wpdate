<?php
/**
 * WPDate wenpai-admin-ui v0.15.0 Admin & Ecosystem Offline Unit Test Suite.
 *
 * Usage: php tests/test-wpdate-admin-ui-v015.php
 *
 * @package WPDate
 */

declare(strict_types=1);

define( 'WPDATE_CLI_TEST', true );
define( 'ABSPATH', dirname( __DIR__ ) . '/' );

$GLOBALS['_wpdate_test_options']        = array();
$GLOBALS['_wpdate_test_transients']     = array();
$GLOBALS['_wpdate_test_filters']        = array();
$GLOBALS['_wpdate_test_registered_opt'] = array();
$GLOBALS['_wpdate_test_menus']          = array();
$GLOBALS['_wpdate_test_submenus']       = array();
$GLOBALS['_wpdate_test_redirects']      = array();
$GLOBALS['_wpdate_test_styles']         = array();
$GLOBALS['_wpdate_test_scripts']        = array();
$GLOBALS['_wpdate_test_inline_styles']  = array();
$GLOBALS['_wpdate_test_localized']      = array();
$GLOBALS['_wpdate_test_json_response']  = null;
$GLOBALS['_wpdate_test_can_manage']     = true;
$GLOBALS['_wpdate_test_is_network']     = false;
$GLOBALS['_parent_pages']               = array();

function __( string $text, string $domain = 'default' ): string { unset( $domain ); return $text; }
function _e( string $text, string $domain = 'default' ): void { echo __( $text, $domain ); }
function esc_html__( string $text, string $domain = 'default' ): string { return esc_html( __( $text, $domain ) ); }
function esc_html_e( string $text, string $domain = 'default' ): void { echo esc_html__( $text, $domain ); }
function esc_attr__( string $text, string $domain = 'default' ): string { return esc_attr( __( $text, $domain ) ); }
function esc_attr_e( string $text, string $domain = 'default' ): void { echo esc_attr__( $text, $domain ); }
function esc_html( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_attr( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_textarea( $text ): string { return htmlspecialchars( (string) $text, ENT_QUOTES, 'UTF-8' ); }
function esc_url( $url ): string { return htmlspecialchars( trim( (string) $url ), ENT_QUOTES, 'UTF-8' ); }
function esc_url_raw( $url ): string { return trim( (string) $url ); }
function wp_unslash( $v ) { return is_array( $v ) ? array_map( 'wp_unslash', $v ) : stripslashes( (string) $v ); }
function sanitize_key( $k ): string { return (string) preg_replace( '/[^a-z0-9_\-]/', '', strtolower( (string) $k ) ); }
function sanitize_html_class( $c, string $fallback = '' ): string {
    $s = (string) preg_replace( '/[^A-Za-z0-9_-]/', '', (string) $c );
    return '' !== $s ? $s : $fallback;
}
function sanitize_text_field( $s ): string { return trim( strip_tags( (string) $s ) ); }
function wp_strip_all_tags( $s ): string { return trim( strip_tags( (string) $s ) ); }
function wp_parse_args( $a, array $d = array() ): array { return is_array( $a ) ? array_merge( $d, $a ) : $d; }
function wp_parse_url( string $url, int $component = -1 ) { return parse_url( $url, $component ); }
function checked( $c, $cur = true, bool $echo = true ): string {
    $r = ( (bool) $c === (bool) $cur ) ? ' checked="checked"' : '';
    if ( $echo ) { echo $r; }
    return $r;
}
function selected( $s, $cur = true, bool $echo = true ): string {
    $r = ( (string) $s === (string) $cur ) ? ' selected="selected"' : '';
    if ( $echo ) { echo $r; }
    return $r;
}
function disabled( $d, $cur = true, bool $echo = true ): string {
    $r = ( (bool) $d === (bool) $cur ) ? ' disabled="disabled"' : '';
    if ( $echo ) { echo $r; }
    return $r;
}
function get_option( string $k, $def = false ) { return array_key_exists( $k, $GLOBALS['_wpdate_test_options'] ) ? $GLOBALS['_wpdate_test_options'][ $k ] : $def; }
function add_option( string $k, $v ): bool { if ( ! array_key_exists( $k, $GLOBALS['_wpdate_test_options'] ) ) { $GLOBALS['_wpdate_test_options'][ $k ] = $v; } return true; }
function update_option( string $k, $v, $autoload = null ): bool { unset( $autoload ); $GLOBALS['_wpdate_test_options'][ $k ] = $v; return true; }
function delete_option( string $k ): bool { unset( $GLOBALS['_wpdate_test_options'][ $k ] ); return true; }
function get_transient( string $k ) { return array_key_exists( $k, $GLOBALS['_wpdate_test_transients'] ) ? $GLOBALS['_wpdate_test_transients'][ $k ] : false; }
function set_transient( string $k, $v, int $exp = 0 ): bool { unset( $exp ); $GLOBALS['_wpdate_test_transients'][ $k ] = $v; return true; }
function delete_transient( string $k ): bool { unset( $GLOBALS['_wpdate_test_transients'][ $k ] ); return true; }
function add_filter( string $tag, $cb, int $prio = 10, int $args = 1 ): bool {
    $GLOBALS['_wpdate_test_filters'][ $tag ][ $prio ][] = array( 'cb' => $cb, 'args' => $args );
    return true;
}
function has_filter( string $tag, $cb = false ) {
    if ( empty( $GLOBALS['_wpdate_test_filters'][ $tag ] ) ) { return false; }
    if ( false === $cb ) { return true; }
    foreach ( $GLOBALS['_wpdate_test_filters'][ $tag ] as $prio => $list ) {
        foreach ( $list as $item ) {
            if ( $item['cb'] === $cb ) { return (int) $prio; }
        }
    }
    return false;
}
function remove_all_filters( string $tag ): void { unset( $GLOBALS['_wpdate_test_filters'][ $tag ] ); }
function apply_filters( string $tag, $value, ...$extra ) {
    if ( empty( $GLOBALS['_wpdate_test_filters'][ $tag ] ) ) { return $value; }
    ksort( $GLOBALS['_wpdate_test_filters'][ $tag ] );
    $all = array_merge( array( $value ), $extra );
    foreach ( $GLOBALS['_wpdate_test_filters'][ $tag ] as $list ) {
        foreach ( $list as $item ) {
            $all[0] = $value;
            $value  = call_user_func_array( $item['cb'], array_slice( $all, 0, max( 1, (int) $item['args'] ) ) );
        }
    }
    return $value;
}
function add_action( string $tag, $cb, int $prio = 10, int $args = 1 ): bool { return add_filter( $tag, $cb, $prio, $args ); }
function plugin_dir_path( string $f ): string { return rtrim( dirname( $f ), '/\\' ) . '/'; }
function plugin_dir_url( string $f ): string { unset( $f ); return 'https://wp.test/wp-content/plugins/wpdate/'; }
function plugin_basename( string $f ): string { return 'wpdate/' . basename( $f ); }
function plugins_url( string $p = '', string $pl = '' ): string { unset( $pl ); return 'https://wp.test/wp-content/plugins/wpdate/' . ltrim( $p, '/' ); }
function admin_url( string $p = '' ): string { return 'https://wp.test/wp-admin/' . ltrim( $p, '/' ); }
function home_url( string $p = '' ): string { return 'https://wp.test/' . ltrim( $p, '/' ); }
function rest_url( string $p = '' ): string { return 'https://wp.test/wp-json/' . ltrim( $p, '/' ); }
function add_query_arg( $args, string $url = '' ): string {
    if ( ! is_array( $args ) || array() === $args ) { return $url; }
    $parts    = explode( '#', $url, 2 );
    $base     = $parts[0];
    $frag     = isset( $parts[1] ) ? '#' . $parts[1] : '';
    $existing = array();
    $qpos     = strpos( $base, '?' );
    if ( false !== $qpos ) {
        parse_str( substr( $base, $qpos + 1 ), $existing );
        $base = substr( $base, 0, $qpos );
    }
    foreach ( $args as $k => $v ) {
        if ( null === $v || false === $v ) { unset( $existing[ $k ] ); } else { $existing[ $k ] = $v; }
    }
    $qs = http_build_query( $existing );
    return ( '' !== $qs ? $base . '?' . $qs : $base ) . $frag;
}
function current_user_can( string $cap ): bool { unset( $cap ); return (bool) $GLOBALS['_wpdate_test_can_manage']; }
function is_network_admin(): bool { return (bool) $GLOBALS['_wpdate_test_is_network']; }
function is_multisite(): bool { return false; }
function get_bloginfo( string $show = '' ): string { return 'version' === $show ? '6.8.1' : 'WPDate Test Site'; }
function date_i18n( string $fmt, ?int $ts = null ): string {
    $tz = new DateTimeZone( 'Asia/Shanghai' );
    $dt = null !== $ts ? ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( $tz ) : new DateTimeImmutable( 'now', $tz );
    return $dt->format( '' !== $fmt ? $fmt : 'Y-m-d' );
}
function wp_create_nonce( string $a = '' ): string { return 'nonce_' . $a; }
function wp_nonce_field( string $a = '', string $n = '_wpnonce', bool $ref = true, bool $echo = true ): string {
    $out = '<input type="hidden" name="' . esc_attr( $n ) . '" value="' . esc_attr( wp_create_nonce( $a ) ) . '" />';
    if ( $ref ) { $out .= '<input type="hidden" name="_wp_http_referer" value="/wp-admin/options-general.php?page=wpdate" />'; }
    if ( $echo ) { echo $out; }
    return $out;
}
function settings_fields( string $grp ): void {
    echo '<input type="hidden" name="option_page" value="' . esc_attr( $grp ) . '" /><input type="hidden" name="action" value="update" />';
    wp_nonce_field( $grp . '-options' );
}
function register_setting( string $grp, string $name, array $args = array() ): void { $GLOBALS['_wpdate_test_registered_opt'][ $grp ][ $name ] = $args; }
function add_options_page( string $pt, string $mt, string $cap, string $slug, $cb = '' ): string {
    $hook = 'settings_page_' . $slug;
    $GLOBALS['_parent_pages'][ $slug ]      = 'options-general.php';
    $GLOBALS['_wpdate_test_menus'][ $slug ] = array( 'parent' => 'options-general.php', 'page_title' => $pt, 'menu_title' => $mt, 'capability' => $cap, 'hook' => $hook, 'callback' => $cb );
    return $hook;
}
function add_submenu_page( string $parent, string $pt, string $mt, string $cap, string $slug, $cb = '' ): string {
    $hook = $parent . '_page_' . $slug;
    $GLOBALS['_parent_pages'][ $slug ]         = $parent;
    $GLOBALS['_wpdate_test_submenus'][ $slug ] = array( 'parent' => $parent, 'page_title' => $pt, 'menu_title' => $mt, 'capability' => $cap, 'hook' => $hook, 'callback' => $cb );
    return $hook;
}
function wp_safe_redirect( string $loc, int $status = 302 ): bool { $GLOBALS['_wpdate_test_redirects'][] = array( 'location' => $loc, 'status' => $status ); return true; }
function wp_register_style( string $h, $src, array $deps = array(), $ver = false ): bool {
    $GLOBALS['_wpdate_test_styles'][ $h ] = array( 'src' => $src, 'deps' => $deps, 'ver' => $ver, 'enqueued' => false );
    return true;
}
function wp_enqueue_style( string $h, string $src = '', array $deps = array(), $ver = false ): void {
    if ( ! isset( $GLOBALS['_wpdate_test_styles'][ $h ] ) ) { wp_register_style( $h, $src, $deps, $ver ); }
    $GLOBALS['_wpdate_test_styles'][ $h ]['enqueued'] = true;
}
function wp_add_inline_style( string $h, string $data ): bool { $GLOBALS['_wpdate_test_inline_styles'][ $h ][] = $data; return true; }
function wp_register_script( string $h, $src, array $deps = array(), $ver = false, $foot = false ): bool {
    $GLOBALS['_wpdate_test_scripts'][ $h ] = array( 'src' => $src, 'deps' => $deps, 'ver' => $ver, 'in_footer' => $foot, 'enqueued' => false );
    return true;
}
function wp_enqueue_script( string $h, string $src = '', array $deps = array(), $ver = false, $foot = false ): void {
    if ( ! isset( $GLOBALS['_wpdate_test_scripts'][ $h ] ) ) { wp_register_script( $h, $src, $deps, $ver, $foot ); }
    $GLOBALS['_wpdate_test_scripts'][ $h ]['enqueued'] = true;
}
function wp_localize_script( string $h, string $obj, array $l10n ): bool { $GLOBALS['_wpdate_test_localized'][ $h ][ $obj ] = $l10n; return true; }
function check_ajax_referer( string $a, string $q = 'nonce' ): bool { return wp_create_nonce( $a ) === ( $_REQUEST[ $q ] ?? $_POST[ $q ] ?? '' ); }
function wp_send_json_success( $d = null, ?int $code = null ): void { $GLOBALS['_wpdate_test_json_response'] = array( 'success' => true, 'data' => $d, 'status' => $code ?? 200 ); }
function wp_send_json_error( $d = null, ?int $code = null ): void { $GLOBALS['_wpdate_test_json_response'] = array( 'success' => false, 'data' => $d, 'status' => $code ?? 400 ); }
function wp_kses_allowed_html( string $ctx = 'post' ): array {
    unset( $ctx );
    $attrs = array_fill_keys( array( 'class', 'id', 'role', 'hidden', 'title', 'href', 'target', 'rel', 'scope', 'open', 'aria-label', 'aria-labelledby', 'aria-describedby', 'aria-hidden', 'aria-live', 'aria-current', 'aria-expanded', 'aria-controls', 'data-*' ), true );
    $out   = array();
    foreach ( array( 'a', 'b', 'strong', 'em', 'i', 'span', 'div', 'p', 'ul', 'ol', 'li', 'dl', 'dt', 'dd', 'table', 'thead', 'tbody', 'tr', 'th', 'td', 'caption', 'code', 'pre', 'small', 'details', 'summary', 'section', 'article', 'nav', 'h1', 'h2', 'h3', 'h4', 'h5', 'h6' ) as $t ) {
        $out[ $t ] = $attrs;
    }
    return $out;
}
function wp_kses( string $html, array $allowed ): string {
    unset( $allowed );
    return (string) preg_replace( '#<script\b[^>]*>.*?</script>#is', '', $html );
}

require_once dirname( __DIR__ ) . '/wpdate.php';
wenpai_admin_ui_boot();
wenpai_admin_ui_complete();

$assertions = 0;
$failures   = 0;

function assert_eq( $expected, $actual, string $label ): void {
    global $assertions, $failures;
    $assertions++;
    if ( $expected !== $actual ) {
        $failures++;
        fwrite( STDERR, sprintf( "[FAIL] %s\n  expected: %s\n  actual:   %s\n", $label, json_encode( $expected, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ), json_encode( $actual, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES ) ) );
    }
}
function assert_true( bool $cond, string $label ): void { assert_eq( true, $cond, $label ); }
function assert_contains( string $needle, string $haystack, string $label ): void { assert_true( false !== strpos( $haystack, $needle ), $label . " (missing: {$needle})" ); }
function assert_not_contains( string $needle, string $haystack, string $label ): void { assert_true( false === strpos( $haystack, $needle ), $label . " (unexpected: {$needle})" ); }

echo "=== WPDate wenpai-admin-ui v0.15.0 & Ecosystem Contract Test Suite ===\n";

// 1. Kit Boot, Plugin Header & Settings Registration.
$kit_info = wenpai_admin_ui_info();
assert_true( $kit_info['booted'], 'wenpai-admin-ui booted cleanly' );
assert_true( version_compare( (string) $kit_info['version'], '0.15.0', '>=' ), 'Vendored wenpai-admin-ui version is >= 0.15.0' );

$plugin_src = (string) file_get_contents( dirname( __DIR__ ) . '/wpdate.php' );
assert_true( 1 === preg_match( '/^\s*\*\s*Plugin Name:\s*文派日历\s*$/m', $plugin_src ), 'Header sets pure-Chinese Plugin Name: 文派日历 (D-56)' );
assert_true( 1 === preg_match( '/^\s*\*\s*Description:\s*文派日历（WPDate）：/m', $plugin_src ), 'Header Description starts with 文派日历（WPDate）： (D-56)' );
assert_true( 1 === preg_match( '/^\s*\*\s*Version:\s*2\.1\.1\s*$/m', $plugin_src ), 'Header sets Version: 2.1.1' );
assert_true( 1 === preg_match( '/^\s*\*\s*Requires at least:\s*6\.2\s*$/m', $plugin_src ), 'Header keeps Requires at least: 6.2' );
assert_true( 1 === preg_match( '/^\s*\*\s*Requires PHP:\s*7\.4\s*$/m', $plugin_src ), 'Header keeps Requires PHP: 7.4' );
assert_true( 1 === preg_match( '/^\s*\*\s*Author:\s*文派开源\s*$/m', $plugin_src ), 'Header sets Author: 文派开源' );
assert_true( 1 === preg_match( '/^\s*\*\s*Update URI:\s*https:\/\/updates\.wenpai\.net\s*$/m', $plugin_src ), 'Header keeps Update URI' );
assert_true( 1 === preg_match( '/^\s*\*\s*Text Domain:\s*wpdate-calendar\s*$/m', $plugin_src ), 'Header keeps Text Domain: wpdate-calendar' );
assert_true( 1 === preg_match( '/^\s*\*\s*Domain Path:\s*\/languages\s*$/m', $plugin_src ), 'Header keeps Domain Path: /languages' );
assert_eq( '2.1.1', WPDATE_VERSION, 'WPDATE_VERSION matches 2.1.1' );
assert_eq( '2.1.1', WPLC_VERSION, 'WPLC_VERSION matches 2.1.1' );
assert_true( version_compare( WPDATE_VERSION, '2.1.0', '>' ), 'WPDATE_VERSION is strictly greater than live 2.1.0' );

$readme_src = (string) file_get_contents( dirname( __DIR__ ) . '/readme.txt' );
assert_true( 1 === preg_match( '/^Stable tag:\s*2\.1\.1\s*$/m', $readme_src ), 'readme.txt Stable tag matches 2.1.1' );
assert_true( 1 === preg_match( '/^=\s*2\.1\.1\s*=\s*$/m', $readme_src ), 'readme.txt includes 2.1.1 changelog section' );

$pot_path = dirname( __DIR__ ) . '/languages/wpdate-calendar.pot';
assert_true( is_file( $pot_path ) && filesize( $pot_path ) > 1024, 'languages/wpdate-calendar.pot exists and is non-empty' );
$pot_src = is_file( $pot_path ) ? (string) file_get_contents( $pot_path ) : '';
assert_contains( 'Project-Id-Version: 文派日历 2.1.1', $pot_src, 'wpdate-calendar.pot Project-Id-Version matches 文派日历 2.1.1' );
assert_contains( 'X-Domain: wpdate-calendar', $pot_src, 'wpdate-calendar.pot sets X-Domain: wpdate-calendar' );
assert_not_contains( 'gapp-', $pot_src, 'wpdate-calendar.pot does not leak worktree slug' );
$pot_msgid_matches = array();
preg_match_all( '/^msgid\s+"(.+)"\s*$/m', $pot_src, $pot_msgid_matches );
assert_true( count( array_unique( $pot_msgid_matches[1] ?? array() ) ) >= 150, 'wpdate-calendar.pot covers >= 150 unique non-empty msgid entries' );

$admin = WPDate_Lunar_Calendar::get_instance()->get_admin();
$admin->register_settings();

foreach ( array( 'wplc_enable_lunar', 'wpdate_enable_relative_time', 'wplc_show_lunar_in_admin', 'wplc_display_format', 'wplc_display_items', 'wpdate_script_variant' ) as $k ) {
    assert_true( isset( $GLOBALS['_wpdate_test_registered_opt'][ WPDate_Admin::OPTION_GROUP_DISPLAY ][ $k ] ), "Display group registers {$k}" );
    assert_true( isset( $GLOBALS['_wpdate_test_registered_opt'][ WPDate_Admin::OPTION_GROUP ][ $k ] ), "Legacy group registers {$k}" );
}
foreach ( array( 'wpdate_region_mode', 'wpdate_gateway_mode', 'wpdate_work_start', 'wpdate_work_end', 'wpdate_woo_shipping_notice', 'wpdate_custom_overrides' ) as $k ) {
    assert_true( isset( $GLOBALS['_wpdate_test_registered_opt'][ WPDate_Admin::OPTION_GROUP_GATEWAY ][ $k ] ), "Gateway group registers {$k}" );
    assert_true( isset( $GLOBALS['_wpdate_test_registered_opt'][ WPDate_Admin::OPTION_GROUP ][ $k ] ), "Legacy group registers {$k}" );
}

// 2. Wenpai_Admin_Menu Dual-Mode & Anti-Loop Canonical Redirects.
Wenpai_Admin_Menu::reset_for_tests();
$GLOBALS['_wpdate_test_menus']    = array();
$GLOBALS['_wpdate_test_submenus'] = array();
$GLOBALS['_parent_pages']         = array();

$admin->add_admin_menu();
assert_true( isset( $GLOBALS['_wpdate_test_menus']['wpdate'] ), 'Standalone mode registers options-general.php?page=wpdate' );
assert_eq( false, Wenpai_Admin_Menu::is_top_level( 'wpdate' ), 'Standalone mode is_top_level(wpdate) is false' );
assert_eq( 'https://wp.test/wp-admin/options-general.php?page=wpdate', WPDate_Admin::page_url( 'overview' ), 'Standalone overview URL' );
assert_eq( 'https://wp.test/wp-admin/options-general.php?page=wpdate&tab=gateway', WPDate_Admin::page_url( 'gateway' ), 'Standalone gateway URL' );

$GLOBALS['_wpdate_test_redirects'] = array();
$GLOBALS['pagenow']                = 'options-general.php';
$_GET                              = array( 'page' => 'wpdate-calendar', 'tab' => 'gateway' );
$admin->maybe_redirect_canonical();
assert_eq( 1, count( $GLOBALS['_wpdate_test_redirects'] ), 'Legacy slug page=wpdate-calendar redirects once' );
assert_eq( 'https://wp.test/wp-admin/options-general.php?page=wpdate&tab=gateway', $GLOBALS['_wpdate_test_redirects'][0]['location'], 'Legacy slug redirects to canonical page=wpdate' );

$GLOBALS['_wpdate_test_redirects'] = array();
$GLOBALS['pagenow']                = 'options-general.php';
$_GET                              = array( 'page' => 'wpdate', 'tab' => 'gateway' );
$admin->maybe_redirect_canonical();
assert_eq( 0, count( $GLOBALS['_wpdate_test_redirects'] ), 'Standalone matching script returns immediately (0 redirects)' );

$GLOBALS['_wpdate_test_redirects'] = array();
$GLOBALS['pagenow']                = 'admin.php';
$_GET                              = array( 'page' => 'wpdate', 'tab' => 'display' );
$admin->maybe_redirect_canonical();
assert_eq( 1, count( $GLOBALS['_wpdate_test_redirects'] ), 'Standalone mismatched admin.php redirects to options-general.php' );
assert_eq( 'https://wp.test/wp-admin/options-general.php?page=wpdate&tab=display', $GLOBALS['_wpdate_test_redirects'][0]['location'], 'Standalone script mismatch preserves tab=display' );

Wenpai_Admin_Menu::reset_for_tests();
$GLOBALS['_wpdate_test_menus']    = array();
$GLOBALS['_wpdate_test_submenus'] = array();
$GLOBALS['_parent_pages']         = array();
add_filter( 'wenpai_admin_ui_suite_parent_slug', static function ( $p, $s ) { return 'wpdate' === $s ? 'wpcy' : $p; }, 10, 2 );

$admin->add_admin_menu();
assert_true( isset( $GLOBALS['_wpdate_test_submenus']['wpdate'] ), 'Grouped mode registers submenu under wpcy' );
assert_eq( 'wpcy', $GLOBALS['_wpdate_test_submenus']['wpdate']['parent'], 'Grouped parent slug is wpcy' );
assert_eq( true, Wenpai_Admin_Menu::is_top_level( 'wpdate' ), 'Grouped mode uses admin.php route' );
assert_eq( 'https://wp.test/wp-admin/admin.php?page=wpdate', WPDate_Admin::page_url( 'overview' ), 'Grouped overview URL uses admin.php?page=wpdate' );

$GLOBALS['_wpdate_test_redirects'] = array();
$GLOBALS['pagenow']                = 'options-general.php';
$_GET                              = array( 'page' => 'wpdate', 'tab' => 'developer' );
$admin->maybe_redirect_canonical();
assert_eq( 1, count( $GLOBALS['_wpdate_test_redirects'] ), 'Grouped mismatched options-general.php redirects to admin.php' );
assert_eq( 'https://wp.test/wp-admin/admin.php?page=wpdate&tab=developer', $GLOBALS['_wpdate_test_redirects'][0]['location'], 'Grouped script mismatch preserves tab=developer' );

$GLOBALS['_wpdate_test_redirects'] = array();
$GLOBALS['pagenow']                = 'admin.php';
$_GET                              = array( 'page' => 'wpdate', 'tab' => 'developer' );
$admin->maybe_redirect_canonical();
assert_eq( 0, count( $GLOBALS['_wpdate_test_redirects'] ), 'Grouped matching admin.php returns immediately (0 redirects)' );

$GLOBALS['_wpdate_test_can_manage'] = false;
$GLOBALS['_wpdate_test_redirects']  = array();
$_GET                               = array( 'page' => 'wpdate-calendar' );
$admin->maybe_redirect_canonical();
assert_eq( 0, count( $GLOBALS['_wpdate_test_redirects'] ), 'Unauthorized user triggers 0 redirects' );
$GLOBALS['_wpdate_test_can_manage'] = true;

$_POST     = array( 'option_page' => WPDate_Admin::OPTION_GROUP_GATEWAY, 'wpdate_return_tab' => 'gateway' );
$saved_loc = $admin->filter_options_save_redirect( 'https://wp.test/wp-admin/options-general.php?page=wpdate&settings-updated=true' );
assert_eq( 'https://wp.test/wp-admin/admin.php?page=wpdate&tab=gateway&settings-updated=true', $saved_loc, 'Save redirect retains tab=gateway' );
$_POST = array();

remove_all_filters( 'wenpai_admin_ui_suite_parent_slug' );
Wenpai_Admin_Menu::reset_for_tests();
$admin->add_admin_menu();

// 3. Render All 5 Tabs & Verify Redlines (0 form-table, 0 inline style=, 0 dots).
function render_wpdate_tab( WPDate_Admin $admin, string $tab, array $extra_get = array() ): string {
    $_GET = array_merge( array( 'page' => 'wpdate', 'tab' => $tab ), $extra_get );
    ob_start();
    $admin->render_page();
    return (string) ob_get_clean();
}

$tab_html = array();
foreach ( WPDate_Admin::TABS as $t ) {
    $html           = render_wpdate_tab( $admin, $t );
    $tab_html[ $t ] = $html;
    assert_contains( 'wenpai-app wenpai-app--bare-icons', $html, "Tab {$t} uses row_icon_style=bare" );
    assert_contains( 'data-wenpai-product="wpdate"', $html, "Tab {$t} sets data-wenpai-product=wpdate" );
    assert_contains( '<span>WPDate 2.1.1</span>', $html, "Tab {$t} renders minimalist footer WPDate 2.1.1" );
    assert_contains( '使用文档', $html, "Tab {$t} renders single footer link 使用文档" );
    assert_not_contains( 'form-table', $html, "Tab {$t} has 0 form-table" );
    assert_eq( 0, preg_match( '/\sstyle\s*=/i', $html ), "Tab {$t} has 0 inline style=" );
    assert_not_contains( 'wenpai-status-list__dot', $html, "Tab {$t} has 0 status dots" );
    assert_not_contains( 'wpdate-header', $html, "Tab {$t} removes legacy wpdate-header" );
    assert_not_contains( 'wpdate-slider', $html, "Tab {$t} removes legacy wpdate-slider" );
}

assert_contains( 'wenpai-statbar', $tab_html['overview'], 'Overview renders 4-metric statbar' );
assert_contains( '2026 / 2027', $tab_html['overview'], 'Overview statbar shows real bundled years' );
assert_contains( '今日日历实景预览', $tab_html['overview'], 'Overview renders live preview card' );
assert_contains( '常用功能状态', $tab_html['overview'], 'Overview renders feature status card' );

assert_contains( 'name="wplc_enable_lunar"', $tab_html['display'], 'Display renders wplc_enable_lunar' );
assert_contains( 'id="wpdate-lunar-subconfig"', $tab_html['display'], 'Display renders conditional subconfig' );
assert_contains( 'id="lunar_date_preview"', $tab_html['display'], 'Display preserves #lunar_date_preview' );
assert_contains( 'name="wplc_display_items[solar_term]"', $tab_html['display'], 'Display renders 7 display_items' );
assert_contains( 'name="wpdate_script_variant"', $tab_html['display'], 'Display renders wpdate_script_variant' );
assert_contains( 'name="wplc_show_lunar_in_admin"', $tab_html['display'], 'Display renders wplc_show_lunar_in_admin' );
assert_contains( 'data-wenpai-tip', $tab_html['display'], 'Display uses tip popovers' );

assert_contains( 'name="wpdate_region_mode"', $tab_html['gateway'], 'Gateway renders wpdate_region_mode' );
assert_contains( 'name="wpdate_gateway_mode"', $tab_html['gateway'], 'Gateway renders wpdate_gateway_mode' );
assert_contains( 'name="wpdate_work_start"', $tab_html['gateway'], 'Gateway renders wpdate_work_start' );
assert_contains( 'name="wpdate_work_end"', $tab_html['gateway'], 'Gateway renders wpdate_work_end' );
assert_contains( 'name="wpdate_custom_overrides"', $tab_html['gateway'], 'Gateway renders wpdate_custom_overrides' );
assert_contains( 'id="wpdate-manual-sync-btn"', $tab_html['gateway'], 'Gateway preserves #wpdate-manual-sync-btn' );
assert_contains( 'wenpai-disclosure', $tab_html['gateway'], 'Gateway folds JSON snapshot via disclosure()' );

assert_contains( '[wpdate_today_card', $tab_html['developer'], 'Developer renders today_card code_block' );
assert_contains( '[wpdate_calendar', $tab_html['developer'], 'Developer renders calendar code_block' );
assert_contains( '[wpdate_holiday_banner', $tab_html['developer'], 'Developer renders holiday_banner code_block' );
assert_contains( 'GET /wpdate/v1/day', $tab_html['developer'], 'Developer documents REST /wpdate/v1/day' );
assert_contains( 'wpdate_add_work_hours', $tab_html['developer'], 'Developer folds PHP helpers' );

assert_contains( 'wenpai-help', $tab_html['help'], 'Help uses Wenpai_Admin_UI::help_page()' );
assert_contains( '环境与支持信息', $tab_html['help'], 'Help includes collapsed diagnostics disclosure' );
assert_contains( '文派叶子（WPCY.COM）', $tab_html['help'], 'Help affiliated_plugins lists wp-china-yes' );
assert_contains( '文派译词（WPCC）', $tab_html['help'], 'Help affiliated_plugins lists wp-chinese-converter' );
assert_contains( '笔笙编辑器（Bisheng）', $tab_html['help'], 'Help affiliated_plugins lists bisheng' );
assert_not_contains( '文派智储（WPSSS）', $tab_html['help'], 'Help affiliated_plugins excludes unrelated plugins' );

$saved_html = render_wpdate_tab( $admin, 'display', array( 'settings-updated' => 'true' ) );
assert_contains( '设置已保存。', $saved_html, 'settings-updated=true renders save notice' );

// 4. Ecosystem Contracts (`WPDate_Suite`) & White-Label Filtering.
WPDate_Suite::reset_for_tests();
remove_all_filters( 'wenpai_plugin_display' );
remove_all_filters( 'wenpai_site_diagnostics' );
remove_all_filters( 'wenpai_admin_ui_site_diagnostics' );
remove_all_filters( 'wpcy_service_status' );
WPDate_Suite::init();

$diag_entries = apply_filters( 'wenpai_site_diagnostics', array() );
assert_true( isset( $diag_entries['wpdate'] ), 'wenpai_site_diagnostics registers wpdate' );
assert_eq( 'wpdate', $diag_entries['wpdate']['slug'], 'Diagnostics slug is wpdate' );
assert_eq( 'WPDate', $diag_entries['wpdate']['plugin_name'], 'Diagnostics plugin_name is WPDate' );
assert_eq( '2.1.1', $diag_entries['wpdate']['version'], 'Diagnostics version is 2.1.1' );
assert_contains( '2026 / 2027', $diag_entries['wpdate']['summary'], 'Diagnostics summary includes bundled years' );

$alias_entries = apply_filters( 'wenpai_admin_ui_site_diagnostics', array() );
assert_true( isset( $alias_entries['wpdate'] ), 'wenpai_admin_ui_site_diagnostics alias registers wpdate' );

$svc_status = apply_filters( 'wpcy_service_status', array(), array() );
assert_true( isset( $svc_status['wpdate'] ), 'wpcy_service_status registers wpdate' );
assert_eq( 'ok', $svc_status['wpdate']['state'], 'wpcy_service_status state is ok' );
assert_eq( '运行中', $svc_status['wpdate']['pill'], 'wpcy_service_status pill is 运行中' );
assert_eq( '打开设置', $svc_status['wpdate']['action_label'], 'wpcy_service_status action_label is 打开设置' );
assert_eq( Wenpai_Admin_Menu::url( 'wpdate' ), $svc_status['wpdate']['action_url'], 'wpcy_service_status action_url matches Wenpai_Admin_Menu::url(wpdate)' );

WPDate_Suite::register_plugin_list_links();
$action_links = apply_filters( 'plugin_action_links_wpdate/wpdate.php', array( '<a href="deactivate">停用</a>' ) );
assert_contains( 'options-general.php?page=wpdate', $action_links[0], 'plugins.php prepends 设置 link' );

$row_meta = apply_filters( 'plugin_row_meta', array( '<a href="https://wpcy.com/date">访问插件主页</a>' ), 'wpdate/wpdate.php' );
$row_meta_html = implode( ' ', $row_meta );
assert_eq( 2, count( $row_meta ), 'plugins.php row_meta deduplicates homepage URL and appends distinct 文档 link' );
assert_contains( '>文档<', $row_meta_html, 'plugins.php row_meta renders 文档 link (D-56)' );
assert_contains( 'https://wpcy.com/document', $row_meta_html, 'plugins.php row_meta uses distinct docs_url' );
assert_not_contains( '问题反馈', $row_meta_html, 'plugins.php row_meta drops 问题反馈 (D-56)' );

add_filter(
    'wenpai_plugin_display',
    static function ( $defaults, $slug ) {
        if ( 'wpdate' === $slug ) {
            $defaults['brand']      = '企业日历服务';
            $defaults['whitelabel'] = true;
            $defaults['hide_links'] = true;
        }
        return $defaults;
    },
    10,
    2
);

$wl_meta = apply_filters( 'plugin_row_meta', array( '<a href="https://wpcy.com/date">访问插件主页</a>' ), 'wpdate/wpdate.php' );
assert_eq( 0, count( $wl_meta ), 'White-label hide_links strips default homepage and vendor row_meta links' );

$wl_overview = render_wpdate_tab( $admin, 'overview' );
assert_contains( '企业日历服务', $wl_overview, 'White-label custom brand replaces header and footer brand' );
assert_not_contains( 'cyberforums.com', $wl_overview, 'White-label hides default Cyberforums feedback button' );
assert_not_contains( 'wpcy.com/date', $wl_overview, 'White-label hides default official homepage URL' );
assert_not_contains( 'wpcy.com/document', $wl_overview, 'White-label hides default footer docs URL' );
remove_all_filters( 'wenpai_plugin_display' );
WPDate_Suite::reset_for_tests();
WPDate_Suite::init();

// 5. Asset Scoping & AJAX Contract Preservation.
$GLOBALS['_wpdate_test_styles']  = array();
$GLOBALS['_wpdate_test_scripts'] = array();
$_GET                            = array();
$admin->enqueue_admin_assets( 'index.php' );
assert_true( ! empty( $GLOBALS['_wpdate_test_styles']['wpdate-dashboard-note']['enqueued'] ), 'Dashboard enqueues lightweight wpdate-dashboard-note' );
assert_true( empty( $GLOBALS['_wpdate_test_styles']['wenpai-admin-ui']['enqueued'] ), 'Dashboard does not enqueue wenpai-admin-ui kit' );

$GLOBALS['_wpdate_test_styles'] = array();
update_option( 'wplc_show_lunar_in_admin', false );
$admin->enqueue_admin_assets( 'index.php' );
assert_eq( 0, count( $GLOBALS['_wpdate_test_styles'] ), 'Dashboard enqueues 0 styles when greeting is off' );
update_option( 'wplc_show_lunar_in_admin', true );

$GLOBALS['_wpdate_test_styles']  = array();
$GLOBALS['_wpdate_test_scripts'] = array();
$_GET                            = array( 'page' => 'wpdate' );
$admin->enqueue_admin_assets( 'settings_page_wpdate' );
assert_true( ! empty( $GLOBALS['_wpdate_test_styles']['wenpai-admin-ui']['enqueued'] ), 'Settings screen enqueues wenpai-admin-ui style' );
assert_true( ! empty( $GLOBALS['_wpdate_test_scripts']['wenpai-admin-ui']['enqueued'] ), 'Settings screen enqueues wenpai-admin-ui script' );
assert_true( ! empty( $GLOBALS['_wpdate_test_styles']['wpdate-admin']['enqueued'] ), 'Settings screen enqueues wpdate-admin style' );
assert_true( ! empty( $GLOBALS['_wpdate_test_scripts']['wpdate-admin']['enqueued'] ), 'Settings screen enqueues wpdate-admin script' );

$_POST    = array( 'nonce' => wp_create_nonce( WPDate_Admin::NONCE_ACTION ), 'format' => '%date% · %lunar%', 'display_items' => array( 'year' => '1', 'month' => '1', 'day' => '1' ) );
$_REQUEST = $_POST;
$admin->ajax_preview_date();
assert_true( is_array( $GLOBALS['_wpdate_test_json_response'] ) && $GLOBALS['_wpdate_test_json_response']['success'], 'AJAX lunar_date_preview succeeds' );
assert_true( '' !== (string) ( $GLOBALS['_wpdate_test_json_response']['data']['preview'] ?? '' ), 'AJAX lunar_date_preview returns preview text' );

wpdate_services()['sync']->set_http_fetcher( static function (): array { return array( 'ok' => false, 'status' => 503, 'body' => '', 'error' => 'offline_test' ); } );
$_POST    = array( 'nonce' => wp_create_nonce( WPDate_Admin::NONCE_ACTION ), 'gateway_mode' => 'mirror' );
$_REQUEST = $_POST;
$admin->ajax_manual_sync();
assert_true( is_array( $GLOBALS['_wpdate_test_json_response'] ) && $GLOBALS['_wpdate_test_json_response']['success'], 'AJAX wpdate_manual_sync succeeds' );
assert_eq( 'mirror', get_option( 'wpdate_gateway_mode' ), 'AJAX wpdate_manual_sync saves wpdate_gateway_mode' );

// 6. Wave-7 S2 native unlock_gate() + server-side wp-china-yes guard.
assert_true( isset( $GLOBALS['_wpdate_test_registered_opt'][ WPDate_Admin::OPTION_GROUP_GATEWAY ]['wpdate_follow_wpcy_node'] ), 'Gateway group registers wpdate_follow_wpcy_node' );

remove_all_filters( 'wenpai_is_wp-china-yes_active' );
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
remove_all_filters( 'wenpai_plugin_display' );
update_option( 'wpdate_follow_wpcy_node', false );

// 6.1 Locked state: locked gate + disabled switch.
add_filter( 'wenpai_is_wp_china_yes_active', static function () { return false; } );
$gw_locked = render_wpdate_tab( $admin, 'gateway' );
assert_contains( 'data-wenpai-unlock-gate="wp-china-yes"', $gw_locked, 'S2 locked Gateway renders native wp-china-yes unlock_gate' );
assert_contains( 'data-wenpai-unlock-state="locked"', $gw_locked, 'S2 locked Gateway renders data-wenpai-unlock-state="locked"' );
assert_true( 1 === preg_match( '/id="wpdate-follow-wpcy-node"[^>]*disabled/', $gw_locked ), 'S2 locked Gateway disables wpdate-follow-wpcy-node switch' );

// 6.2 Server-side bypass guard: forged option sanitize & AJAX rejected, stored value preserved.
assert_eq( false, $admin->sanitize_follow_wpcy_node( '1' ), 'S2 server-side guard rejects forged wpdate_follow_wpcy_node=1 when locked' );
update_option( 'wpdate_follow_wpcy_node', true );
assert_eq( true, $admin->sanitize_follow_wpcy_node( '0' ), 'S2 server-side guard preserves pre-existing true value when locked' );
update_option( 'wpdate_follow_wpcy_node', false );
$_POST    = array( 'nonce' => wp_create_nonce( WPDate_Admin::NONCE_ACTION ), 'gateway_mode' => 'primary', 'follow_wpcy_node' => '1' );
$_REQUEST = $_POST;
$admin->ajax_manual_sync();
assert_eq( 'primary', get_option( 'wpdate_gateway_mode' ), 'Manual gateway_mode remains free and writable when locked' );
assert_eq( false, (bool) get_option( 'wpdate_follow_wpcy_node', false ), 'Forged AJAX follow_wpcy_node=1 is rejected when locked' );

// 6.3 Unlocked state: active filter unlocks gate, enables switch, allows save.
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
add_filter( 'wenpai_is_wp_china_yes_active', static function () { return true; } );
$gw_unlocked = render_wpdate_tab( $admin, 'gateway' );
assert_contains( 'data-wenpai-unlock-state="unlocked"', $gw_unlocked, 'S2 unlocked Gateway switches to unlocked state' );
assert_contains( '已联动', $gw_unlocked, 'S2 unlocked Gateway displays 已联动 pill' );
assert_true( 0 === preg_match( '/id="wpdate-follow-wpcy-node"[^>]*disabled/', $gw_unlocked ), 'S2 unlocked Gateway enables wpdate-follow-wpcy-node switch' );
assert_eq( true, $admin->sanitize_follow_wpcy_node( '1' ), 'S2 unlocked sanitize accepts true' );
update_option( 'wpdate_follow_wpcy_node', true );
assert_eq( false, $admin->sanitize_follow_wpcy_node( '0' ), 'S2 unlocked sanitize accepts false' );

// 6.4 White-label hides official wpcy.com / wenpai.org links in unlock_gate.
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
add_filter( 'wenpai_is_wp_china_yes_active', static function () { return false; } );
add_filter(
    'wenpai_plugin_display',
    static function ( $defaults, $slug ) {
        if ( 'wpdate' === $slug ) {
            $defaults['whitelabel'] = true;
            $defaults['hide_links'] = true;
        }
        return $defaults;
    },
    10,
    2
);
$gw_wl = render_wpdate_tab( $admin, 'gateway' );
$gate_match = array();
preg_match( '/<div class="wenpai-unlock-gate[^>]*>.*?<\/div><\/div>/s', $gw_wl, $gate_match );
$gate_html = $gate_match[0] ?? '';
assert_true( '' !== $gate_html, 'S2 white-label Gateway renders unlock_gate container' );
assert_not_contains( 'wpcy.com', $gate_html, 'S2 white-label unlock_gate hides wpcy.com link' );
assert_not_contains( 'wenpai.org', $gate_html, 'S2 white-label unlock_gate hides wenpai.org link' );
remove_all_filters( 'wenpai_is_wp_china_yes_active' );
remove_all_filters( 'wenpai_plugin_display' );
WPDate_Suite::reset_for_tests();
WPDate_Suite::init();

echo sprintf( "Assertions: %d | Failures: %d\n", $assertions, $failures );
if ( $failures > 0 ) {
    exit( 1 );
}
echo "ALL WPDATE ADMIN UI v0.15.0 TESTS PASSED.\n";
