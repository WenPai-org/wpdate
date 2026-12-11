<?php
/**
 * WPDate Safe Frontend Date Decorator & Shortcodes.
 *
 * Preserves backward-compatible WordPress post date beautification, lunar/solar-term
 * labels, relative time formatting, and `[lunar_date]` shortcode without polluting
 * `<time datetime="...">`, RSS feeds, JSON-LD, or REST API outputs.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Frontend {

    /**
     * Machine-readable PHP date formats that must never receive HTML decoration.
     *
     * @var array<int, string>
     */
    private static $machine_formats = array(
        'c',
        'r',
        'U',
        'G',
        'H:i:s',
        'H:i',
        'Y-m-d',
        'Y/m/d',
        'Ymd',
        'Y-m-d H:i:s',
        'Y-m-d\TH:i:sP',
        'Y-m-d\TH:i:s\Z',
        'Y-m-d\TH:i:sO',
    );

    /** @var WPDate_Calculator */
    private $calculator;

    /** @var bool */
    private $style_enqueued = false;

    public function __construct( WPDate_Calculator $calculator ) {
        $this->calculator = $calculator;
    }

    public function register_hooks(): void {
        if ( ! function_exists( 'add_filter' ) || ! function_exists( 'add_action' ) ) {
            return;
        }
        add_filter( 'get_the_date', array( $this, 'filter_post_date' ), 10, 3 );
        add_filter( 'get_the_modified_date', array( $this, 'filter_modified_date' ), 10, 3 );
        add_action( 'init', array( $this, 'register_shortcodes' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );
    }

    public function register_assets(): void {
        if ( ! function_exists( 'wp_register_style' ) ) {
            return;
        }
        wp_register_style(
            'wpdate-front',
            WPDATE_PLUGIN_URL . 'assets/css/wpdate-front.css',
            array(),
            WPDATE_VERSION
        );
    }

    public function register_shortcodes(): void {
        if ( ! function_exists( 'add_shortcode' ) ) {
            return;
        }
        add_shortcode( 'lunar_date', array( $this, 'shortcode_lunar_date' ) );
        add_shortcode( 'wpdate_today', array( $this, 'shortcode_today' ) );
        add_shortcode( 'wpdate_workday_badge', array( $this, 'shortcode_workday_badge' ) );
        add_shortcode( 'wpdate_relative', array( $this, 'shortcode_relative' ) );
        add_shortcode( 'wpdate_calendar', array( $this, 'shortcode_calendar' ) );
    }

    /**
     * Check whether a PHP date format string represents a machine/ISO attribute format.
     */
    public static function is_machine_date_format( string $format ): bool {
        $trimmed = trim( $format );
        if ( '' === $trimmed ) {
            return false;
        }
        if ( in_array( $trimmed, self::$machine_formats, true ) ) {
            return true;
        }
        if ( false !== strpos( $trimmed, '\T' ) || false !== strpos( $trimmed, 'P' ) || false !== strpos( $trimmed, 'O' ) ) {
            return true;
        }
        return false;
    }

    /**
     * Safely decorate visible post date when enabled, skipping machine/feed/admin/JSON contexts.
     *
     * @param string       $the_date Formatted date string.
     * @param string       $format   PHP date format requested by caller.
     * @param WP_Post|int|null $post Post object or ID.
     */
    public function filter_post_date( $the_date, $format = '', $post = null ) {
        return $this->decorate_wp_date( (string) $the_date, (string) $format, $post, false );
    }

    public function filter_modified_date( $the_date, $format = '', $post = null ) {
        return $this->decorate_wp_date( (string) $the_date, (string) $format, $post, true );
    }

    /**
     * Render formatted lunar/relative/holiday string from template variables.
     *
     * @param string                    $base_date_label Visible Gregorian or relative date text.
     * @param string                    $target_ymd      Target YYYY-MM-DD date.
     * @param string                    $template        Format template (e.g. '%date% (%lunar%)').
     * @param array<string, mixed>|null $display_items   Enabled display item toggles.
     * @param int|null                  $timestamp       Optional Unix timestamp for `%relative%`.
     */
    public function render_template(
        string $base_date_label,
        string $target_ymd,
        string $template,
        ?array $display_items = null,
        ?int $timestamp = null
    ): string {
        $info = $this->calculator->get_day_info( $target_ymd );
        if ( null === $info || empty( $info['lunar'] ) ) {
            return $base_date_label;
        }
        $lunar = $info['lunar'];
        $items = $this->normalize_display_items( $display_items );

        $year_part  = $items['year'] ? ( $lunar['ganzhi_year'] . $lunar['zodiac'] . '年' ) : '';
        $month_part = $items['month'] ? $lunar['month_cn'] : '';
        $day_part   = $items['day'] ? $lunar['day_cn'] : '';
        $lunar_full = $year_part . $month_part . $day_part;

        $lunar_fest = $items['lunar_festival'] ? $lunar['lunar_festival'] : '';
        $solar_fest = $items['solar_festival'] ? $lunar['solar_festival'] : '';
        $combined   = implode( '/', array_values( array_filter( array( $lunar_fest, $solar_fest ) ) ) );
        $relative   = null !== $timestamp
            ? WPDate_Lunar::format_relative_time( $timestamp )
            : WPDate_Lunar::format_relative_time( strtotime( $target_ymd . ' 12:00:00' ) ?: time() );

        $use_relative = function_exists( 'get_option' ) && (bool) get_option( 'wpdate_enable_relative_time', false );
        $date_text    = ( $use_relative && false === strpos( $template, '%relative%' ) ) ? $relative : $base_date_label;

        $replacements = array(
            '%date%'           => $date_text,
            '%relative%'       => $relative,
            '%lunar%'          => $lunar_full,
            '%lunar_year%'     => $year_part,
            '%lunar_month%'    => $month_part,
            '%lunar_day%'      => $day_part,
            '%zodiac%'         => $items['zodiac'] ? $lunar['zodiac'] : '',
            '%lunar_festival%' => $lunar_fest,
            '%solar_festival%' => $solar_fest,
            '%festival%'       => $combined,
            '%solar_term%'     => $items['solar_term'] ? $lunar['solar_term'] : '',
            '%holiday_badge%'  => $info['badge'],
        );

        $out = str_replace( array_keys( $replacements ), array_values( $replacements ), $template );
        $out = (string) preg_replace( '/\s+/', ' ', $out );
        $out = (string) preg_replace( '/\(\s*\)|【\s*】|\[\s*\]/u', '', $out );
        return trim( $out );
    }

    /**
     * Backward-compatible `[lunar_date post_id="" format="" date=""]` shortcode.
     */
    public function shortcode_lunar_date( $atts = array() ): string {
        $default_fmt = function_exists( 'get_option' ) ? (string) get_option( 'wplc_display_format', '%date% (%lunar%)' ) : '%date% (%lunar%)';
        $parsed      = $this->parse_atts(
            array(
                'post_id' => function_exists( 'get_the_ID' ) ? (int) get_the_ID() : 0,
                'format'  => $default_fmt,
                'date'    => '',
            ),
            is_array( $atts ) ? $atts : array()
        );

        $ts  = null;
        $ymd = '';
        if ( '' !== trim( (string) $parsed['date'] ) ) {
            $ymd = (string) WPDate_Calculator::normalize_ymd( (string) $parsed['date'] );
            $ts  = '' !== $ymd ? strtotime( $ymd . ' 12:00:00' ) : null;
        } elseif ( ! empty( $parsed['post_id'] ) && function_exists( 'get_post_time' ) ) {
            $post_ts = get_post_time( 'U', false, (int) $parsed['post_id'] );
            if ( $post_ts ) {
                $ts  = (int) $post_ts;
                $ymd = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( new DateTimeZone( 'Asia/Shanghai' ) )->format( 'Y-m-d' );
            }
        }
        if ( '' === $ymd ) {
            $ymd = (string) WPDate_Calculator::normalize_ymd( null );
            $ts  = time();
        }

        $base_date = ( function_exists( 'date_i18n' ) && function_exists( 'get_option' ) && $ts )
            ? date_i18n( (string) get_option( 'date_format', 'Y-m-d' ), $ts )
            : $ymd;

        $text = $this->render_template( $base_date, $ymd, (string) $parsed['format'], null, $ts ?: null );
        $this->enqueue_front_style();
        return '<span class="lunar-date wpdate-inline">' . $this->esc_html( $text ) . '</span>';
    }

    /**
     * `[wpdate_today]` shortcode: renders today's Gregorian, Lunar, Solar Term & Workday badge.
     */
    public function shortcode_today( $atts = array() ): string {
        $parsed = $this->parse_atts( array( 'date' => '' ), is_array( $atts ) ? $atts : array() );
        $info   = $this->calculator->get_day_info( '' !== $parsed['date'] ? (string) $parsed['date'] : null );
        if ( null === $info ) {
            return '';
        }
        $this->enqueue_front_style();
        $lunar      = $info['lunar'];
        $lunar_text = is_array( $lunar ) ? $lunar['full_cn'] : '';
        $extra      = array();
        if ( is_array( $lunar ) && '' !== $lunar['solar_term'] ) {
            $extra[] = $lunar['solar_term'];
        }
        if ( '' !== $info['holiday_name'] ) {
            $extra[] = $info['holiday_name'];
        } elseif ( is_array( $lunar ) && '' !== $lunar['festival'] ) {
            $extra[] = $lunar['festival'];
        }
        $status_label = $info['is_workday']
            ? ( $info['is_workday_override'] ? '调休补班' : '工作日' )
            : ( $info['is_holiday'] ? '法定休假' : '周末休息' );
        $badge_cls    = $info['is_workday'] ? 'wpdate-badge-work' : 'wpdate-badge-off';

        $html  = '<span class="wpdate-today-bar">';
        $html .= '<span class="wpdate-today-solar">' . $this->esc_html( $info['date'] . ' ' . $info['weekday_cn'] ) . '</span>';
        if ( '' !== $lunar_text ) {
            $html .= ' <span class="wpdate-today-lunar">' . $this->esc_html( $lunar_text ) . '</span>';
        }
        if ( ! empty( $extra ) ) {
            $html .= ' <span class="wpdate-today-festival">' . $this->esc_html( implode( ' · ', $extra ) ) . '</span>';
        }
        $html .= ' <span class="wpdate-badge ' . $badge_cls . '">' . $this->esc_html( $status_label ) . '</span>';
        $html .= '</span>';
        return $html;
    }

    /**
     * `[wpdate_workday_badge date=""]` shortcode.
     */
    public function shortcode_workday_badge( $atts = array() ): string {
        $parsed = $this->parse_atts( array( 'date' => '' ), is_array( $atts ) ? $atts : array() );
        $info   = $this->calculator->get_day_info( '' !== $parsed['date'] ? (string) $parsed['date'] : null );
        if ( null === $info ) {
            return '';
        }
        $this->enqueue_front_style();
        $label = $info['is_workday']
            ? ( $info['is_workday_override'] ? '补班工作日' : '工作日' )
            : ( $info['is_holiday'] ? $info['holiday_name'] . '休假' : '休息日' );
        $cls   = $info['is_workday'] ? 'wpdate-badge-work' : 'wpdate-badge-off';
        return '<span class="wpdate-badge ' . $cls . '">' . $this->esc_html( $label ) . '</span>';
    }

    /**
     * `[wpdate_relative date=""]` shortcode.
     */
    public function shortcode_relative( $atts = array() ): string {
        $parsed = $this->parse_atts( array( 'date' => '' ), is_array( $atts ) ? $atts : array() );
        $raw    = trim( (string) $parsed['date'] );
        if ( '' === $raw && function_exists( 'get_post_time' ) ) {
            $ts = (int) get_post_time( 'U', true );
        } else {
            $ts = strtotime( $raw ) ?: 0;
        }
        if ( $ts <= 0 ) {
            return '';
        }
        return '<span class="wpdate-relative">' . $this->esc_html( WPDate_Lunar::format_relative_time( $ts ) ) . '</span>';
    }

    /**
     * `[wpdate_calendar year="" month=""]` lightweight monthly calendar table shortcode.
     */
    public function shortcode_calendar( $atts = array() ): string {
        $tz     = new DateTimeZone( 'Asia/Shanghai' );
        $now    = new DateTimeImmutable( 'now', $tz );
        $parsed = $this->parse_atts(
            array(
                'year'  => (int) $now->format( 'Y' ),
                'month' => (int) $now->format( 'n' ),
            ),
            is_array( $atts ) ? $atts : array()
        );
        $grid   = $this->calculator->get_month_grid( (int) $parsed['year'], (int) $parsed['month'] );
        if ( null === $grid ) {
            return '';
        }
        $this->enqueue_front_style();

        $headers = array( '一', '二', '三', '四', '五', '六', '日' );
        $html    = '<div class="wpdate-month-card"><div class="wpdate-month-head">'
            . $this->esc_html( sprintf( '%04d 年 %02d 月', $grid['year'], $grid['month'] ) )
            . '</div><table class="wpdate-month-table"><thead><tr>';
        foreach ( $headers as $h ) {
            $html .= '<th>' . $h . '</th>';
        }
        $html .= '</tr></thead><tbody><tr>';

        $col = 1;
        for ( $pad = 1; $pad < $grid['first_weekday']; $pad++ ) {
            $html .= '<td class="wpdate-cell-empty"></td>';
            $col++;
        }
        foreach ( $grid['days'] as $d ) {
            if ( $col > 7 ) {
                $html .= '</tr><tr>';
                $col   = 1;
            }
            $lunar   = $d['lunar'];
            $sub     = $d['holiday_name'] ?: ( is_array( $lunar ) ? ( $lunar['solar_term'] ?: ( $lunar['festival'] ?: ( 1 === $lunar['day'] ? $lunar['month_cn'] : $lunar['day_cn'] ) ) ) : '' );
            $cls     = 'wpdate-cell' . ( $d['is_holiday'] ? ' is-off' : ( $d['is_workday_override'] ? ' is-work' : '' ) );
            $badge   = '' !== $d['badge'] ? '<em class="wpdate-mini-tag">' . $this->esc_html( $d['badge'] ) . '</em>' : '';
            $html   .= '<td class="' . $cls . '"><span class="wpdate-solar-num">' . (int) $d['day'] . $badge . '</span><span class="wpdate-lunar-sub">' . $this->esc_html( $sub ) . '</span></td>';
            $col++;
        }
        while ( $col <= 7 ) {
            $html .= '<td class="wpdate-cell-empty"></td>';
            $col++;
        }
        $html .= '</tr></tbody></table></div>';
        return $html;
    }

    private function decorate_wp_date( string $the_date, string $format, $post, bool $modified ): string {
        if ( '' === $the_date || self::is_machine_date_format( $format ) ) {
            return $the_date;
        }
        if ( ( function_exists( 'is_admin' ) && is_admin() )
            || ( function_exists( 'is_feed' ) && is_feed() )
            || ( defined( 'REST_REQUEST' ) && REST_REQUEST )
            || ( function_exists( 'wp_is_json_request' ) && wp_is_json_request() )
            || ( function_exists( 'wp_doing_ajax' ) && wp_doing_ajax() )
        ) {
            return $the_date;
        }
        if ( function_exists( 'get_option' ) && ! get_option( 'wplc_enable_lunar', true ) ) {
            return $the_date;
        }
        if ( false !== strpos( $the_date, 'lunar-date' ) ) {
            return $the_date;
        }

        $post_id = 0;
        if ( is_object( $post ) && isset( $post->ID ) ) {
            $post_id = (int) $post->ID;
        } elseif ( is_numeric( $post ) ) {
            $post_id = (int) $post;
        } elseif ( function_exists( 'get_the_ID' ) ) {
            $post_id = (int) get_the_ID();
        }
        if ( $post_id <= 0 ) {
            return $the_date;
        }

        $ts = 0;
        if ( $modified && function_exists( 'get_post_modified_time' ) ) {
            $ts = (int) get_post_modified_time( 'U', true, $post_id );
        } elseif ( function_exists( 'get_post_time' ) ) {
            $ts = (int) get_post_time( 'U', true, $post_id );
        }
        if ( $ts <= 0 ) {
            return $the_date;
        }

        $ymd      = ( new DateTimeImmutable( '@' . $ts ) )->setTimezone( new DateTimeZone( 'Asia/Shanghai' ) )->format( 'Y-m-d' );
        $template = function_exists( 'get_option' ) ? (string) get_option( 'wplc_display_format', '%date% (%lunar%)' ) : '%date% (%lunar%)';
        $rendered = $this->render_template( $the_date, $ymd, $template, null, $ts );
        $this->enqueue_front_style();
        return '<span class="lunar-date wpdate-inline">' . $this->esc_html( $rendered ) . '</span>';
    }

    /**
     * @param array<string, mixed>|null $items
     * @return array<string, bool>
     */
    private function normalize_display_items( ?array $items ): array {
        $defaults = array(
            'year'           => true,
            'month'          => true,
            'day'            => true,
            'zodiac'         => false,
            'lunar_festival' => true,
            'solar_festival' => true,
            'solar_term'     => true,
        );
        if ( null === $items && function_exists( 'get_option' ) ) {
            $saved = get_option( 'wplc_display_items', $defaults );
            if ( is_string( $saved ) && function_exists( 'maybe_unserialize' ) ) {
                $saved = maybe_unserialize( $saved );
            }
            $items = is_array( $saved ) ? $saved : array();
        }
        if ( ! is_array( $items ) ) {
            return $defaults;
        }
        if ( isset( $items['festival'] ) && ! isset( $items['lunar_festival'] ) ) {
            $items['lunar_festival'] = (bool) $items['festival'];
            $items['solar_festival'] = (bool) $items['festival'];
        }
        $out = array();
        foreach ( $defaults as $k => $def ) {
            $out[ $k ] = array_key_exists( $k, $items ) ? (bool) $items[ $k ] : $def;
        }
        return $out;
    }

    private function enqueue_front_style(): void {
        if ( ! $this->style_enqueued && function_exists( 'wp_enqueue_style' ) ) {
            wp_enqueue_style( 'wpdate-front' );
            $this->style_enqueued = true;
        }
    }

    /**
     * @param array<string, mixed> $defaults
     * @param array<string, mixed> $atts
     * @return array<string, mixed>
     */
    private function parse_atts( array $defaults, array $atts ): array {
        if ( function_exists( 'shortcode_atts' ) ) {
            return shortcode_atts( $defaults, $atts );
        }
        return array_merge( $defaults, array_intersect_key( $atts, $defaults ) );
    }

    private function esc_html( string $text ): string {
        return function_exists( 'esc_html' ) ? esc_html( $text ) : htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
    }
}
