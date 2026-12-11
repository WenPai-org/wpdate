<?php
/**
 * WPDate Main Orchestrator & v1.x Backward-Compatible Facade (`WPDate_Lunar_Calendar`).
 *
 * Wires `WPDate_Frontend`, `WPDate_Widgets`, `WPDate_REST_Controller`, and `WPDate_Admin`,
 * while preserving `WPDate_Lunar_Calendar::get_instance()` and `get_lunar_date($date)`.
 *
 * @package WPDate
 */

if ( ! defined( 'ABSPATH' ) && ! defined( 'WPDATE_CLI_TEST' ) ) {
    exit;
}

class WPDate_Lunar_Calendar {

    /** @var WPDate_Lunar_Calendar|null */
    private static $instance = null;

    /** @var WPDate_Frontend */
    private $frontend;

    /** @var WPDate_Widgets */
    private $widgets;

    /** @var WPDate_REST_Controller */
    private $rest;

    /** @var WPDate_Admin */
    private $admin;

    public static function get_instance(): self {
        if ( null === self::$instance ) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    private function __construct() {
        $services       = wpdate_services();
        $this->frontend = new WPDate_Frontend( $services['calculator'] );
        $this->widgets  = new WPDate_Widgets( $services['calculator'], $services['sync'] );
        $this->rest     = new WPDate_REST_Controller( $services['calculator'] );
        $this->admin    = new WPDate_Admin( $services['sync'], $this->frontend );

        $this->frontend->register_hooks();
        $this->widgets->register_hooks();
        $this->rest->register_hooks();
        $this->admin->register_hooks();
    }

    public function get_frontend(): WPDate_Frontend {
        return $this->frontend;
    }

    public function get_widgets(): WPDate_Widgets {
        return $this->widgets;
    }

    public function get_rest(): WPDate_REST_Controller {
        return $this->rest;
    }

    public function get_admin(): WPDate_Admin {
        return $this->admin;
    }

    /**
     * Backward-compatible v1.0 helper: returns formatted Chinese lunar date string.
     */
    public function get_lunar_date( string $solar_date ): string {
        $ymd = WPDate_Calculator::normalize_ymd( $solar_date );
        if ( null === $ymd ) {
            return '';
        }
        $info = wpdate_get_day_info( $ymd );
        if ( null === $info || empty( $info['lunar'] ) ) {
            return '';
        }
        $lunar = $info['lunar'];
        $parts = array( $lunar['full_cn'] );
        if ( '' !== $lunar['festival'] ) {
            $parts[] = $lunar['festival'];
        }
        if ( '' !== $lunar['solar_term'] ) {
            $parts[] = $lunar['solar_term'];
        }
        return implode( ' ', $parts );
    }
}
