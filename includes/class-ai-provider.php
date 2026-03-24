<?php
/**
 * Multi-Provider AI Handler
 * Supports: OpenAI, Google Gemini, Anthropic Claude, OpenRouter, Ollama
 * Independent copy — no cross-plugin dependencies.
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class WAEC_AI_Provider {

    private $provider;
    private $config;

    public function __construct() {
        $settings       = get_option( 'waec_settings', array() );
        $this->provider = isset( $settings['ai_provider'] ) ? $settings['ai_provider'] : 'gemini';
        $this->config   = isset( $settings[ $this->provider ] ) ? $settings[ $this->provider ] : array();
    }

    public function send_prompt( $prompt ) {
        switch ( $this->provider ) {
            case 'openai':      return $this->call_openai( $prompt );
            case 'gemini':      return $this->call_gemini( $prompt );
            case 'claude':      return $this->call_claude( $prompt );
            case 'openrouter':  return $this->call_openrouter( $prompt );
            case 'ollama':      return $this->call_ollama( $prompt );
            default:            return new WP_Error( 'invalid_provider', 'Unknown AI provider.' );
        }
    }

    public function test_connection( $provider, $config ) {
        $this->provider = $provider;
        $this->config   = $config;
        return $this->send_prompt( 'Respond with only the word: connected' );
    }

    private function call_openai( $prompt ) {
        $api_key = $this->config['api_key'] ?? '';
        $model   = $this->config['model'] ?? 'gpt-4o-mini';
        if ( empty( $api_key ) ) return new WP_Error( 'no_key', 'OpenAI API key not configured.' );

        $r = wp_remote_post( 'https://api.openai.com/v1/chat/completions', array(
            'timeout' => 90, 'headers' => array( 'Authorization' => 'Bearer ' . $api_key, 'Content-Type' => 'application/json' ),
            'body' => wp_json_encode( array( 'model' => $model, 'messages' => array( array( 'role' => 'user', 'content' => $prompt ) ), 'max_tokens' => 3000, 'temperature' => 0.5 ) ),
        ) );
        return $this->parse_openai( $r );
    }

    private function parse_openai( $r ) {
        if ( is_wp_error( $r ) ) return new WP_Error( 'connection_error', $r->get_error_message() );
        $c = wp_remote_retrieve_response_code( $r );
        $b = json_decode( wp_remote_retrieve_body( $r ), true );
        if ( $c !== 200 ) return new WP_Error( 'api_error', $b['error']['message'] ?? 'HTTP ' . $c );
        return isset( $b['choices'][0]['message']['content'] ) ? trim( $b['choices'][0]['message']['content'] ) : new WP_Error( 'parse_error', 'Parse failed.' );
    }

    private function call_gemini( $prompt ) {
        $api_key = $this->config['api_key'] ?? '';
        $model   = $this->config['model'] ?? 'gemini-2.0-flash';
        if ( empty( $api_key ) ) return new WP_Error( 'no_key', 'Gemini API key not configured.' );

        $url = 'https://generativelanguage.googleapis.com/v1beta/models/' . $model . ':generateContent?key=' . $api_key;
        $r = wp_remote_post( $url, array(
            'timeout' => 90, 'headers' => array( 'Content-Type' => 'application/json' ),
            'body' => wp_json_encode( array(
                'contents' => array( array( 'parts' => array( array( 'text' => $prompt ) ) ) ),
                'generationConfig' => array( 'temperature' => 0.5, 'maxOutputTokens' => 3000 ),
            ) ),
        ) );
        if ( is_wp_error( $r ) ) return new WP_Error( 'connection_error', $r->get_error_message() );
        $c = wp_remote_retrieve_response_code( $r );
        $b = json_decode( wp_remote_retrieve_body( $r ), true );
        if ( $c !== 200 ) return new WP_Error( 'api_error', $b['error']['message'] ?? 'HTTP ' . $c );
        return isset( $b['candidates'][0]['content']['parts'][0]['text'] ) ? trim( $b['candidates'][0]['content']['parts'][0]['text'] ) : new WP_Error( 'parse_error', 'Parse failed.' );
    }

    private function call_claude( $prompt ) {
        $api_key = $this->config['api_key'] ?? '';
        $model   = $this->config['model'] ?? 'claude-3-5-haiku-20241022';
        if ( empty( $api_key ) ) return new WP_Error( 'no_key', 'Claude API key not configured.' );

        $r = wp_remote_post( 'https://api.anthropic.com/v1/messages', array(
            'timeout' => 90,
            'headers' => array( 'x-api-key' => $api_key, 'anthropic-version' => '2023-06-01', 'Content-Type' => 'application/json' ),
            'body' => wp_json_encode( array( 'model' => $model, 'max_tokens' => 3000, 'messages' => array( array( 'role' => 'user', 'content' => $prompt ) ) ) ),
        ) );
        if ( is_wp_error( $r ) ) return new WP_Error( 'connection_error', $r->get_error_message() );
        $c = wp_remote_retrieve_response_code( $r );
        $b = json_decode( wp_remote_retrieve_body( $r ), true );
        if ( $c !== 200 ) return new WP_Error( 'api_error', $b['error']['message'] ?? 'HTTP ' . $c );
        return isset( $b['content'][0]['text'] ) ? trim( $b['content'][0]['text'] ) : new WP_Error( 'parse_error', 'Parse failed.' );
    }

    private function call_openrouter( $prompt ) {
        $api_key = $this->config['api_key'] ?? '';
        $model   = $this->config['model'] ?? 'meta-llama/llama-3.3-70b-instruct:free';
        if ( empty( $api_key ) ) return new WP_Error( 'no_key', 'OpenRouter API key not configured.' );

        $r = wp_remote_post( 'https://openrouter.ai/api/v1/chat/completions', array(
            'timeout' => 90,
            'headers' => array( 'Authorization' => 'Bearer ' . $api_key, 'Content-Type' => 'application/json', 'HTTP-Referer' => home_url() ),
            'body' => wp_json_encode( array( 'model' => $model, 'messages' => array( array( 'role' => 'user', 'content' => $prompt ) ), 'max_tokens' => 3000, 'temperature' => 0.5 ) ),
        ) );
        return $this->parse_openai( $r );
    }

    private function call_ollama( $prompt ) {
        $url   = isset( $this->config['url'] ) ? rtrim( $this->config['url'], '/' ) : 'http://localhost:11434';
        $model = $this->config['model'] ?? 'llama3.3';

        $r = wp_remote_post( $url . '/api/chat', array(
            'timeout' => 180, 'headers' => array( 'Content-Type' => 'application/json' ),
            'body' => wp_json_encode( array( 'model' => $model, 'messages' => array( array( 'role' => 'user', 'content' => $prompt ) ), 'stream' => false ) ),
        ) );
        if ( is_wp_error( $r ) ) return new WP_Error( 'connection_error', 'Cannot reach Ollama: ' . $r->get_error_message() );
        $c = wp_remote_retrieve_response_code( $r );
        $b = json_decode( wp_remote_retrieve_body( $r ), true );
        if ( $c !== 200 ) return new WP_Error( 'api_error', $b['error'] ?? 'HTTP ' . $c );
        return isset( $b['message']['content'] ) ? trim( $b['message']['content'] ) : new WP_Error( 'parse_error', 'Parse failed.' );
    }

    public static function extract_json( $text ) {
        if ( preg_match( '/```(?:json)?\s*(\{[\s\S]*?\})\s*```/', $text, $m ) ) {
            $d = json_decode( $m[1], true ); if ( json_last_error() === JSON_ERROR_NONE ) return $d;
        }
        if ( preg_match( '/```(?:json)?\s*(\[[\s\S]*?\])\s*```/', $text, $m ) ) {
            $d = json_decode( $m[1], true ); if ( json_last_error() === JSON_ERROR_NONE ) return $d;
        }
        if ( preg_match( '/\{[\s\S]*\}/', $text, $m ) ) {
            $d = json_decode( $m[0], true ); if ( json_last_error() === JSON_ERROR_NONE ) return $d;
        }
        if ( preg_match( '/\[[\s\S]*\]/', $text, $m ) ) {
            $d = json_decode( $m[0], true ); if ( json_last_error() === JSON_ERROR_NONE ) return $d;
        }
        return new WP_Error( 'json_error', 'Could not extract JSON.' );
    }

    public static function get_providers_info() {
        return array(
            'openai' => array(
                'name' => 'OpenAI', 'free_tier' => false, 'cost' => '~$0.01/analysis',
                'key_url' => 'https://platform.openai.com/api-keys',
                'models' => array( 'gpt-4o-mini' => 'GPT-4o Mini (Fast)', 'gpt-4o' => 'GPT-4o (Best)', 'o3-mini' => 'o3-mini (Reasoning)' ),
            ),
            'gemini' => array(
                'name' => 'Google Gemini', 'free_tier' => true, 'cost' => 'Free tier available',
                'key_url' => 'https://aistudio.google.com/apikey',
                'models' => array( 'gemini-2.0-flash' => 'Gemini 2.0 Flash (Recommended)', 'gemini-2.5-pro-preview-03-25' => 'Gemini 2.5 Pro (Latest)' ),
            ),
            'claude' => array(
                'name' => 'Anthropic Claude', 'free_tier' => false, 'cost' => '~$0.01/analysis',
                'key_url' => 'https://console.anthropic.com/',
                'models' => array( 'claude-3-5-haiku-20241022' => 'Claude 3.5 Haiku (Fast)', 'claude-3-7-sonnet-20250219' => 'Claude 3.7 Sonnet (Best)' ),
            ),
            'openrouter' => array(
                'name' => 'OpenRouter', 'free_tier' => true, 'cost' => 'Free models available',
                'key_url' => 'https://openrouter.ai/keys',
                'models' => array(
                    'meta-llama/llama-3.3-70b-instruct:free' => 'Llama 3.3 70B (FREE)',
                    'google/gemini-2.0-flash-exp:free' => 'Gemini 2.0 Flash (FREE)',
                    'qwen/qwen-2.5-72b-instruct:free' => 'Qwen 2.5 72B (FREE)',
                ),
            ),
            'ollama' => array(
                'name' => 'Ollama (Local)', 'free_tier' => true, 'cost' => 'Completely free',
                'key_url' => 'https://ollama.com/download', 'models' => array(),
            ),
        );
    }
}