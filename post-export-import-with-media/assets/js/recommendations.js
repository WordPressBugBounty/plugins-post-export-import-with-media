/**
 * More Tools — ecosystem page.
 */
jQuery(document).ready(function ($) {
    'use strict';

    var $grid = $('#peiwm-recommendations-container');
    var $orbit = $('.peiwm-eco-orbit');
    var $progress = $('.peiwm-eco-progress');

    if (!$grid.length) {
        return;
    }

    if (typeof peiwmRecommendations === 'undefined') {
        showError('Configuration not found. Please refresh the page.');
        return;
    }

    $.ajax({
        url: peiwmRecommendations.ajaxUrl,
        type: 'POST',
        data: {
            action: 'fetch_recommendations',
            nonce: peiwmRecommendations.nonce
        },
        success: function (response) {
            if (response && response.success && response.data && response.data.html) {
                render(response.data);
            } else {
                showError((response && response.data && response.data.message) || 'Failed to load plugins.');
            }
        },
        error: function () {
            showError('Network error occurred. Please try again.');
        }
    });

    function render(data) {
        // Thickbox binds delegated handlers on body at load, so the new
        // a.thickbox links work as-is (calling tb_init again would double-open).
        $grid.html(data.html).addClass('is-loaded');

        buildOrbit(data.icons || []);
        updateProgress(data.installed, data.total);
        applyFilter($('.peiwm-eco-filter.is-active').data('filter') || 'all');
    }

    // Hero orbit: this plugin in the core, the other seven circling it.
    function buildOrbit(icons) {
        if (!$orbit.length || !icons.length) {
            return;
        }

        var $core = $orbit.find('.peiwm-eco-orbit__core');
        var $track = $orbit.find('.peiwm-eco-orbit__track').empty();
        var others = icons.filter(function (p) { return !p.current; });
        var current = icons.filter(function (p) { return p.current; })[0];

        if (current) {
            $core.find('img').remove();
            $core.append($('<img>', { src: current.icon, alt: '' }));
        }

        others.forEach(function (p, i) {
            var angle = (360 / others.length) * i;
            var $sat = $('<span class="peiwm-eco-orbit__sat">')
                .css({ '--a': angle + 'deg', '--accent': p.accent, '--d': (i * 0.08) + 's' })
                .attr('title', p.name)
                .append($('<img>', { src: p.icon, alt: '' }));
            $track.append($sat);
        });

        $orbit.addClass('is-ready');
    }

    function updateProgress(installed, total) {
        if (!$progress.length || !total) {
            return;
        }
        $progress.find('.peiwm-eco-progress__n').text(installed);
        $progress.find('strong').contents().last()[0].textContent = ' / ' + total;
        $progress.prop('hidden', false);
        // Next frame so the width transition runs.
        requestAnimationFrame(function () {
            $progress.find('.peiwm-eco-progress__bar span').css('width', Math.round((installed / total) * 100) + '%');
        });
    }

    // Category filters.
    $(document).on('click', '.peiwm-eco-filter', function () {
        var $btn = $(this);
        $('.peiwm-eco-filter').removeClass('is-active').attr('aria-selected', 'false');
        $btn.addClass('is-active').attr('aria-selected', 'true');
        applyFilter($btn.data('filter'));
    });

    function applyFilter(filter) {
        var visible = 0;
        $grid.find('.peiwm-eco-card').each(function () {
            var $card = $(this);
            var cat = $card.data('cat');
            var show = filter === 'all' || cat === filter || cat === 'all';
            $card.toggleClass('is-hidden', !show);
            if (show) {
                $card.css('--i', visible++);
            }
        });
        // Replay the entrance animation for the new set.
        $grid.removeClass('is-filtering');
        void $grid[0].offsetWidth;
        $grid.addClass('is-filtering');
    }

    // Keep the stack meter in sync after an in-place install via wp.updates.
    $(document).on('wp-plugin-install-success', function (e, response) {
        if (!response || !response.slug) {
            return;
        }
        var $card = $grid.find('.plugin-card-' + response.slug);
        if ($card.length && !$card.data('counted')) {
            $card.data('counted', true);
            var n = parseInt($progress.find('.peiwm-eco-progress__n').text(), 10) || 0;
            var total = $grid.find('.plugin-card').length;
            updateProgress(n + 1, total);
        }
    });

    function showError(message) {
        $grid.removeClass('is-loaded').html(
            '<div class="peiwm-eco-error">' +
                '<h3>Couldn’t load the plugins</h3>' +
                '<p>' + escapeHtml(message) + '</p>' +
                '<button type="button" class="peiwm-eco-retry" onclick="location.reload()">Try again</button>' +
            '</div>'
        );
    }

    function escapeHtml(text) {
        var map = { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#039;' };
        return String(text).replace(/[&<>"']/g, function (m) { return map[m]; });
    }
});
