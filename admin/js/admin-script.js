/**
 * AI Editorial Calendar — Admin JavaScript
 */
(function ($) {
    'use strict';

    var calendar;

    // ==========================================
    // SETTINGS PAGE
    // ==========================================
    $('#waec-provider').on('change', function () {
        $('.waec-provider-config').hide();
        $('[data-provider="' + $(this).val() + '"]').show();
    });

    $(document).on('click', '.waec-toggle-key', function () {
        var $i = $(this).closest('td').find('.waec-api-key');
        $i.attr('type', $i.attr('type') === 'password' ? 'text' : 'password');
    });

    $(document).on('click', '.waec-test-btn', function () {
        var $btn = $(this), p = $btn.data('provider'), $s = $btn.closest('.waec-provider-config'), $r = $btn.siblings('.waec-test-result');
        $btn.prop('disabled', true).text('⏳');
        var d = { action: 'waec_test_connection', nonce: waec_ajax.nonce, provider: p };
        if (p === 'ollama') { d.url = $s.find('.waec-ollama-url').val(); d.model = $s.find('.waec-ollama-model').val(); }
        else { d.api_key = $s.find('.waec-api-key').val(); d.model = $s.find('.waec-model').val(); }
        $.post(waec_ajax.ajax_url, d).done(function (r) {
            $r.text(r.success ? '✅ ' + r.data : '❌ ' + r.data).css('color', r.success ? '#28a745' : '#dc3545');
        }).always(function () { $btn.prop('disabled', false).text('🔌 Test'); });
    });

    $('#waec-save-settings').on('click', function () {
        var $btn = $(this); $btn.prop('disabled', true).text('⏳');
        var pts = []; $('.waec-post-type:checked').each(function () { pts.push($(this).val()); });
        var d = {
            action: 'waec_save_settings', nonce: waec_ajax.nonce,
            ai_provider: $('#waec-provider').val(), post_types: pts,
            site_niche: $('#waec-niche').val(), target_audience: $('#waec-audience').val(), content_goals: $('#waec-goals').val()
        };
        $('.waec-provider-config').each(function () {
            var p = $(this).data('provider');
            if (p === 'ollama') { d.ollama_url = $(this).find('.waec-ollama-url').val(); d.ollama_model = $(this).find('.waec-ollama-model').val(); }
            else { d[p + '_api_key'] = $(this).find('.waec-api-key').val(); d[p + '_model'] = $(this).find('.waec-model').val(); }
        });
        $.post(waec_ajax.ajax_url, d).done(function (r) {
            $('#waec-save-status').text(r.success ? '✅ Saved!' : '❌ ' + r.data).css('color', r.success ? '#28a745' : '#dc3545');
        }).always(function () { $btn.prop('disabled', false).text('💾 Save Settings'); setTimeout(function () { $('#waec-save-status').text(''); }, 4000); });
    });

    // ==========================================
    // CALENDAR PAGE
    // ==========================================
    if ($('#waec-calendar').length) {
        initCalendar();
        loadStats();
    }

    function initCalendar() {
        var calEl = document.getElementById('waec-calendar');
        calendar = new FullCalendar.Calendar(calEl, {
            initialView: 'dayGridMonth',
            headerToolbar: {
                left: 'prev,next today',
                center: 'title',
                right: 'dayGridMonth,dayGridWeek,listWeek'
            },
            editable: true,
            droppable: false,
            eventDisplay: 'block',
            dayMaxEvents: 4,
            height: 'auto',

            events: function (info, successCallback, failureCallback) {
                $.post(waec_ajax.ajax_url, {
                    action: 'waec_get_events', nonce: waec_ajax.nonce,
                    start: info.startStr, end: info.endStr
                }).done(function (r) {
                    if (r.success) successCallback(r.data);
                    else failureCallback();
                }).fail(failureCallback);
            },

            eventClick: function (info) {
                info.jsEvent.preventDefault();
                showPopover(info.event, info.jsEvent);
            },

            eventDrop: function (info) {
                var newDate = info.event.startStr;
                $.post(waec_ajax.ajax_url, {
                    action: 'waec_reschedule', nonce: waec_ajax.nonce,
                    post_id: info.event.id, new_date: newDate
                }).done(function (r) {
                    if (!r.success) {
                        alert('Reschedule failed: ' + r.data);
                        info.revert();
                    }
                }).fail(function () {
                    alert('Connection error.');
                    info.revert();
                });
            },

            dateClick: function (info) {
                if (confirm('Create a new draft post for ' + info.dateStr + '?')) {
                    window.open(waec_ajax.new_post, '_blank');
                }
            }
        });
        calendar.render();
    }

    function showPopover(event, jsEvent) {
        var $pop = $('#waec-popover');
        var props = event.extendedProps;

        var statusMap = { publish: '✅ Published', future: '📅 Scheduled', draft: '📝 Draft', pending: '⏳ Pending' };

        $('#waec-pop-title').text(event.title);
        $('#waec-pop-status').text(statusMap[props.status] || props.status);
        $('#waec-pop-author').text(props.author);
        $('#waec-pop-category').text(props.categories || '—');
        $('#waec-pop-words').text(props.word_count.toLocaleString());
        $('#waec-pop-edit').attr('href', props.edit_url);

        if (props.view_url) {
            $('#waec-pop-view').attr('href', props.view_url).show();
        } else {
            $('#waec-pop-view').hide();
        }

        // Position near click
        var x = Math.min(jsEvent.pageX, window.innerWidth - 320);
        var y = jsEvent.pageY + 10;
        $pop.css({ left: x + 'px', top: y + 'px' }).show();
    }

    $('#waec-pop-close').on('click', function () { $('#waec-popover').hide(); });
    $(document).on('click', function (e) {
        if (!$(e.target).closest('#waec-popover, .fc-event').length) {
            $('#waec-popover').hide();
        }
    });

    // ==========================================
    // STATS
    // ==========================================
    function loadStats() {
        $.post(waec_ajax.ajax_url, { action: 'waec_get_stats', nonce: waec_ajax.nonce })
            .done(function (r) {
                if (!r.success) return;
                var s = r.data;
                $('#waec-stat-avg').text(s.avg_per_week);
                $('#waec-stat-since').text(s.days_since_last).css('color', s.days_since_last > 7 ? '#dc3545' : '#28a745');
                $('#waec-stat-drafts').text(s.drafts_count);
                $('#waec-stat-scheduled').text(s.scheduled_count);
                $('#waec-stat-total').text(s.total_published);

                // Gap analysis page stats
                if ($('#waec-gap-stats').length) {
                    renderGapStats(s);
                    renderCatDist(s.category_dist);
                    renderWeeklyChart(s.weekly_chart);
                }
            });
    }

    function renderGapStats(s) {
        $('#waec-gap-stats').html(
            '<div class="waec-stat-card"><span class="waec-stat-number">' + s.total_90_days + '</span><span class="waec-stat-label">Posts (90 days)</span></div>'
            + '<div class="waec-stat-card"><span class="waec-stat-number">' + s.avg_per_week + '</span><span class="waec-stat-label">Avg/Week</span></div>'
            + '<div class="waec-stat-card"><span class="waec-stat-number" style="color:' + (s.days_since_last > 7 ? '#dc3545' : '#28a745') + ';">' + s.days_since_last + '</span><span class="waec-stat-label">Days Since Last</span></div>'
            + '<div class="waec-stat-card"><span class="waec-stat-number">' + s.drafts_count + '</span><span class="waec-stat-label">Drafts Available</span></div>'
        );
    }

    function renderCatDist(cats) {
        var $el = $('#waec-cat-distribution').empty();
        var max = 0;
        $.each(cats, function (n, c) { if (c > max) max = c; });

        $.each(cats, function (name, count) {
            var pct = max > 0 ? Math.round((count / max) * 100) : 0;
            $el.append(
                '<div class="waec-cat-bar">'
                + '<span class="waec-cat-label">' + esc(name) + '</span>'
                + '<div class="waec-cat-fill" style="width:' + pct + '%;">' + count + '</div>'
                + '</div>'
            );
        });

        if ($.isEmptyObject(cats)) {
            $el.html('<p style="color:#999;">No category data available.</p>');
        }
    }

    function renderWeeklyChart(data) {
        var $el = $('#waec-weekly-chart').empty();
        var max = 0;
        $.each(data, function (i, d) { if (d.count > max) max = d.count; });
        if (max === 0) max = 1;

        var html = '<div class="waec-chart-bar">';
        $.each(data, function (i, d) {
            var h = Math.round((d.count / max) * 100);
            var label = d.week.split('-')[1] ? 'W' + d.week.split('-')[1] : d.week;
            html += '<div class="waec-chart-col">'
                + '<span class="waec-chart-count">' + d.count + '</span>'
                + '<div class="waec-chart-fill" style="height:' + h + 'px;"></div>'
                + '<span class="waec-chart-label">' + label + '</span>'
                + '</div>';
        });
        html += '</div>';
        $el.html(html);
    }

    // ==========================================
    // TOPIC SUGGESTIONS
    // ==========================================
    $('#waec-suggest-btn').on('click', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳ AI is thinking...');
        $('#waec-suggest-status').text('Analyzing your content & generating ideas... (15-30s)');
        $('#waec-suggestions-list').hide().empty();

        $.post(waec_ajax.ajax_url, {
            action: 'waec_suggest_topics', nonce: waec_ajax.nonce,
            count: $('#waec-topic-count').val(),
            focus: $('#waec-topic-focus').val()
        })
        .done(function (r) {
            if (r.success) {
                renderSuggestions(r.data);
                $('#waec-suggest-status').text('✅ Done!');
            } else {
                $('#waec-suggest-status').text('❌ ' + r.data).css('color', '#dc3545');
            }
        })
        .fail(function () { $('#waec-suggest-status').text('❌ Request failed').css('color', '#dc3545'); })
        .always(function () { $btn.prop('disabled', false).text('🤖 Generate Ideas'); });
    });

    function renderSuggestions(items) {
        var $list = $('#waec-suggestions-list').empty();

        $.each(items, function (i, item) {
            var html = '<div class="waec-suggestion-card" data-index="' + i + '">'
                + '<div class="waec-suggestion-title">' + esc(item.title) + '</div>'
                + '<div class="waec-suggestion-meta">'
                +   '<span>📁 ' + esc(item.category) + '</span>'
                +   '<span>🔍 ' + esc(item.target_keyword) + '</span>'
                +   '<span>📝 ~' + (item.estimated_word_count || '1000') + ' words</span>'
                +   '<span>📋 ' + esc(item.content_type) + '</span>'
                + '</div>'
                + '<div class="waec-suggestion-why">💡 ' + esc(item.why) + '</div>';

            if (item.outline) {
                html += '<div class="waec-suggestion-outline">' + esc(item.outline) + '</div>';
            }

            html += '<div class="waec-suggestion-actions">'
                + '<button type="button" class="button button-primary button-small waec-create-draft" '
                +   'data-title="' + escAttr(item.title) + '" '
                +   'data-category="' + escAttr(item.category) + '" '
                +   'data-outline="' + escAttr(item.outline || '') + '">📝 Create Draft</button>'
                + '<button type="button" class="button button-small waec-copy-title" data-title="' + escAttr(item.title) + '">📋 Copy Title</button>'
                + '</div></div>';

            $list.append(html);
        });

        $list.show();
    }

    // Create draft
    $(document).on('click', '.waec-create-draft', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳');

        $.post(waec_ajax.ajax_url, {
            action: 'waec_create_draft', nonce: waec_ajax.nonce,
            title: $btn.data('title'), category: $btn.data('category'), outline: $btn.data('outline')
        })
        .done(function (r) {
            if (r.success) {
                $btn.replaceWith('<a href="' + r.data.edit_url + '" class="waec-created-link" target="_blank">✅ Draft created — Edit →</a>');
                if (calendar) calendar.refetchEvents();
            } else {
                alert('Error: ' + r.data);
                $btn.prop('disabled', false).text('📝 Create Draft');
            }
        });
    });

    // Copy title
    $(document).on('click', '.waec-copy-title', function () {
        navigator.clipboard.writeText($(this).data('title'));
        $(this).text('✅ Copied!');
        var $b = $(this);
        setTimeout(function () { $b.text('📋 Copy Title'); }, 2000);
    });

    // ==========================================
    // GAP ANALYSIS
    // ==========================================

    if ($('#waec-gap-stats').length) {
        loadStats();
    }

    $('#waec-analyze-gaps').on('click', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text('⏳ AI is analyzing all your content...');
        $('#waec-gap-status').text('This may take 30-60 seconds for large sites...');
        $('#waec-gap-results').hide();

        $.post(waec_ajax.ajax_url, { action: 'waec_analyze_gaps', nonce: waec_ajax.nonce })
            .done(function (r) {
                if (r.success) {
                    renderGapResults(r.data);
                    $('#waec-gap-status').text('✅ Analysis complete!');
                } else {
                    $('#waec-gap-status').text('❌ ' + r.data).css('color', '#dc3545');
                }
            })
            .fail(function () { $('#waec-gap-status').text('❌ Request failed').css('color', '#dc3545'); })
            .always(function () { $btn.prop('disabled', false).text('🔍 Run AI Gap Analysis'); });
    });

    function renderGapResults(data) {
        // Observations
        var $obs = $('#waec-observations').empty();
        if (data.observations && data.observations.length) {
            $obs.append('<h4>🔍 Observations</h4>');
            var ul = '<ul>';
            $.each(data.observations, function (i, o) { ul += '<li>' + esc(o) + '</li>'; });
            ul += '</ul>';
            $obs.append(ul);
        }

        // Strengths
        var $str = $('#waec-strengths').empty();
        if (data.strengths && data.strengths.length) {
            $str.append('<h4>💪 Strengths</h4>');
            var ul2 = '<ul>';
            $.each(data.strengths, function (i, s) { ul2 += '<li>✅ ' + esc(s) + '</li>'; });
            ul2 += '</ul>';
            $str.append(ul2);
        }

        // Gaps
        var $gaps = $('#waec-gaps-list').empty();
        if (data.gaps && data.gaps.length) {
            $.each(data.gaps, function (i, gap) {
                var pClass = 'priority-' + (gap.priority || 'medium');
                var pBadge = gap.priority === 'high' ? 'waec-badge-high' : (gap.priority === 'low' ? 'waec-badge-low' : 'waec-badge-medium');

                var html = '<div class="waec-gap-card ' + pClass + '">'
                    + '<div class="waec-gap-header">'
                    +   '<span class="waec-gap-topic">' + esc(gap.topic) + '</span>'
                    +   '<span class="waec-badge ' + pBadge + '">' + esc(gap.priority).toUpperCase() + '</span>'
                    + '</div>'
                    + '<div class="waec-gap-reason">' + esc(gap.reason) + '</div>';

                if (gap.suggested_posts && gap.suggested_posts.length) {
                    $.each(gap.suggested_posts, function (j, sp) {
                        html += '<div class="waec-suggestion-card" style="margin:8px 0;">'
                            + '<div class="waec-suggestion-title" style="font-size:14px;">' + esc(sp.title) + '</div>';

                        if (sp.target_keyword) {
                            html += '<div class="waec-suggestion-meta"><span>🔍 ' + esc(sp.target_keyword) + '</span></div>';
                        }
                        if (sp.outline) {
                            html += '<div class="waec-suggestion-outline" style="font-size:12px;">' + esc(sp.outline) + '</div>';
                        }

                        html += '<div class="waec-suggestion-actions">'
                            + '<button type="button" class="button button-primary button-small waec-create-draft" '
                            +   'data-title="' + escAttr(sp.title) + '" '
                            +   'data-category="' + escAttr(gap.suggested_category || '') + '" '
                            +   'data-outline="' + escAttr(sp.outline || '') + '">📝 Create Draft</button>'
                            + '</div></div>';
                    });
                }

                html += '</div>';
                $gaps.append(html);
            });
        }

        $('#waec-gap-results').show();
    }

    // ==========================================
    // UTILITY
    // ==========================================
    function esc(s) { if (!s) return ''; var d = document.createElement('div'); d.appendChild(document.createTextNode(s)); return d.innerHTML; }
    function escAttr(s) { return esc(s).replace(/"/g, '&quot;'); }

})(jQuery);