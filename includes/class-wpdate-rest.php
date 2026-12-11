<?php
/**
 * WPDate WordPress REST API Controller (/wp-json/wpdate/v1/*).
 *
 * Exposes public read-only endpoints for WordPress multisites & external clients:
 * - GET /wp-json/wpdate/v1/day(?date=YYYY-MM-DD) & /day/{YYYY-MM-DD}
 * - GET /wp-json/wpdate/v1/workdays (range summary, next workday offset, work-hours math)
 * - GET /wp-json/wpdate/v1/workdays/check & /workdays/next
 * - GET /wp-json/wpdate/v1/year/{year}
 * - GET /wp-json/wpdate/v1/month/{year}/{month}
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_REST_Controller {

    const NAMESPACE = 'wpdate/v1';

    /** @var WPDate_Calculator */
    private $calculator;

    public function __construct( WPDate_Calculator $calculator ) {
        $this->calculator = $calculator;
    }

    public function register_hooks(): void {
        if ( function_exists( 'add_action' ) ) {
            add_action( 'rest_api_init', array( $this, 'register_routes' ) );
        }
    }

    public function register_routes(): void {
        if ( ! function_exists( 'register_rest_route' ) ) {
            return;
        }

        register_rest_route(
            self::NAMESPACE,
            '/day',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_get_day' ),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            self::NAMESPACE,
            '/day/(?P<date>\d{4}-\d{2}-\d{2})',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_get_day' ),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            self::NAMESPACE,
            '/workdays',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_get_workdays' ),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            self::NAMESPACE,
            '/workdays/check',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_check_workday' ),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            self::NAMESPACE,
            '/workdays/next',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_next_workday' ),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            self::NAMESPACE,
            '/year/(?P<year>\d{4})',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_get_year' ),
                'permission_callback' => '__return_true',
            )
        );

        register_rest_route(
            self::NAMESPACE,
            '/month/(?P<year>\d{4})/(?P<month>\d{1,2})',
            array(
                'methods'             => 'GET',
                'callback'            => array( $this, 'handle_get_month' ),
                'permission_callback' => '__return_true',
            )
        );
    }

    /**
     * GET /wpdate/v1/day(?date=YYYY-MM-DD) or /day/{date}
     *
     * @param mixed $request WP_REST_Request or array of params.
     * @return mixed WP_REST_Response|WP_Error|array
     */
    public function handle_get_day( $request ) {
        $date = $this->param( $request, 'date' );
        $info = $this->calculator->get_day_info( null !== $date ? (string) $date : null );
        if ( null === $info ) {
            return $this->error_response( 'wpdate_invalid_date', '无效的日期参数，请使用 YYYY-MM-DD 格式。', 400 );
        }
        return $this->json_response( $info, 3600 );
    }

    /**
     * GET /wpdate/v1/workdays
     *
     * Supports four query modes:
     * 1. Range summary: ?start=YYYY-MM-DD&end=YYYY-MM-DD
     * 2. Add work hours: ?start_datetime=YYYY-MM-DD HH:MM:SS&add_hours=2(&work_start=09:30&work_end=17:30)
     * 3. Diff work hours: ?start_datetime=...&end_datetime=...
     * 4. Single/Offset query: ?date=YYYY-MM-DD(&offset=1)
     *
     * @param mixed $request WP_REST_Request or array of params.
     * @return mixed
     */
    public function handle_get_workdays( $request ) {
        $schedule   = array();
        $work_start = $this->param( $request, 'work_start' );
        $work_end   = $this->param( $request, 'work_end' );
        if ( null !== $work_start && '' !== $work_start ) {
            $schedule['start'] = (string) $work_start;
        }
        if ( null !== $work_end && '' !== $work_end ) {
            $schedule['end'] = (string) $work_end;
        }

        $start_dt = $this->param( $request, 'start_datetime' );
        $end_dt   = $this->param( $request, 'end_datetime' );
        $add_hrs  = $this->param( $request, 'add_hours' );

        if ( null !== $start_dt && '' !== $start_dt && null !== $add_hrs && '' !== (string) $add_hrs ) {
            if ( ! is_numeric( $add_hrs ) ) {
                return $this->error_response( 'wpdate_invalid_hours', 'add_hours 必须为数字。', 400 );
            }
            $hours  = (float) $add_hrs;
            $target = $this->calculator->add_work_hours( (string) $start_dt, $hours, $schedule );
            if ( null === $target ) {
                return $this->error_response( 'wpdate_invalid_work_hours_query', '无法计算工作时长，请检查起止时间或工作时段格式。', 400 );
            }
            return $this->json_response(
                array(
                    'mode'            => 'add_work_hours',
                    'timezone'        => 'Asia/Shanghai',
                    'start_datetime'  => (string) $start_dt,
                    'added_hours'     => $hours,
                    'target_datetime' => $target,
                ),
                1800
            );
        }

        if ( null !== $start_dt && '' !== $start_dt && null !== $end_dt && '' !== $end_dt ) {
            $elapsed = $this->calculator->diff_work_hours( (string) $start_dt, (string) $end_dt, $schedule );
            if ( null === $elapsed ) {
                return $this->error_response( 'wpdate_invalid_work_diff_query', '无法计算区间工作时长，请检查时间格式。', 400 );
            }
            return $this->json_response(
                array(
                    'mode'           => 'diff_work_hours',
                    'timezone'       => 'Asia/Shanghai',
                    'start_datetime' => (string) $start_dt,
                    'end_datetime'   => (string) $end_dt,
                    'work_hours'     => $elapsed,
                    'work_seconds'   => (int) round( $elapsed * 3600 ),
                ),
                1800
            );
        }

        $start = $this->param( $request, 'start' );
        $end   = $this->param( $request, 'end' );
        if ( null !== $start && '' !== $start && null !== $end && '' !== $end ) {
            $summary = $this->calculator->get_workdays_summary( (string) $start, (string) $end );
            if ( null === $summary ) {
                return $this->error_response( 'wpdate_invalid_date_range', '无效的起止日期区间（需满足 start <= end 且跨度不超过 10 年）。', 400 );
            }
            $summary['mode'] = 'range';
            return $this->json_response( $summary, 3600 );
        }

        $date       = $this->param( $request, 'date' );
        $raw_offset = $this->param( $request, 'offset' );
        $offset     = ( null !== $raw_offset && '' !== (string) $raw_offset ) ? (int) $raw_offset : 1;

        $info = $this->calculator->get_day_info( null !== $date ? (string) $date : null );
        if ( null === $info ) {
            return $this->error_response( 'wpdate_invalid_date', '无效的日期参数，请使用 YYYY-MM-DD 格式。', 400 );
        }
        $next = $this->calculator->next_workday( $info['date'], $offset );

        return $this->json_response(
            array(
                'mode'                => 'single',
                'date'                => $info['date'],
                'is_workday'          => $info['is_workday'],
                'is_holiday'          => $info['is_holiday'],
                'is_workday_override' => $info['is_workday_override'],
                'day_type'            => $info['day_type'],
                'holiday_name'        => $info['holiday_name'],
                'offset'              => $offset,
                'next_workday'        => $next,
                'data_source'         => $info['data_source'],
            ),
            3600
        );
    }

    public function handle_check_workday( $request ) {
        $date = $this->param( $request, 'date' );
        $info = $this->calculator->get_day_info( null !== $date ? (string) $date : null );
        if ( null === $info ) {
            return $this->error_response( 'wpdate_invalid_date', '无效的日期参数，请使用 YYYY-MM-DD 格式。', 400 );
        }
        return $this->json_response(
            array(
                'date'                => $info['date'],
                'is_workday'          => $info['is_workday'],
                'is_holiday'          => $info['is_holiday'],
                'is_workday_override' => $info['is_workday_override'],
                'day_type'            => $info['day_type'],
                'holiday_name'        => $info['holiday_name'],
                'data_source'         => $info['data_source'],
            ),
            3600
        );
    }

    public function handle_next_workday( $request ) {
        $date       = $this->param( $request, 'date' );
        $raw_offset = $this->param( $request, 'offset' );
        $offset     = ( null !== $raw_offset && '' !== (string) $raw_offset ) ? (int) $raw_offset : 1;
        $ymd        = WPDate_Calculator::normalize_ymd( null !== $date ? (string) $date : null );
        if ( null === $ymd ) {
            return $this->error_response( 'wpdate_invalid_date', '无效的日期参数，请使用 YYYY-MM-DD 格式。', 400 );
        }
        $next = $this->calculator->next_workday( $ymd, $offset );
        if ( null === $next ) {
            return $this->error_response( 'wpdate_offset_out_of_range', '超出可计算工作日跨度上限。', 400 );
        }
        return $this->json_response(
            array(
                'date'         => $ymd,
                'offset'       => $offset,
                'next_workday' => $next,
            ),
            3600
        );
    }

    /**
     * GET /wpdate/v1/year/{year}
     */
    public function handle_get_year( $request ) {
        $year = (int) $this->param( $request, 'year' );
        if ( $year < 1901 || $year > 2100 ) {
            return $this->error_response( 'wpdate_invalid_year', '年份需在 1901 至 2100 之间。', 400 );
        }
        $data    = $this->calculator->get_store()->get_year_data( $year );
        $off_cnt = 0;
        $wrk_cnt = 0;
        foreach ( $data['days'] as $d ) {
            if ( ! empty( $d['is_off_day'] ) ) {
                $off_cnt++;
            } else {
                $wrk_cnt++;
            }
        }
        $data['summary'] = array(
            'total_records'      => count( $data['days'] ),
            'statutory_off_days' => $off_cnt,
            'makeup_workdays'    => $wrk_cnt,
        );
        return $this->json_response( $data, 86400 );
    }

    /**
     * GET /wpdate/v1/month/{year}/{month}
     */
    public function handle_get_month( $request ) {
        $year  = (int) $this->param( $request, 'year' );
        $month = (int) $this->param( $request, 'month' );
        $grid  = $this->calculator->get_month_grid( $year, $month );
        if ( null === $grid ) {
            return $this->error_response( 'wpdate_invalid_month', '无效的年月参数。', 400 );
        }
        return $this->json_response( $grid, 3600 );
    }

    private function param( $request, string $key ) {
        if ( is_object( $request ) && method_exists( $request, 'get_param' ) ) {
            return $request->get_param( $key );
        }
        if ( is_array( $request ) && array_key_exists( $key, $request ) ) {
            return $request[ $key ];
        }
        return null;
    }

    private function json_response( array $payload, int $max_age = 3600 ) {
        if ( class_exists( 'WP_REST_Response' ) ) {
            $resp = new WP_REST_Response( $payload, 200 );
            $resp->header( 'Cache-Control', 'public, max-age=' . $max_age );
            return $resp;
        }
        return array(
            'status' => 200,
            'data'   => $payload,
        );
    }

    private function error_response( string $code, string $message, int $status = 400 ) {
        if ( class_exists( 'WP_Error' ) ) {
            return new WP_Error( $code, $message, array( 'status' => $status ) );
        }
        return array(
            'status'  => $status,
            'code'    => $code,
            'message' => $message,
        );
    }
}
