<?php
/**
 * Admin — Menus, Pages, Assets
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAEC_Admin {

    public function __construct() {
        add_action( 'admin_menu', array( $this, 'register_menus' ) );
        add_action( 'admin_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function register_menus() {
        add_menu_page( 'AI Editorial', 'AI Editorial', 'edit_posts', 'waec-calendar', array( $this, 'render_calendar' ), 'dashicons-calendar-alt', 34 );
        add_submenu_page( 'waec-calendar', 'Calendar', 'Calendar', 'edit_posts', 'waec-calendar', array( $this, 'render_calendar' ) );
        add_submenu_page( 'waec-calendar', 'Content Gaps', 'Content Gaps', 'edit_posts', 'waec-gaps', array( $this, 'render_gaps' ) );
        add_submenu_page( 'waec-calendar', 'Settings', 'Settings', 'manage_options', 'waec-settings', array( $this, 'render_settings' ) );
    }

    public function enqueue_assets( $hook ) {
        if ( strpos( $hook, 'waec' ) === false ) return;

        // FullCalendar CDN
        wp_enqueue_style( 'fullcalendar-css', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css', array(), '6.1.15' );
        wp_enqueue_script( 'fullcalendar-js', 'https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js', array(), '6.1.15', true );

        wp_enqueue_style( 'waec-admin-css', WAEC_PLUGIN_URL . 'admin/css/admin-style.css', array(), WAEC_VERSION );
        wp_enqueue_script( 'waec-admin-js', WAEC_PLUGIN_URL . 'admin/js/admin-script.js', array( 'jquery', 'fullcalendar-js' ), WAEC_VERSION, true );

        wp_localize_script( 'waec-admin-js', 'waec_ajax', array(
            'ajax_url'  => admin_url( 'admin-ajax.php' ),
            'nonce'     => wp_create_nonce( 'waec_nonce' ),
            'new_post'  => admin_url( 'post-new.php' ),
        ) );
    }

    public function render_calendar() { include WAEC_PLUGIN_DIR . 'admin/views/calendar-page.php'; }
    public function render_gaps()     { include WAEC_PLUGIN_DIR . 'admin/views/gap-analysis.php'; }
    public function render_settings() { include WAEC_PLUGIN_DIR . 'admin/views/settings-page.php'; }
}