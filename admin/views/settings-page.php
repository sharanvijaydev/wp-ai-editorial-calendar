<?php
if ( ! defined( 'ABSPATH' ) ) exit;

$settings  = get_option( 'waec_settings', array() );
$provider  = $settings['ai_provider'] ?? 'gemini';
$providers = WAEC_AI_Provider::get_providers_info();
$pts       = $settings['post_types'] ?? array( 'post' );
$all_types = get_post_types( array( 'public' => true ), 'objects' );
$excluded  = array( 'attachment', 'revision', 'nav_menu_item', 'wp_block', 'wp_template', 'wp_template_part', 'wp_navigation', 'wp_font_family', 'wp_font_face', 'wp_global_styles' );
?>

<div class="wrap">
    <h1>📅 AI Editorial Calendar — Settings</h1>

    <!-- Site Context -->
    <div class="waec-card" style="margin-top:20px;">
        <h2>Site Context (Improves AI Suggestions)</h2>
        <table class="form-table">
            <tr>
                <th><label for="waec-niche">Site Niche / Industry</label></th>
                <td>
                    <input type="text" id="waec-niche" class="regular-text" value="<?php echo esc_attr( $settings['site_niche'] ?? '' ); ?>" placeholder="E.g.: WordPress development, fitness coaching, digital marketing" />
                </td>
            </tr>
            <tr>
                <th><label for="waec-audience">Target Audience</label></th>
                <td>
                    <input type="text" id="waec-audience" class="regular-text" value="<?php echo esc_attr( $settings['target_audience'] ?? '' ); ?>" placeholder="E.g.: Small business owners, beginner developers, fitness enthusiasts" />
                </td>
            </tr>
            <tr>
                <th><label for="waec-goals">Content Goals</label></th>
                <td>
                    <textarea id="waec-goals" rows="3" class="large-text" placeholder="E.g.: Drive organic traffic, establish authority in WordPress development, generate leads for consulting services"><?php echo esc_textarea( $settings['content_goals'] ?? '' ); ?></textarea>
                </td>
            </tr>
            <tr>
                <th>Post Types to Track</th>
                <td>
                    <?php foreach ( $all_types as $pt ) : if ( in_array( $pt->name, $excluded, true ) ) continue; ?>
                        <label style="display:block; margin-bottom:4px;">
                            <input type="checkbox" class="waec-post-type" value="<?php echo esc_attr( $pt->name ); ?>" <?php checked( in_array( $pt->name, $pts, true ) ); ?> />
                            <?php echo esc_html( $pt->labels->singular_name ); ?>
                        </label>
                    <?php endforeach; ?>
                </td>
            </tr>
        </table>
    </div>

    <!-- AI Provider -->
    <div class="waec-card" style="margin-top:20px;">
        <h2>AI Provider</h2>
        <table class="widefat" style="max-width:700px; margin-bottom:15px;">
            <thead><tr><th>Provider</th><th>Free</th><th>Cost</th><th>Key</th></tr></thead>
            <tbody>
                <?php foreach ( $providers as $key => $info ) : ?>
                <tr><td><strong><?php echo esc_html( $info['name'] ); ?></strong></td><td><?php echo $info['free_tier'] ? '✅' : '❌'; ?></td><td><?php echo esc_html( $info['cost'] ); ?></td><td><a href="<?php echo esc_url( $info['key_url'] ); ?>" target="_blank">Get Key ↗</a></td></tr>
                <?php endforeach; ?>
            </tbody>
        </table>

        <table class="form-table">
            <tr>
                <th>Active Provider</th>
                <td>
                    <select id="waec-provider">
                        <?php foreach ( $providers as $key => $info ) : ?>
                            <option value="<?php echo esc_attr( $key ); ?>" <?php selected( $provider, $key ); ?>><?php echo esc_html( $info['name'] ); echo $info['free_tier'] ? ' (Free tier)' : ''; ?></option>
                        <?php endforeach; ?>
                    </select>
                </td>
            </tr>
        </table>

        <?php foreach ( $providers as $key => $info ) :
            $ps = $settings[ $key ] ?? array();
        ?>
        <div class="waec-provider-config" data-provider="<?php echo esc_attr( $key ); ?>" style="<?php echo $key !== $provider ? 'display:none;' : ''; ?>">
            <h3><?php echo esc_html( $info['name'] ); ?></h3>
            <table class="form-table">
                <?php if ( $key === 'ollama' ) : ?>
                    <tr><th>Server URL</th><td><input type="url" class="regular-text waec-ollama-url" value="<?php echo esc_attr( $ps['url'] ?? 'http://localhost:11434' ); ?>" /></td></tr>
                    <tr><th>Model</th><td><input type="text" class="regular-text waec-ollama-model" value="<?php echo esc_attr( $ps['model'] ?? 'llama3.3' ); ?>" /></td></tr>
                <?php else : ?>
                    <tr><th>API Key</th><td><div style="display:flex;gap:10px;"><input type="password" class="regular-text waec-api-key" value="<?php echo esc_attr( $ps['api_key'] ?? '' ); ?>" /><button type="button" class="button waec-toggle-key">👁️</button></div><p class="description"><a href="<?php echo esc_url( $info['key_url'] ); ?>" target="_blank">Get key ↗</a></p></td></tr>
                    <tr><th>Model</th><td><select class="waec-model"><?php foreach ( $info['models'] as $mk => $ml ) : ?><option value="<?php echo esc_attr( $mk ); ?>" <?php selected( $ps['model'] ?? '', $mk ); ?>><?php echo esc_html( $ml ); ?></option><?php endforeach; ?></select></td></tr>
                <?php endif; ?>
                <tr><th></th><td><button type="button" class="button waec-test-btn" data-provider="<?php echo esc_attr( $key ); ?>">🔌 Test</button> <span class="waec-test-result"></span></td></tr>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <p class="submit" style="max-width:850px;">
        <button type="button" id="waec-save-settings" class="button button-primary button-large">💾 Save Settings</button>
        <span id="waec-save-status" style="margin-left:15px;"></span>
    </p>
</div>