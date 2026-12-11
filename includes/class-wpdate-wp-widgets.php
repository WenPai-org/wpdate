<?php
/**
 * WPDate Classic WordPress Sidebar Widgets (`WP_Widget` Adapters).
 *
 * Wraps `WPDate_Widgets` renderers for classic non-block WordPress themes.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

if ( class_exists( 'WP_Widget' ) ) {

    class WPDate_Today_Widget extends WP_Widget {

        public function __construct() {
            parent::__construct(
                'wpdate_today_widget',
                '文派日历 · 今日日历卡片',
                array( 'description' => '展示今日公历、农历干支、节气与法定休班状态。' )
            );
        }

        public function widget( $args, $instance ): void {
            echo isset( $args['before_widget'] ) ? $args['before_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            $widgets = WPDate_Lunar_Calendar::get_instance()->get_widgets();
            echo $widgets->render_today_card(
                array(
                    'show_almanac' => ! empty( $instance['show_almanac'] ),
                    'theme'        => isset( $instance['theme'] ) ? (string) $instance['theme'] : 'light',
                )
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo isset( $args['after_widget'] ) ? $args['after_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    class WPDate_Calendar_Widget extends WP_Widget {

        public function __construct() {
            parent::__construct(
                'wpdate_calendar_widget',
                '文派日历 · 紧凑迷你月历',
                array( 'description' => '展示支持无刷新翻月的紧凑公农历与休班月历。' )
            );
        }

        public function widget( $args, $instance ): void {
            echo isset( $args['before_widget'] ) ? $args['before_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            $widgets = WPDate_Lunar_Calendar::get_instance()->get_widgets();
            echo $widgets->render_mini_calendar(
                array(
                    'theme' => isset( $instance['theme'] ) ? (string) $instance['theme'] : 'light',
                )
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo isset( $args['after_widget'] ) ? $args['after_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }

    class WPDate_Banner_Widget extends WP_Widget {

        public function __construct() {
            parent::__construct(
                'wpdate_banner_widget',
                '文派日历 · 假期倒计时与营业提示',
                array( 'description' => '展示下一个法定节假日倒计时或假期停发/恢复营业提示。' )
            );
        }

        public function widget( $args, $instance ): void {
            echo isset( $args['before_widget'] ) ? $args['before_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            $widgets = WPDate_Lunar_Calendar::get_instance()->get_widgets();
            echo $widgets->render_holiday_banner(
                array(
                    'mode'      => isset( $instance['mode'] ) ? (string) $instance['mode'] : 'auto',
                    'lead_days' => isset( $instance['lead_days'] ) ? (int) $instance['lead_days'] : 7,
                    'theme'     => isset( $instance['theme'] ) ? (string) $instance['theme'] : 'light',
                )
            ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
            echo isset( $args['after_widget'] ) ? $args['after_widget'] : ''; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
    }
}
