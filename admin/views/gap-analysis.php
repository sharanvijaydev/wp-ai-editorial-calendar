<?php if ( ! defined( 'ABSPATH' ) ) exit;

$settings = get_option( 'waec_settings', array() );
$provider = $settings['ai_provider'] ?? 'gemini';
$has_ai   = $provider === 'ollama' ? ! empty( $settings['ollama']['url'] ?? '' ) : ! empty( $settings[ $provider ]['api_key'] ?? '' );
?>

<div class="wrap">
    <h1>🔍 Content Gap Analysis</h1>

    <?php if ( ! $has_ai ) : ?>
        <div class="notice notice-warning">
            <p>⚠️ <a href="<?php echo esc_url( admin_url( 'admin.php?page=waec-settings' ) ); ?>">Configure your AI provider</a> to run gap analysis.</p>
        </div>
    <?php endif; ?>

    <!-- Publishing Stats -->
    <div class="waec-stats-grid" id="waec-gap-stats"></div>

    <!-- Category Distribution -->
    <div class="waec-card" style="margin-top:20px;">
        <h2>📊 Category Distribution (Last 90 Days)</h2>
        <div id="waec-cat-distribution"></div>
    </div>

    <!-- Weekly Chart -->
    <div class="waec-card" style="margin-top:20px;">
        <h2>📈 Publishing Frequency (Last 12 Weeks)</h2>
        <div id="waec-weekly-chart"></div>
    </div>

    <!-- AI Gap Analysis -->
    <div class="waec-card" style="margin-top:20px;">
        <h2>🤖 AI Content Gap Analysis</h2>
        <p class="description">AI analyzes all your published content, finds missing topics, and suggests new content to fill the gaps.</p>

        <button type="button" id="waec-analyze-gaps" class="button button-primary button-hero" <?php echo ! $has_ai ? 'disabled' : ''; ?>>
            🔍 Run AI Gap Analysis
        </button>
        <span id="waec-gap-status" class="waec-status-text"></span>

        <!-- Results -->
        <div id="waec-gap-results" style="display:none; margin-top:25px;">

            <!-- Observations -->
            <div id="waec-observations" class="waec-observations-box"></div>

            <!-- Strengths -->
            <div id="waec-strengths" class="waec-strengths-box" style="margin-top:15px;"></div>

            <!-- Gaps -->
            <h3 style="margin-top:25px;">📋 Content Gaps & Suggestions</h3>
            <div id="waec-gaps-list"></div>
        </div>
    </div>
</div>