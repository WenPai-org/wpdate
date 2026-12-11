<?php
/**
 * WPDate Dual-Mode Frontend Widgets, Gutenberg Blocks & Static-Cache Hydration Renderer.
 *
 * Implements the 3 lightweight WPDate frontend components:
 * 1. Today Card (`wpdate/today-card` / `[wpdate_today_card]`)
 * 2. Mini Month Calendar (`wpdate/mini-calendar` / `[wpdate_calendar]`)
 * 3. Holiday Countdown & Store Business Status Banner (`wpdate/holiday-banner` / `[wpdate_holiday_banner]`)
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Widgets {

    /** @var WPDate_Calculator */
    private $calculator;

    /** @var WPDate_Sync */
    private $sync;

    /** @var bool */
    private $assets_enqueued = false;

    public function __construct( WPDate_Calculator $calculator, WPDate_Sync $sync ) {
        $this->calculator = $calculator;
        $this->sync       = $sync;
    }

    public function register_hooks(): void {
        if ( ! function_exists( 'add_action' ) ) {
            return;
        }
        add_action( 'init', array( $this, 'register_blocks_and_shortcodes' ) );
        add_action( 'widgets_init', array( $this, 'register_classic_widgets' ) );
        add_action( 'wp_enqueue_scripts', array( $this, 'register_assets' ) );

        if ( function_exists( 'get_option' ) && get_option( 'wpdate_woo_shipping_notice', false ) ) {
            add_action( 'woocommerce_before_add_to_cart_form', array( $this, 'echo_woo_shipping_banner' ) );
        }
    }

    public function register_assets(): void {
        if ( function_exists( 'wp_register_script' ) ) {
            wp_register_script(
                'wpdate-widgets',
                WPDATE_PLUGIN_URL . 'assets/js/wpdate-widgets.js',
                array(),
                WPDATE_VERSION,
                true
            );
            if ( function_exists( 'wp_localize_script' ) ) {
                wp_localize_script(
                    'wpdate-widgets',
                    'wpdateWidgetsCfg',
                    array(
                        'restBase' => function_exists( 'rest_url' ) ? rtrim( rest_url( 'wpdate/v1' ), '/' ) : '/wp-json/wpdate/v1',
                    )
                );
            }
        }
    }

    public function register_blocks_and_shortcodes(): void {
        if ( function_exists( 'add_shortcode' ) ) {
            add_shortcode( 'wpdate_today_card', array( $this, 'render_today_card' ) );
            add_shortcode( 'wpdate_holiday_banner', array( $this, 'render_holiday_banner' ) );
        }

        if ( ! function_exists( 'register_block_type' ) ) {
            return;
        }

        register_block_type(
            'wpdate/today-card',
            array(
                'api_version'     => 3,
                'render_callback' => array( $this, 'render_today_card' ),
                'attributes'      => array(
                    'date'         => array( 'type' => 'string', 'default' => '' ),
                    'show_almanac' => array( 'type' => 'boolean', 'default' => false ),
                    'theme'        => array( 'type' => 'string', 'default' => 'light' ),
                ),
            )
        );

        register_block_type(
            'wpdate/mini-calendar',
            array(
                'api_version'     => 3,
                'render_callback' => array( $this, 'render_mini_calendar' ),
                'attributes'      => array(
                    'year'  => array( 'type' => 'integer', 'default' => 0 ),
                    'month' => array( 'type' => 'integer', 'default' => 0 ),
                    'theme' => array( 'type' => 'string', 'default' => 'light' ),
                ),
            )
        );

        register_block_type(
            'wpdate/holiday-banner',
            array(
                'api_version'     => 3,
                'render_callback' => array( $this, 'render_holiday_banner' ),
                'attributes'      => array(
                    'mode'      => array( 'type' => 'string', 'default' => 'auto' ),
                    'lead_days' => array( 'type' => 'integer', 'default' => 7 ),
                    'theme'     => array( 'type' => 'string', 'default' => 'light' ),
                ),
            )
        );
    }

    public function register_classic_widgets(): void {
        if ( ! function_exists( 'register_widget' ) || ! class_exists( 'WPDate_Today_Widget' ) ) {
            return;
        }
        register_widget( 'WPDate_Today_Widget' );
        register_widget( 'WPDate_Calendar_Widget' );
        register_widget( 'WPDate_Banner_Widget' );
    }

    public function echo_woo_shipping_banner(): void {
        echo $this->render_holiday_banner( array( 'mode' => 'business_only', 'lead_days' => 3 ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
    }

    /**
     * Render Widget 1: Today Calendar Card (`[wpdate_today_card]`).
     *
     * @param array<string, mixed>|string $atts Attributes.
     */
    public function render_today_card( $atts = array() ): string {
        $a    = is_array( $atts ) ? $atts : array();
        $date = isset( $a['date'] ) && '' !== trim( (string) $a['date'] ) ? trim( (string) $a['date'] ) : null;
        $info = $this->calculator->get_day_info( $date );
        if ( null === $info ) {
            return '';
        }

        $this->enqueue_widget_assets();
        $show_almanac = ! empty( $a['show_almanac'] ) && '0' !== (string) $a['show_almanac'];
        $theme_cls    = $this->resolve_theme_class( isset( $a['theme'] ) ? (string) $a['theme'] : 'light' );
        $lunar        = is_array( $info['lunar'] ) ? $info['lunar'] : array();
        $lunar_line   = isset( $lunar['full_cn'] ) ? (string) $lunar['full_cn'] : '';

        $tags = array();
        if ( ! empty( $lunar['solar_term'] ) ) {
            $tags[] = (string) $lunar['solar_term'];
        }
        if ( '' !== $info['holiday_name'] ) {
            $tags[] = (string) $info['holiday_name'];
        } elseif ( ! empty( $lunar['festival'] ) ) {
            $tags[] = (string) $lunar['festival'];
        }

        $show_badge = 'lunar_only' !== $info['holiday_schedule_status'] && 'pending_announcement' !== $info['holiday_schedule_status'];
        $status_txt = '';
        if ( $show_badge ) {
            $status_txt = $info['is_workday']
                ? ( $info['is_workday_override'] ? WPDate_I18n::text( '调休补班' ) : WPDate_I18n::text( '工作日' ) )
                : ( $info['is_holiday'] ? WPDate_I18n::text( '法定休假' ) : WPDate_I18n::text( '周末休息' ) );
        }

        $almanac_html = '';
        if ( $show_almanac ) {
            $alm = $this->lookup_day_almanac( (int) $info['year'], (int) $info['month'], $info['date'] );
            if ( null !== $alm ) {
                $yi = ! empty( $alm['yi'] ) ? implode( ' · ', array_slice( $alm['yi'], 0, 5 ) ) : '诸事不宜';
                $ji = ! empty( $alm['ji'] ) ? implode( ' · ', array_slice( $alm['ji'], 0, 5 ) ) : '诸事勿取';
                $almanac_html  = '<div class="wpdate-almanac-rows">';
                $almanac_html .= '<div class="wpdate-alm-row"><span class="wpdate-alm-tag is-yi">' . $this->esc( WPDate_I18n::text( '宜' ) ) . '</span><span>' . $this->esc( $yi ) . '</span></div>';
                $almanac_html .= '<div class="wpdate-alm-row"><span class="wpdate-alm-tag is-ji">' . $this->esc( WPDate_I18n::text( '忌' ) ) . '</span><span>' . $this->esc( $ji ) . '</span></div>';
                $almanac_html .= '</div>';
            }
        }

        $live_attr = null === $date ? ' data-wpdate-live="today"' : '';
        $html      = '<div class="wpdate-widget-root wpdate-today-card ' . $theme_cls . '"' . $live_attr . ' data-rendered-date="' . $this->esc( $info['date'] ) . '">';
        $html     .= '<div class="wpdate-card-top">';
        $html     .= '<span class="wpdate-card-ym">' . $this->esc( sprintf( '%04d-%02d', $info['year'], $info['month'] ) ) . ' · ' . $this->esc( $info['weekday_cn'] ) . '</span>';
        if ( '' !== $status_txt ) {
            $pill_cls = $info['is_workday'] ? 'wpdate-badge-work' : 'wpdate-badge-off';
            $html    .= '<span class="wpdate-badge ' . $pill_cls . '" data-wpdate-field="status">' . $this->esc( $status_txt ) . '</span>';
        }
        $html .= '</div>';
        $html .= '<div class="wpdate-card-main">';
        $html .= '<span class="wpdate-big-day" data-wpdate-field="day">' . (int) $info['day'] . '</span>';
        $html .= '<div class="wpdate-card-lunar-meta">';
        $html .= '<div class="wpdate-lunar-primary" data-wpdate-field="lunar">' . $this->esc( WPDate_I18n::text( '农历' ) . ' ' . $lunar_line ) . '</div>';
        if ( ! empty( $tags ) ) {
            $html .= '<div class="wpdate-lunar-tags" data-wpdate-field="tags">' . $this->esc( implode( ' · ', array_unique( $tags ) ) ) . '</div>';
        }
        $html .= '</div></div>';
        $html .= $almanac_html . '</div>';
        return $html;
    }

    /**
     * Render Widget 2: Interactive Mini Month Calendar (zero SEO crawler URL pollution).
     *
     * @param array<string, mixed>|string $atts Attributes.
     */
    public function render_mini_calendar( $atts = array() ): string {
        $a   = is_array( $atts ) ? $atts : array();
        $tz  = new DateTimeZone( 'Asia/Shanghai' );
        $now = new DateTimeImmutable( 'now', $tz );
        $yr  = ! empty( $a['year'] ) ? (int) $a['year'] : (int) $now->format( 'Y' );
        $mo  = ! empty( $a['month'] ) ? (int) $a['month'] : (int) $now->format( 'n' );

        $grid = $this->calculator->get_month_grid( $yr, $mo );
        if ( null === $grid ) {
            return '';
        }

        $this->enqueue_widget_assets();
        $theme_cls = $this->resolve_theme_class( isset( $a['theme'] ) ? (string) $a['theme'] : 'light' );
        $today_ymd = $now->format( 'Y-m-d' );
        $headers   = array( '一', '二', '三', '四', '五', '六', '日' );

        $html  = '<div class="wpdate-widget-root wpdate-month-card ' . $theme_cls . '" data-wpdate-calendar="1" data-year="' . $yr . '" data-month="' . $mo . '">';
        $html .= '<div class="wpdate-month-toolbar">';
        $html .= '<span class="wpdate-month-head" data-wpdate-cal-title>' . $this->esc( sprintf( '%04d 年 %02d 月', $yr, $mo ) ) . '</span>';
        $html .= '<div class="wpdate-month-nav">';
        $html .= '<button type="button" class="wpdate-nav-btn" data-wpdate-nav="prev" aria-label="' . $this->esc( WPDate_I18n::text( '上个月' ) ) . '">&lsaquo;</button>';
        $html .= '<button type="button" class="wpdate-nav-btn" data-wpdate-nav="today" aria-label="' . $this->esc( WPDate_I18n::text( '回到今天' ) ) . '">今</button>';
        $html .= '<button type="button" class="wpdate-nav-btn" data-wpdate-nav="next" aria-label="' . $this->esc( WPDate_I18n::text( '下个月' ) ) . '">&rsaquo;</button>';
        $html .= '</div></div>';

        $html .= '<table class="wpdate-month-table" role="grid"><thead><tr>';
        foreach ( $headers as $h ) {
            $html .= '<th scope="col">' . $h . '</th>';
        }
        $html .= '</tr></thead><tbody data-wpdate-cal-body><tr>';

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
            $lunar    = $d['lunar'];
            $sub      = $d['holiday_name'] ?: ( is_array( $lunar ) ? ( $lunar['solar_term'] ?: ( $lunar['festival'] ?: ( 1 === $lunar['day'] ? $lunar['month_cn'] : $lunar['day_cn'] ) ) ) : '' );
            $is_today = ( $d['date'] === $today_ymd );
            $cls      = 'wpdate-cell'
                . ( $d['is_holiday'] ? ' is-off' : ( $d['is_workday_override'] ? ' is-work' : '' ) )
                . ( $is_today ? ' is-today' : '' );
            $aria     = $is_today ? ' aria-current="date"' : '';
            $show_tag = ( '' !== $d['badge'] && 'lunar_only' !== $d['holiday_schedule_status'] && 'pending_announcement' !== $d['holiday_schedule_status'] );
            $badge    = $show_tag ? '<em class="wpdate-mini-tag">' . $this->esc( $d['badge'] ) . '</em>' : '';
            $html    .= '<td class="' . $cls . '"' . $aria . '><span class="wpdate-solar-num">' . (int) $d['day'] . $badge . '</span><span class="wpdate-lunar-sub">' . $this->esc( $sub ) . '</span></td>';
            $col++;
        }
        while ( $col <= 7 ) {
            $html .= '<td class="wpdate-cell-empty"></td>';
            $col++;
        }
        $html .= '</tr></tbody></table></div>';
        return $html;
    }

    /**
     * Render Widget 3: Holiday Countdown & Store Business Status Banner (`[wpdate_holiday_banner]`).
     *
     * @param array<string, mixed>|string $atts Attributes.
     */
    public function render_holiday_banner( $atts = array() ): string {
        $a         = is_array( $atts ) ? $atts : array();
        $mode      = isset( $a['mode'] ) ? (string) $a['mode'] : 'auto';
        $lead_days = isset( $a['lead_days'] ) ? max( 1, min( 60, (int) $a['lead_days'] ) ) : 7;
        $ref_date  = isset( $a['date'] ) && '' !== trim( (string) $a['date'] ) ? trim( (string) $a['date'] ) : null;

        $today = $this->calculator->get_day_info( $ref_date );
        if ( null === $today ) {
            return '';
        }

        $theme_cls = $this->resolve_theme_class( isset( $a['theme'] ) ? (string) $a['theme'] : 'light' );

        if ( $today['is_holiday'] ) {
            $resume = $this->calculator->next_workday( $today['date'], 1 );
            $this->enqueue_widget_assets();
            $msg = sprintf(
                '%s假期服务提示：当前处于假期休息时段，预计 %s 恢复正常处理与发货。',
                $today['holiday_name'] ?: '法定节假日',
                $resume ?: '节后首个工作日'
            );
            return '<div class="wpdate-widget-root wpdate-banner is-holiday ' . $theme_cls . '" data-rendered-date="' . $this->esc( $today['date'] ) . '">'
                . '<span class="wpdate-banner-dot"></span><span class="wpdate-banner-text">' . $this->esc( $msg ) . '</span></div>';
        }

        $upcoming = $this->find_upcoming_holiday( $today['date'], 90 );
        if ( null === $upcoming ) {
            return '';
        }

        if ( 'business_only' === $mode && $upcoming['days_until'] > $lead_days ) {
            return '';
        }

        $this->enqueue_widget_assets();
        if ( $upcoming['days_until'] <= $lead_days && 'countdown' !== $mode ) {
            $msg = sprintf(
                '%s服务预告：距离 %s 假期还有 %d 天（%s 起放假 %d 天，%s 恢复正常工作日）。',
                $upcoming['name'],
                $upcoming['name'],
                $upcoming['days_until'],
                $upcoming['start_date'],
                $upcoming['duration_days'],
                $upcoming['resume_workday']
            );
        } else {
            $msg = sprintf(
                '%s %s 假期%s %d 天 · %s 起休假 %d 天',
                WPDate_I18n::text( '距离' ),
                $upcoming['name'],
                WPDate_I18n::text( '还有' ),
                $upcoming['days_until'],
                $upcoming['start_date'],
                $upcoming['duration_days']
            );
        }

        return '<div class="wpdate-widget-root wpdate-banner ' . $theme_cls . '" data-rendered-date="' . $this->esc( $today['date'] ) . '">'
            . '<span class="wpdate-banner-dot"></span><span class="wpdate-banner-text">' . $this->esc( $msg ) . '</span></div>';
    }

    /**
     * Scan forward up to $max_days to locate the next contiguous holiday block.
     *
     * @return array<string, mixed>|null
     */
    public function find_upcoming_holiday( string $from_ymd, int $max_days = 90 ): ?array {
        $tz  = new DateTimeZone( 'Asia/Shanghai' );
        $cur = new DateTimeImmutable( $from_ymd . ' 12:00:00', $tz );

        for ( $i = 1; $i <= $max_days; $i++ ) {
            $cur  = $cur->modify( '+1 day' );
            $d    = $cur->format( 'Y-m-d' );
            $info = $this->calculator->get_day_info( $d );
            if ( null !== $info && $info['is_holiday'] ) {
                $duration = 1;
                $scan     = $cur;
                for ( $j = 1; $j <= 20; $j++ ) {
                    $scan = $scan->modify( '+1 day' );
                    $next = $this->calculator->get_day_info( $scan->format( 'Y-m-d' ) );
                    if ( null !== $next && ( $next['is_holiday'] || ( $next['is_off_day'] && $next['holiday_name'] === $info['holiday_name'] ) ) ) {
                        $duration++;
                    } else {
                        break;
                    }
                }
                return array(
                    'name'           => $info['holiday_name'] ?: '节假日',
                    'start_date'     => $d,
                    'days_until'     => $i,
                    'duration_days'  => $duration,
                    'resume_workday' => (string) $this->calculator->next_workday( $d, 1 ),
                );
            }
        }
        return null;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function lookup_day_almanac( int $year, int $month, string $ymd ): ?array {
        $res = $this->sync->fetch_month_almanac( $year, $month );
        if ( empty( $res['ok'] ) || empty( $res['data']['days'] ) || ! is_array( $res['data']['days'] ) ) {
            return null;
        }
        foreach ( $res['data']['days'] as $day ) {
            if ( isset( $day['date'] ) && $day['date'] === $ymd && isset( $day['almanac'] ) && is_array( $day['almanac'] ) ) {
                return $day['almanac'];
            }
        }
        return null;
    }

    private function resolve_theme_class( string $theme ): string {
        if ( 'dark' === $theme ) {
            return 'wpdate-theme-dark';
        }
        if ( 'transparent' === $theme || 'auto' === $theme ) {
            return 'wpdate-theme-auto';
        }
        return 'wpdate-theme-light';
    }

    private function enqueue_widget_assets(): void {
        if ( $this->assets_enqueued ) {
            return;
        }
        if ( function_exists( 'wp_enqueue_style' ) ) {
            wp_enqueue_style( 'wpdate-front' );
        }
        if ( function_exists( 'wp_enqueue_script' ) ) {
            wp_enqueue_script( 'wpdate-widgets' );
        }
        $this->assets_enqueued = true;
    }

    private function esc( string $text ): string {
        return function_exists( 'esc_html' ) ? esc_html( $text ) : htmlspecialchars( $text, ENT_QUOTES, 'UTF-8' );
    }
}
