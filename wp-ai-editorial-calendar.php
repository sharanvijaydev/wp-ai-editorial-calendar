<?php
/**
 * Plugin Name: AI Editorial Calendar & Content Gap Finder
 * Plugin URI:  https://github.com/sharanvijaydev/wp-ai-editorial-calendar
 * Description: Visual editorial calendar with AI-powered content gap analysis. See all posts on a calendar, discover missing topics, get AI topic suggestions & create drafts in one click. Multi-AI provider support.
 * Version:     1.0.0
 * Author:      Sharanvijay
 * Author URI:  https://thozhilnutpamtech.com
 * License:     GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: wp-ai-editorial
 * Requires at least: 5.8
 * Requires PHP: 7.4
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

define( 'WAEC_VERSION', '1.0.0' );
define( 'WAEC_PLUGIN_DIR', plugin_dir_path( __FILE__ ) );
define( 'WAEC_PLUGIN_URL', plugin_dir_url( __FILE__ ) );
define( 'WAEC_PLUGIN_BASENAME', plugin_basename( __FILE__ ) );

require_once WAEC_PLUGIN_DIR . 'includes/class-ai-provider.php';
require_once WAEC_PLUGIN_DIR . 'includes/class-content-analyzer.php';
require_once WAEC_PLUGIN_DIR . 'includes/class-admin.php';
require_once WAEC_PLUGIN_DIR . 'includes/class-ajax-handler.php';

function waec_init() {
    new WAEC_Admin();
    new WAEC_Ajax_Handler();
}
add_action( 'plugins_loaded', 'waec_init' );

/**
 * Activation — defaults
 */
register_activation_hook( __FILE__, function () {
    $defaults = array(
        'ai_provider'   => 'gemini',
        'post_types'    => array( 'post' ),
        'site_niche'    => '',
        'target_audience' => '',
        'content_goals' => '',
        'openai'        => array( 'api_key' => '', 'model' => 'gpt-4o-mini' ),
        'gemini'        => array( 'api_key' => '', 'model' => 'gemini-2.0-flash' ),
        'claude'        => array( 'api_key' => '', 'model' => 'claude-3-5-haiku-20241022' ),
        'openrouter'    => array( 'api_key' => '', 'model' => 'meta-llama/llama-3.3-70b-instruct:free' ),
        'ollama'        => array( 'url' => 'http://localhost:11434', 'model' => 'llama3.3' ),
    );
    add_option( 'waec_settings', $defaults );
});

/**
 * Deactivation
 */
register_deactivation_hook( __FILE__, function () {
    delete_transient( 'waec_content_clusters' );
    delete_transient( 'waec_gap_analysis' );
    delete_transient( 'waec_publishing_stats' );
});

/**
 * Clear cache when posts change
 */
add_action( 'save_post', function ( $post_id ) {
    if ( wp_is_post_revision( $post_id ) ) return;
    delete_transient( 'waec_content_clusters' );
    delete_transient( 'waec_publishing_stats' );
});

/**
 * Settings link on plugins page
 */
add_filter( 'plugin_action_links_' . WAEC_PLUGIN_BASENAME, function ( $links ) {
    array_unshift( $links, '<a href="' . admin_url( 'admin.php?page=waec-settings' ) . '">Settings</a>' );
    return $links;
});