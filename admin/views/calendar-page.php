<?php if ( ! defined( 'ABSPATH' ) ) exit; ?>

<div class="wrap">
    <h1>📅 AI Editorial Calendar</h1>

    <!-- Publishing Stats -->
    <div class="waec-stats-bar" id="waec-stats-bar">
        <div class="waec-mini-stat">
            <span class="waec-mini-number" id="waec-stat-avg">—</span>
            <span class="waec-mini-label">Posts/Week</span>
        </div>
        <div class="waec-mini-stat">
            <span class="waec-mini-number" id="waec-stat-since">—</span>
            <span class="waec-mini-label">Days Since Last</span>
        </div>
        <div class="waec-mini-stat">
            <span class="waec-mini-number" id="waec-stat-drafts">—</span>
            <span class="waec-mini-label">Drafts</span>
        </div>
        <div class="waec-mini-stat">
            <span class="waec-mini-number" id="waec-stat-scheduled">—</span>
            <span class="waec-mini-label">Scheduled</span>
        </div>
        <div class="waec-mini-stat">
            <span class="waec-mini-number" id="waec-stat-total">—</span>
            <span class="waec-mini-label">Total Published</span>
        </div>
    </div>

    <!-- Legend -->
    <div class="waec-legend">
        <span><span class="waec-dot" style="background:#28a745;"></span> Published</span>
        <span><span class="waec-dot" style="background:#007bff;"></span> Scheduled</span>
        <span><span class="waec-dot" style="background:#6c757d;"></span> Draft</span>
        <span><span class="waec-dot" style="background:#ffc107;"></span> Pending Review</span>
    </div>

    <!-- Calendar -->
    <div id="waec-calendar"></div>

    <!-- Event Detail Popover -->
    <div id="waec-popover" class="waec-popover" style="display:none;">
        <div class="waec-popover-header">
            <strong id="waec-pop-title"></strong>
            <button type="button" id="waec-pop-close" class="waec-pop-close">✕</button>
        </div>
        <div class="waec-popover-body">
            <p><span class="waec-pop-label">Status:</span> <span id="waec-pop-status"></span></p>
            <p><span class="waec-pop-label">Author:</span> <span id="waec-pop-author"></span></p>
            <p><span class="waec-pop-label">Category:</span> <span id="waec-pop-category"></span></p>
            <p><span class="waec-pop-label">Words:</span> <span id="waec-pop-words"></span></p>
        </div>
        <div class="waec-popover-footer">
            <a id="waec-pop-edit" href="#" class="button button-primary button-small">✏️ Edit</a>
            <a id="waec-pop-view" href="#" class="button button-small" target="_blank">👁️ View</a>
        </div>
    </div>

    <!-- Quick Topic Suggestions -->
    <div class="waec-card" style="margin-top:25px;">
        <h2>🤖 Quick Topic Suggestions</h2>
        <p class="description">AI analyzes your existing content and suggests what to write next.</p>

        <div style="display:flex; gap:10px; align-items:center; flex-wrap:wrap; margin:15px 0;">
            <input type="text" id="waec-topic-focus" class="regular-text" placeholder="Optional: Focus area (e.g., SEO, WooCommerce, beginners)" />
            <select id="waec-topic-count">
                <option value="3">3 ideas</option>
                <option value="5" selected>5 ideas</option>
                <option value="10">10 ideas</option>
            </select>
            <button type="button" id="waec-suggest-btn" class="button button-primary">🤖 Generate Ideas</button>
            <span id="waec-suggest-status" class="waec-status-text"></span>
        </div>

        <div id="waec-suggestions-list" style="display:none;"></div>
    </div>
</div>