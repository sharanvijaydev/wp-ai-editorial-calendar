<?php
/**
 * AJAX Handler
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAEC_Ajax_Handler {

    public function __construct() {
        add_action( 'wp_ajax_waec_get_events', array( $this, 'handle_get_events' ) );
        add_action( 'wp_ajax_waec_reschedule', array( $this, 'handle_reschedule' ) );
        add_action( 'wp_ajax_waec_get_stats', array( $this, 'handle_get_stats' ) );
        add_action( 'wp_ajax_waec_analyze_gaps', array( $this, 'handle_analyze_gaps' ) );
        add_action( 'wp_ajax_waec_suggest_topics', array( $this, 'handle_suggest_topics' ) );
        add_action( 'wp_ajax_waec_create_draft', array( $this, 'handle_create_draft' ) );
        add_action( 'wp_ajax_waec_save_settings', array( $this, 'handle_save_settings' ) );
        add_action( 'wp_ajax_waec_test_connection', array( $this, 'handle_test_connection' ) );
    }

    public function handle_get_events() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized.' );

        $start = isset( $_POST['start'] ) ? sanitize_text_field( wp_unslash( $_POST['start'] ) ) : date( 'Y-m-01' );
        $end   = isset( $_POST['end'] ) ? sanitize_text_field( wp_unslash( $_POST['end'] ) ) : date( 'Y-m-t' );

        $events = WAEC_Content_Analyzer::get_calendar_events( $start, $end );
        wp_send_json_success( $events );
    }

    public function handle_reschedule() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized.' );

        $post_id  = isset( $_POST['post_id'] ) ? intval( $_POST['post_id'] ) : 0;
        $new_date = isset( $_POST['new_date'] ) ? sanitize_text_field( wp_unslash( $_POST['new_date'] ) ) : '';

        if ( ! $post_id || empty( $new_date ) ) wp_send_json_error( 'Missing data.' );

        $result = WAEC_Content_Analyzer::reschedule_post( $post_id, $new_date );
        if ( is_wp_error( $result ) ) wp_send_json_error( $result->get_error_message() );

        wp_send_json_success( 'Post rescheduled.' );
    }

    public function handle_get_stats() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized.' );

        $stats = WAEC_Content_Analyzer::get_publishing_stats();
        wp_send_json_success( $stats );
    }

    public function handle_analyze_gaps() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized.' );

        $content  = WAEC_Content_Analyzer::get_content_summary();
        $settings = get_option( 'waec_settings', array() );

        $niche    = $settings['site_niche'] ?? '';
        $audience = $settings['target_audience'] ?? '';
        $goals    = $settings['content_goals'] ?? '';

        $prompt = "You are a content strategy expert. Analyze this website's existing content and identify GAPS — topics the site SHOULD cover but hasn't yet.

SITE INFO:
" . ( ! empty( $niche ) ? "Niche: {$niche}\n" : '' )
  . ( ! empty( $audience ) ? "Target Audience: {$audience}\n" : '' )
  . ( ! empty( $goals ) ? "Content Goals: {$goals}\n" : '' ) . "
Total Published Posts: {$content['total']}

EXISTING CONTENT (most recent 200):
{$content['content_text']}

EXISTING CATEGORIES & POST COUNTS:
";
        foreach ( $content['categories'] as $cat => $count ) {
            $prompt .= "  - {$cat}: {$count} posts\n";
        }

        $prompt .= "
TASK: Identify content gaps and opportunities.

RESPOND WITH ONLY A JSON OBJECT:
{
  \"gaps\": [
    {
      \"topic\": \"Topic area that is missing or underserved\",
      \"reason\": \"Why this gap matters for SEO and audience\",
      \"priority\": \"high\",
      \"suggested_category\": \"Best category for this content\",
      \"suggested_posts\": [
        {
          \"title\": \"Specific post title\",
          \"outline\": \"1. Heading 1\\n2. Heading 2\\n3. Heading 3\",
          \"target_keyword\": \"primary keyword to target\"
        }
      ]
    }
  ],
  \"observations\": [
    \"Observation about publishing frequency\",
    \"Observation about category imbalance\",
    \"Observation about content depth\"
  ],
  \"strengths\": [
    \"What the site does well\"
  ]
}

RULES:
- Identify 4-6 content gaps
- Each gap should have 2-3 suggested post titles
- priority: \"high\", \"medium\", or \"low\"
- Outlines should have 4-6 numbered headings
- Consider seasonality and evergreen content
- Focus on topics the target audience would search for
- Do NOT suggest topics already well-covered";

        $ai       = new WAEC_AI_Provider();
        $response = $ai->send_prompt( $prompt );

        if ( is_wp_error( $response ) ) wp_send_json_error( $response->get_error_message() );

        $analysis = WAEC_AI_Provider::extract_json( $response );
        if ( is_wp_error( $analysis ) ) wp_send_json_error( 'AI returned invalid response. Try again.' );

        wp_send_json_success( $analysis );
    }

    public function handle_suggest_topics() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized.' );

        $count    = isset( $_POST['count'] ) ? intval( $_POST['count'] ) : 5;
        $focus    = isset( $_POST['focus'] ) ? sanitize_text_field( wp_unslash( $_POST['focus'] ) ) : '';
        $content  = WAEC_Content_Analyzer::get_content_summary();
        $settings = get_option( 'waec_settings', array() );
        $stats    = WAEC_Content_Analyzer::get_publishing_stats();

        $niche    = $settings['site_niche'] ?? '';
        $audience = $settings['target_audience'] ?? '';

        $prompt = "You are a content strategist. Suggest {$count} blog post ideas for this website.

SITE INFO:
" . ( ! empty( $niche ) ? "Niche: {$niche}\n" : '' )
  . ( ! empty( $audience ) ? "Target Audience: {$audience}\n" : '' )
  . ( ! empty( $focus ) ? "Focus Area Requested: {$focus}\n" : '' ) . "
Publishing Frequency: {$stats['avg_per_week']} posts/week
Days Since Last Post: {$stats['days_since_last']}

EXISTING CONTENT (avoid duplicates):
{$content['content_text']}

RESPOND WITH ONLY A JSON ARRAY:
[
  {
    \"title\": \"Post title\",
    \"category\": \"Suggested category\",
    \"outline\": \"1. Heading\\n2. Heading\\n3. Heading\\n4. Heading\",
    \"target_keyword\": \"keyword\",
    \"estimated_word_count\": 1500,
    \"content_type\": \"how-to\",
    \"why\": \"Brief reason why this topic will perform well\"
  }
]

RULES:
- Titles must be engaging and SEO-optimized
- Do NOT duplicate existing content
- Mix content types: how-to, listicle, guide, comparison, case study
- Include evergreen AND timely topics
- Outlines should have 4-6 headings
- Each suggestion must be unique and actionable";

        $ai       = new WAEC_AI_Provider();
        $response = $ai->send_prompt( $prompt );

        if ( is_wp_error( $response ) ) wp_send_json_error( $response->get_error_message() );

        $suggestions = WAEC_AI_Provider::extract_json( $response );
        if ( is_wp_error( $suggestions ) ) wp_send_json_error( 'AI returned invalid response.' );

        wp_send_json_success( $suggestions );
    }

    public function handle_create_draft() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'edit_posts' ) ) wp_send_json_error( 'Unauthorized.' );

        $title    = isset( $_POST['title'] ) ? sanitize_text_field( wp_unslash( $_POST['title'] ) ) : '';
        $category = isset( $_POST['category'] ) ? sanitize_text_field( wp_unslash( $_POST['category'] ) ) : '';
        $outline  = isset( $_POST['outline'] ) ? sanitize_textarea_field( wp_unslash( $_POST['outline'] ) ) : '';

        if ( empty( $title ) ) wp_send_json_error( 'Title is required.' );

        $post_id = WAEC_Content_Analyzer::create_draft( $title, $category, $outline );
        if ( is_wp_error( $post_id ) ) wp_send_json_error( $post_id->get_error_message() );

        wp_send_json_success( array(
            'post_id'  => $post_id,
            'edit_url' => get_edit_post_link( $post_id, 'raw' ),
        ) );
    }

    public function handle_save_settings() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized.' );

        $current  = get_option( 'waec_settings', array() );
        $provider = isset( $_POST['ai_provider'] ) ? sanitize_text_field( wp_unslash( $_POST['ai_provider'] ) ) : 'gemini';
        $allowed  = array( 'openai', 'gemini', 'claude', 'openrouter', 'ollama' );
        if ( ! in_array( $provider, $allowed, true ) ) $provider = 'gemini';

        $updated = array(
            'ai_provider'     => $provider,
            'post_types'      => isset( $_POST['post_types'] ) ? array_map( 'sanitize_text_field', wp_unslash( $_POST['post_types'] ) ) : array( 'post' ),
            'site_niche'      => isset( $_POST['site_niche'] ) ? sanitize_text_field( wp_unslash( $_POST['site_niche'] ) ) : '',
            'target_audience' => isset( $_POST['target_audience'] ) ? sanitize_text_field( wp_unslash( $_POST['target_audience'] ) ) : '',
            'content_goals'   => isset( $_POST['content_goals'] ) ? sanitize_textarea_field( wp_unslash( $_POST['content_goals'] ) ) : '',
        );

        foreach ( $allowed as $p ) {
            if ( $p === 'ollama' ) {
                $updated[ $p ] = array(
                    'url'   => isset( $_POST['ollama_url'] ) ? esc_url_raw( wp_unslash( $_POST['ollama_url'] ) ) : ( $current['ollama']['url'] ?? 'http://localhost:11434' ),
                    'model' => isset( $_POST['ollama_model'] ) ? sanitize_text_field( wp_unslash( $_POST['ollama_model'] ) ) : ( $current['ollama']['model'] ?? 'llama3.3' ),
                );
            } else {
                $updated[ $p ] = array(
                    'api_key' => isset( $_POST[ $p . '_api_key' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $p . '_api_key' ] ) ) : ( $current[ $p ]['api_key'] ?? '' ),
                    'model'   => isset( $_POST[ $p . '_model' ] ) ? sanitize_text_field( wp_unslash( $_POST[ $p . '_model' ] ) ) : ( $current[ $p ]['model'] ?? '' ),
                );
            }
        }

        update_option( 'waec_settings', $updated );
        delete_transient( 'waec_publishing_stats' );
        delete_transient( 'waec_content_clusters' );

        wp_send_json_success( 'Settings saved.' );
    }

    public function handle_test_connection() {
        check_ajax_referer( 'waec_nonce', 'nonce' );
        if ( ! current_user_can( 'manage_options' ) ) wp_send_json_error( 'Unauthorized.' );

        $provider = isset( $_POST['provider'] ) ? sanitize_text_field( wp_unslash( $_POST['provider'] ) ) : '';
        if ( $provider === 'ollama' ) {
            $config = array( 'url' => isset( $_POST['url'] ) ? esc_url_raw( wp_unslash( $_POST['url'] ) ) : '', 'model' => isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : 'llama3.3' );
        } else {
            $config = array( 'api_key' => isset( $_POST['api_key'] ) ? sanitize_text_field( wp_unslash( $_POST['api_key'] ) ) : '', 'model' => isset( $_POST['model'] ) ? sanitize_text_field( wp_unslash( $_POST['model'] ) ) : '' );
        }

        $ai = new WAEC_AI_Provider();
        $r  = $ai->test_connection( $provider, $config );
        if ( is_wp_error( $r ) ) wp_send_json_error( $r->get_error_message() );
        wp_send_json_success( 'Connection successful!' );
    }
}