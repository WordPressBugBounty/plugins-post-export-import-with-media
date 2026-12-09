/**
 * Remote Sync admin UI (live mode). Talks to peiwm-sync/v1/admin/* REST routes.
 *
 * @package Post_Export_Import_With_Media
 */
(function ($) {
    'use strict';

    var cfg = window.peiwmRemoteSync || {};
    var S = cfg.strings || {};
    var $app = $('#peiwm-rs-app');
    if (!$app.length || !cfg.restUrl) {
        return;
    }

    var state = { site: cfg.site || {}, peers: [], post_types: [], stats: {}, cron_ok: true, settings: { delay: 300 }, loopback_ok: true };
    var live = { delay: 300, choices: [0, 60, 120, 300, 600, 900, 1800, 3600], items: [], offset: 0, loaded: false, safety: true, undo: { count: 0, bytes: 0 } };
    var liveTimer = null, tickTimer = null;
    var openSettings = {};   // peer id => bool
    var pairKey = '';
    var transfer = { peerId: '', dir: 'import', type: 'post', search: '', status: '', page: 1, pages: 1, total: 0, items: [], selected: {}, types: [], running: false, results: [], progress: 0, error: '' };
    var activity = { peer: '', status: '', page: 1, items: [], total: 0 };
    var timer = null;
    var TAB_KEY = 'peiwmRsTab';
    var PER_PAGE = 20;

    // ---------- helpers ----------
    function t(key, def) { return S[key] || def; }
    function esc(v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function api(method, route, body) {
        var opts = {
            url: cfg.restUrl + route,
            method: method,
            headers: { 'X-WP-Nonce': cfg.nonce },
            dataType: 'json'
        };
        if (method === 'GET') {
            opts.data = body || {};
        } else if (method === 'DELETE') {
            opts.data = body || {};
        } else {
            opts.contentType = 'application/json; charset=utf-8';
            opts.data = JSON.stringify(body || {});
        }
        return $.ajax(opts);
    }
    function errMsg(xhr) {
        if (xhr && xhr.responseJSON && xhr.responseJSON.message) { return xhr.responseJSON.message; }
        if (xhr && xhr.statusText && xhr.statusText !== 'error') { return xhr.statusText; }
        return t('requestFailed', 'Request failed. Please try again.');
    }
    var noticeTimer = null;
    function notice(msg, type) {
        var $n = $('#peiwm-rs-notice');
        $n.removeClass('is-error is-ok').addClass(type === 'ok' ? 'is-ok' : 'is-error').text(msg).show();
        clearTimeout(noticeTimer);
        noticeTimer = setTimeout(function () { $n.fadeOut(200); }, type === 'ok' ? 4000 : 9000);
        $('html, body').animate({ scrollTop: Math.max(0, $app.offset().top - 60) }, 150);
    }
    function fail(xhr) { notice(errMsg(xhr), 'error'); }
    function rel(ts) {
        ts = parseInt(ts, 10);
        if (!ts) { return t('never', 'Never'); }
        var d = Math.max(0, Math.floor(Date.now() / 1000) - ts);
        if (d < 10) { return t('justNow', 'Just now'); }
        if (d < 60) { return d + 's ' + t('ago', 'ago'); }
        if (d < 3600) { return Math.floor(d / 60) + ' min ' + t('ago', 'ago'); }
        if (d < 86400) { return Math.floor(d / 3600) + ' h ' + t('ago', 'ago'); }
        return Math.floor(d / 86400) + ' d ' + t('ago', 'ago');
    }
    function relDate(v) {
        if (!v) { return ''; }
        if (/^\d+$/.test(String(v))) { return rel(v); }
        var ms = Date.parse(String(v).replace(' ', 'T') + (/[zZ]|[+-]\d\d:?\d\d$/.test(v) ? '' : 'Z'));
        return isNaN(ms) ? String(v) : rel(Math.floor(ms / 1000));
    }
    function busy($btn, on) { $btn.toggleClass('is-busy', !!on).prop('disabled', !!on); }
    function peerById(id) {
        for (var i = 0; i < state.peers.length; i++) { if (state.peers[i].id === id) { return state.peers[i]; } }
        return null;
    }
    function btn(cls, label, attrs) {
        return '<button type="button" class="btn ' + cls + ' peiwm-rs-btn" ' + (attrs || '') + '>' + esc(label) + '</button>';
    }
    function modeLabel(m) {
        return { two_way: t('modeTwoWay', 'Two-way'), send: t('modeSend', 'Send only'), receive: t('modeReceive', 'Receive only') }[m] || m;
    }
    function deliveryBadge(dir, v) {
        var label = v === 'push' ? t('realtime', 'Real-time') : (v === 'poll' ? t('polling', 'Polling') : t('off', 'Off'));
        var pre = dir === 'out' ? t('sending', 'Sending') : t('receiving', 'Receiving');
        return '<span class="peiwm-rs-badge ' + (v === 'off' ? 'is-muted' : 'is-info') + '">' + esc(pre + ': ' + label) + '</span>';
    }
    function peerStatus(p) {
        if (p.last_error) { return 'error'; }
        if (p.last_sync) { return 'ok'; }
        return 'idle';
    }

    // ---------- state ----------
    function loadState(cb) {
        return api('GET', 'admin/state').done(function (r) {
            state.site = r.site || state.site;
            state.peers = r.peers || [];
            state.post_types = r.post_types || [];
            state.stats = r.stats || {};
            state.cron_ok = r.cron_ok !== false;
            state.loopback_ok = r.loopback_ok !== false;
            if (r.settings && r.settings.delay !== undefined) { live.delay = parseInt(r.settings.delay, 10) || 0; }
            if (r.now) { live.offset = parseInt(r.now, 10) - Math.floor(Date.now() / 1000); }
            renderLive();
            renderHeader();
            renderPeers();
            fillPeerSelects();
            if (cb) { cb(); }
        }).fail(fail);
    }

    // ---------- live sync (delay + pending queue) ----------
    function delayLabel(sec) {
        sec = parseInt(sec, 10) || 0;
        if (sec === 0) { return t('instant', 'Instant'); }
        return (sec / 60) + ' ' + t('minShort', 'min');
    }
    function actionLabel(a) {
        return { upsert: t('actUpsert', 'Updated'), trash: t('actTrash', 'Trashed'), untrash: t('actUntrash', 'Restored'), delete: t('actDelete', 'Deleted') }[a] || a;
    }
    function fmtCountdown(sec) {
        sec = Math.max(0, sec);
        var m = Math.floor(sec / 60), s = sec % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }
    function fmtBytes(b) {
        b = parseInt(b, 10) || 0;
        if (b < 1024) { return b + ' B'; }
        if (b < 1048576) { return (b / 1024).toFixed(1) + ' KB'; }
        return (b / 1048576).toFixed(1) + ' MB';
    }
    function fmtLeft(sec) {
        sec = parseInt(sec, 10) || 0;
        var h = Math.floor(sec / 3600), m = Math.floor((sec % 3600) / 60);
        return h > 0 ? h + 'h ' + m + 'm' : m + 'm';
    }
    function serverNow() { return Math.floor(Date.now() / 1000) + live.offset; }
    function cronLine() {
        var u = String((state.site && state.site.url) || cfg.siteUrl || '').replace(/\/+$/, '');
        return '* * * * * wget -q -O - "' + u + '/wp-cron.php?doing_wp_cron" >/dev/null 2>&1';
    }
    function renderLive() {
        var $box = $('#peiwm-rs-live');
        if (!$box.length) { return; }
        var h = '<div class="peiwm-rs-card peiwm-rs-live-card"><h2>' + esc(t('liveSync', 'Live sync')) + '</h2>' +
            '<p>' + esc(t('liveSyncHelp', 'Changes are sent after a short delay, so a burst of edits becomes one push. Each new edit of the same post restarts the timer.')) + '</p>' +
            '<div class="peiwm-rs-delay-pills" role="radiogroup" aria-label="' + esc(t('liveDelay', 'Live sync delay')) + '">';
        $.each(live.choices, function (_, c) {
            var on = parseInt(c, 10) === live.delay;
            h += '<label class="peiwm-rs-delay-pill' + (on ? ' is-selected' : '') + '"><input type="radio" name="peiwm-rs-delay" value="' + esc(c) + '"' + (on ? ' checked' : '') + '>' + esc(delayLabel(c)) + '</label>';
        });
        h += '</div>';
        h += '<div class="peiwm-rs-safety">' +
            '<label class="peiwm-rs-check"><input type="checkbox" id="peiwm-rs-safety"' + (live.safety ? ' checked' : '') + '> <strong>' + esc(t('safetyMode', 'Safety mode')) + '</strong></label>' +
            '<p>' + esc(t('safetyHelp', 'Before another site changes a post here, keep a copy of the old version for 24 hours. Each change in Activity then gets a Revert button. Copies delete themselves after 24 hours.')) + '</p>' +
            (live.safety ? '<p class="peiwm-rs-safety-stat">' + esc(t('undoStat', 'Undo copies kept now:')) + ' ' + esc(String(live.undo.count || 0)) + ' (' + esc(fmtBytes(live.undo.bytes || 0)) + ')</p>' : '') +
            '</div>';
        if (state.loopback_ok) {
            h += '<div class="peiwm-rs-health is-ok"><span class="peiwm-rs-dot is-ok"></span> ' + esc(t('loopbackOk', 'Background delivery works on this server.')) + '</div>';
        } else {
            h += '<div class="peiwm-rs-health is-warn"><strong>' + esc(t('loopbackBad', 'This server cannot call itself in the background, so queued changes may be late.')) + '</strong> ' +
                esc(t('cronAdvice', 'Add this line to your server cron to keep live sync on time:')) +
                '<div class="peiwm-rs-cron-line"><code id="peiwm-rs-cron">' + esc(cronLine()) + '</code>' + btn('btn-ghost', t('copy', 'Copy'), 'data-act="copy-cron"') + '</div></div>';
        }
        $box.html(h + '</div>');
    }
    function renderQueue() {
        var $box = $('#peiwm-rs-queue');
        if (!$box.length) { return; }
        var h = '<div class="peiwm-rs-card peiwm-rs-queue-card"><div class="peiwm-rs-queue-head"><h2>' + esc(t('pendingLive', 'Pending live sync')) + '</h2>';
        if (live.items.length) {
            h += '<div class="peiwm-rs-actions">' + btn('btn-primary', t('pushAll', 'Push all now'), 'data-act="q-push-all"') + btn('btn-ghost', t('stopAll', 'Stop all'), 'data-act="q-stop-all"') + '</div>';
        }
        h += '</div>';
        if (!live.items.length) {
            h += '<div class="peiwm-rs-empty">' + esc(live.loaded ? t('queueEmpty', 'Nothing is waiting. Edits you make will appear here until they are sent.') : t('loading', 'Loading...')) + '</div>';
        } else {
            h += '<div class="peiwm-rs-table-wrap"><table class="peiwm-rs-table"><thead><tr><th>' + esc(t('title', 'Title')) + '</th><th>' + esc(t('action', 'Action')) + '</th><th>' + esc(t('sendsIn', 'Sends in')) + '</th><th></th></tr></thead><tbody>';
            $.each(live.items, function (_, it) {
                var title = it.title || t('untitled', '(no title)');
                var name = it.edit_link ? '<a href="' + esc(it.edit_link) + '">' + esc(title) + '</a>' : esc(title);
                h += '<tr data-type="' + esc(it.object_type) + '" data-id="' + esc(it.object_id) + '"><td>' + name + ' <span class="peiwm-rs-hint">#' + esc(it.object_id) + '</span></td>' +
                    '<td>' + esc(actionLabel(it.action)) + '</td>' +
                    '<td class="peiwm-rs-mono peiwm-rs-cd" data-due="' + esc(it.due_at) + '">' + esc(fmtCountdown(parseInt(it.due_at, 10) - serverNow())) + '</td>' +
                    '<td class="peiwm-rs-row-actions">' + btn('btn-ghost', t('pushNow', 'Push now'), 'data-act="q-push"') + btn('btn-ghost', t('stop', 'Stop'), 'data-act="q-stop"') + '</td></tr>';
            });
            h += '</tbody></table></div>';
        }
        $box.html(h + '</div>');
    }
    function tickCountdowns() {
        var n = serverNow();
        $('#peiwm-rs-queue .peiwm-rs-cd').each(function () {
            $(this).text(fmtCountdown(parseInt($(this).data('due'), 10) - n));
        });
    }
    function loadLive() {
        if (!$('#peiwm-rs-queue').length) { return $.Deferred().resolve().promise(); }
        return api('GET', 'admin/queue').done(function (r) {
            live.items = r.items || [];
            live.loaded = true;
            if (r.now) { live.offset = parseInt(r.now, 10) - Math.floor(Date.now() / 1000); }
            renderQueue();
        }).fail(function () { live.loaded = true; renderQueue(); });
    }
    function loadSettings() {
        if (!$('#peiwm-rs-live').length) { return; }
        api('GET', 'admin/settings').done(function (r) {
            if (r.delay_choices && r.delay_choices.length) { live.choices = r.delay_choices; }
            if (r.delay !== undefined) { live.delay = parseInt(r.delay, 10) || 0; }
            if (r.safety !== undefined) { live.safety = !!r.safety; }
            if (r.undo) { live.undo = r.undo; }
            renderLive();
        });
    }
    function startLive() {
        stopLive();
        loadLive();
        liveTimer = setInterval(function () { if (!document.hidden) { loadLive(); } }, 10000);
        tickTimer = setInterval(tickCountdowns, 1000);
    }
    function stopLive() {
        clearInterval(liveTimer); clearInterval(tickTimer); liveTimer = tickTimer = null;
    }
    $app.on('change', 'input[name="peiwm-rs-delay"]', function () {
        var v = parseInt($(this).val(), 10), prev = live.delay;
        live.delay = v; renderLive();
        api('POST', 'admin/settings', { delay: v }).done(function (r) {
            if (r && r.delay !== undefined) { live.delay = parseInt(r.delay, 10) || 0; }
            renderLive();
            notice(t('delaySaved', 'Live sync delay saved.'), 'ok');
        }).fail(function (xhr) { live.delay = prev; renderLive(); fail(xhr); });
    });
    $app.on('change', '#peiwm-rs-safety', function () {
        var on = $(this).is(':checked');
        if (!on && live.undo.count && !window.confirm(t('confirmSafetyOff', 'Turn off safety mode? The undo copies kept now will be deleted.'))) { $(this).prop('checked', true); return; }
        api('POST', 'admin/settings', { safety: on }).done(function (r) {
            live.safety = !!r.safety; if (r.undo) { live.undo = r.undo; }
            renderLive();
            notice(live.safety ? t('safetyOn', 'Safety mode is on.') : t('safetyOff', 'Safety mode is off.'), 'ok');
        }).fail(function (xhr) { renderLive(); fail(xhr); });
    });
    $app.on('click', '[data-act="copy-cron"]', function () {
        var $b = $(this), txt = $('#peiwm-rs-cron').text();
        var done = function () { var o = $b.text(); $b.text(t('copied', 'Copied!')); setTimeout(function () { $b.text(o); }, 1500); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(txt).then(done, function () { /* ignore */ });
        } else {
            var ta = document.createElement('textarea'); ta.value = txt; document.body.appendChild(ta); ta.select();
            try { document.execCommand('copy'); done(); } catch (e) { /* ignore */ }
            document.body.removeChild(ta);
        }
    });
    function queueAction(route, body, $b, okMsg) {
        busy($b, true);
        api('POST', route, body).done(function (r) {
            notice(okMsg(r), 'ok'); loadLive(); loadState();
        }).fail(fail).always(function () { busy($b, false); });
    }
    function rowBody($b) {
        var $tr = $b.closest('tr');
        return { post_id: parseInt($tr.data('id'), 10) };
    }
    $app.on('click', '[data-act="q-push"]', function () {
        queueAction('admin/queue/push-now', rowBody($(this)), $(this), function (r) { return r && r.ran ? summary(r.ran) : t('pushed', 'Pushed.'); });
    });
    $app.on('click', '[data-act="q-stop"]', function () {
        queueAction('admin/queue/cancel', rowBody($(this)), $(this), function () { return t('stopped', 'Pending change stopped. It will not be sent.'); });
    });
    $app.on('click', '[data-act="q-push-all"]', function () {
        queueAction('admin/queue/push-now', {}, $(this), function (r) { return r && r.ran ? summary(r.ran) : t('pushed', 'Pushed.'); });
    });
    $app.on('click', '[data-act="q-stop-all"]', function () {
        if (!window.confirm(t('confirmStopAll', 'Stop all pending changes? They will not be sent.'))) { return; }
        queueAction('admin/queue/cancel', {}, $(this), function () { return t('stoppedAll', 'All pending changes stopped.'); });
    });

    // ---------- header ----------
    function renderHeader() {
        var s = state.site || {};
        $('#peiwm-rs-site-chip').html(
            '<span class="peiwm-rs-chip"><strong>' + esc(t('thisSite', 'This site')) + ':</strong> ' + esc(s.name || cfg.siteName || '') + '</span>' +
            '<span class="peiwm-rs-chip peiwm-rs-mono">' + esc(s.url || cfg.siteUrl || '') + '</span>' +
            '<span class="peiwm-rs-chip peiwm-rs-mono">' + esc(t('siteId', 'Site ID')) + ': ' + esc(String(s.site_id || cfg.siteId || '').substr(0, 8)) + '</span>' +
            (s.local || cfg.isLocal ? '<span class="peiwm-rs-chip">' + esc(t('localSite', 'Local site')) + '</span>' : '') +
            (state.stats && state.stats.pending ? '<span class="peiwm-rs-chip">' + esc(state.stats.pending + ' ' + t('pending', 'pending')) + '</span>' : '') +
            (state.stats && state.stats.errors24h ? '<span class="peiwm-rs-chip" style="color:#b91c1c">' + esc(state.stats.errors24h + ' ' + t('errors24h', 'errors (24h)')) + '</span>' : '') +
            (state.cron_ok ? '' : '<span class="peiwm-rs-chip" style="color:#b45309">' + esc(t('cronWarn', 'WP-Cron looks disabled; background sync may be delayed')) + '</span>')
        );
    }

    // ---------- connected sites ----------
    function renderAddPanel() {
        var h = '<div class="peiwm-rs-card peiwm-rs-add"><h2>' + esc(t('addSite', 'Add a site')) + '</h2><div class="peiwm-rs-grid-2">' +
            '<div class="peiwm-rs-subcard"><h3>' + esc(t('genKey', 'Generate connection key')) + '</h3>' +
            '<p>' + esc(t('genKeyHelp', 'Create a key on this site, then paste it into the other site.')) + '</p>' +
            btn('btn-ghost', t('generate', 'Generate key'), 'data-act="gen-key"') +
            '<div id="peiwm-rs-key-out" style="width:100%;' + (pairKey ? '' : 'display:none') + '">' +
            '<div class="peiwm-rs-row"><textarea class="peiwm-rs-textarea" id="peiwm-rs-key" rows="3" readonly>' + esc(pairKey) + '</textarea>' +
            btn('btn-ghost', t('copy', 'Copy'), 'data-act="copy-key"') + '</div>' +
            '<div class="peiwm-rs-hint">' + esc(t('keyNote', 'Valid for 24 hours and can be used once.')) + '</div></div></div>' +
            '<div class="peiwm-rs-subcard"><h3>' + esc(t('pasteKey', 'Paste a key from another site')) + '</h3>' +
            '<textarea class="peiwm-rs-textarea" id="peiwm-rs-paste" rows="3" placeholder="PEIWMSYNC1...."></textarea>' +
            modeCards('peiwm-rs-paste-mode', 'two_way', '') + btn('btn-primary', t('connect', 'Connect'), 'data-act="connect"') + '</div>' +
            '</div>' +
            '<div class="peiwm-rs-note"><span class="peiwm-rs-note-icon" aria-hidden="true">i</span><div>' +
            '<strong>' + esc(t('localHintTitle', 'Connecting a local site?')) + '</strong>' +
            '<p>' + esc(t('localHint', 'Generate the key on the live site and paste it into the local site. The live site cannot reach your computer, so the local site collects its changes automatically.')) + '</p>' +
            '<p><a href="#" class="peiwm-rs-link" data-rs-goto-guide="1">' + esc(t('readGuide', 'Read the full guide')) + ' &rarr;</a></p>' +
            '</div></div>' +
            '</div>';
        $('#peiwm-rs-add').html(h);
    }

    function peerCard(p) {
        var st = peerStatus(p);
        var open = !!openSettings[p.id];
        var h = '<div class="peiwm-rs-card peiwm-rs-peer" data-id="' + esc(p.id) + '">' +
            '<div class="peiwm-rs-peer-head"><span class="peiwm-rs-dot is-' + st + '" title="' + esc(st) + '"></span><div>' +
            '<strong class="peiwm-rs-peer-name">' + esc(p.name) + '</strong><span class="peiwm-rs-peer-url">(' + esc(String(p.url || '').replace(/^https?:\/\//, '')) + ')</span></div></div>' +
            '<div class="peiwm-rs-badges"><span class="peiwm-rs-badge">' + esc(modeLabel(p.mode)) + '</span>' +
            deliveryBadge('out', p.delivery_out) + deliveryBadge('in', p.delivery_in) +
            (p.enabled === false ? '<span class="peiwm-rs-badge is-warn">' + esc(t('paused', 'Paused')) + '</span>' : '') +
            '<span class="peiwm-rs-badge is-muted">' + esc(t('lastSync', 'Last sync') + ': ' + rel(p.last_sync)) + '</span>' +
            '<span class="peiwm-rs-badge is-muted">' + esc((p.pending || 0) + ' ' + t('pending', 'pending')) + '</span></div>' +
            (p.last_error ? '<p class="peiwm-rs-error-text">' + esc(p.last_error) + '</p>' : '') +
            '<div class="peiwm-rs-actions">' +
            btn('btn-ghost', t('syncNow', 'Sync now'), 'data-act="peer-run"') +
            btn('btn-ghost', t('test', 'Test'), 'data-act="peer-test"') +
            btn('btn-ghost', open ? t('hideSettings', 'Hide settings') : t('settings', 'Settings'), 'data-act="peer-settings"') +
            btn('btn-ghost', t('fullResync', 'Full resync'), 'data-act="peer-resync"') +
            btn('btn-danger', t('disconnect', 'Disconnect'), 'data-act="peer-remove"') +
            '</div>' + (open ? settingsForm(p) : '') + '</div>';
        return h;
    }

    function chk(name, label, on, extra) {
        return '<label class="peiwm-rs-check"><input type="checkbox" data-f="' + name + '"' + (on ? ' checked' : '') + '> ' + esc(label) + '</label>' + (extra || '');
    }
    function opt(v, label, cur) { return '<option value="' + esc(v) + '"' + (v === cur ? ' selected' : '') + '>' + esc(label) + '</option>'; }

    // Selectable direction cards (radio group). `group` makes radio names unique per form.
    function modeCards(group, selected, dataF) {
        var modes = [
            ['two_way', '⇄', t('modeTwoWay', 'Two-way'), t('modeTwoWayDesc', 'Changes flow in both directions.')],
            ['send', '→', t('modeSend', 'Send only'), t('modeSendDesc', 'This site sends changes, never receives.')],
            ['receive', '←', t('modeReceive', 'Receive only'), t('modeReceiveDesc', 'This site receives changes, never sends.')]
        ];
        selected = selected || 'two_way';
        var h = '<div class="peiwm-rs-mode-cards" role="radiogroup" aria-label="' + esc(t('direction', 'Direction')) + '">';
        $.each(modes, function (_, m) {
            var on = m[0] === selected;
            h += '<label class="peiwm-rs-mode-card' + (on ? ' is-selected' : '') + '">' +
                '<input type="radio" class="screen-reader-text" name="' + esc(group) + '" value="' + m[0] + '"' + (dataF ? ' data-f="' + dataF + '"' : '') + (on ? ' checked' : '') + '>' +
                '<span class="peiwm-rs-mode-icon" aria-hidden="true">' + m[1] + '</span>' +
                '<span class="peiwm-rs-mode-text"><strong>' + esc(m[2]) + '</strong><span>' + esc(m[3]) + '</span></span>' +
                '<span class="peiwm-rs-mode-check" aria-hidden="true"></span></label>';
        });
        return h + '</div>';
    }

    function settingsForm(p) {
        var types = '';
        $.each(state.post_types, function (_, pt) {
            types += '<label class="peiwm-rs-check"><input type="checkbox" data-f="pt" value="' + esc(pt.name) + '"' + ($.inArray(pt.name, p.post_types || []) > -1 ? ' checked' : '') + '> ' + esc(pt.label) + '</label>';
        });
        return '<div class="peiwm-rs-settings" data-id="' + esc(p.id) + '">' +
            '<div class="peiwm-rs-field"><label class="peiwm-rs-label">' + esc(t('siteName', 'Display name')) + '</label><input type="text" class="peiwm-rs-input" data-f="name" value="' + esc(p.name) + '"></div>' +
            '<div class="peiwm-rs-field is-wide"><label class="peiwm-rs-label">' + esc(t('direction', 'Direction')) + '</label>' + modeCards('peiwm-rs-mode-' + p.id, p.mode, 'mode') + '</div>' +
            '<div class="peiwm-rs-field is-wide"><div class="peiwm-rs-toggles">' +
            chk('auto_sync', t('autoSync', 'Auto-sync'), p.auto_sync) + chk('enabled', t('enabled', 'Enabled'), p.enabled !== false) + '</div></div>' +
            '<div class="peiwm-rs-field is-wide"><label class="peiwm-rs-label">' + esc(t('postTypes', 'Post types to sync')) + '</label><div class="peiwm-rs-types">' + types + '</div></div>' +
            '<div class="peiwm-rs-field is-wide"><div class="peiwm-rs-toggles">' +
            chk('sync_media', t('syncMedia', 'Sync media files'), p.sync_media) +
            chk('sync_trash', t('syncTrash', 'Sync trash and restore'), p.sync_trash) +
            chk('sync_deletes', t('syncDeletes', 'Sync permanent deletes'), p.sync_deletes) + '</div>' +
            '<div class="peiwm-rs-warn">' + esc(t('deleteWarn', 'Warning: with permanent deletes on, deleting a post here also deletes it on the other site, and it cannot be undone.')) + '</div></div>' +
            '<div class="peiwm-rs-field"><label class="peiwm-rs-label">' + esc(t('statusMode', 'Status of new posts')) + '</label><select class="peiwm-rs-select" data-f="status_mode">' +
            opt('keep', t('statusKeep', 'Keep the original status'), p.status_mode) + opt('draft', t('statusDraft', 'Always create as draft'), p.status_mode) + '</select></div>' +
            '<div class="peiwm-rs-field"><label class="peiwm-rs-label">' + esc(t('conflict', 'If both sites changed a post')) + '</label><select class="peiwm-rs-select" data-f="conflict">' +
            opt('newest', t('conflictNewest', 'Newest edit wins'), p.conflict) + opt('peer_wins', t('conflictPeer', 'The other site wins'), p.conflict) + opt('local_wins', t('conflictLocal', 'This site wins'), p.conflict) + '</select></div>' +
            '<div class="peiwm-rs-field is-wide">' + btn('btn-primary', t('saveSettings', 'Save settings'), 'data-act="peer-save"') + '</div></div>';
    }

    function renderPeers() {
        var $box = $('#peiwm-rs-peers');
        if (!state.peers.length) {
            $box.html('<div class="peiwm-rs-card"><div class="peiwm-rs-empty">' + esc(t('noPeers', 'No sites connected yet. Generate a key on one site and paste it on the other to get started.')) + '</div></div>');
            return;
        }
        var h = '';
        $.each(state.peers, function (_, p) { h += peerCard(p); });
        $box.html(h);
    }

    function collectSettings($form) {
        var d = { post_types: [] };
        $form.find('[data-f]').each(function () {
            var $f = $(this), k = $f.data('f');
            if (k === 'pt') { if ($f.is(':checked')) { d.post_types.push($f.val()); } return; }
            if ($f.is(':radio')) { if ($f.is(':checked')) { d[k] = $f.val(); } return; }
            if ($f.is(':checkbox')) { d[k] = $f.is(':checked'); } else { d[k] = $f.val(); }
        });
        return d;
    }

    // Mode cards: move the selected state with the radio.
    $app.on('change', '.peiwm-rs-mode-card input', function () {
        var $g = $(this).closest('.peiwm-rs-mode-cards');
        $g.find('.peiwm-rs-mode-card').removeClass('is-selected');
        $(this).closest('.peiwm-rs-mode-card').addClass('is-selected');
    });

    // ---------- connected-sites events ----------
    $app.on('click', '[data-act="gen-key"]', function () {
        var $b = $(this); busy($b, true);
        api('POST', 'admin/pair-key', {}).done(function (r) {
            pairKey = r.key || '';
            $('#peiwm-rs-key').val(pairKey);
            $('#peiwm-rs-key-out').show();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $app.on('click', '[data-act="copy-key"]', function () {
        var $b = $(this), el = document.getElementById('peiwm-rs-key');
        var done = function () { var o = $b.text(); $b.text(t('copied', 'Copied!')); setTimeout(function () { $b.text(o); }, 1500); };
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(el.value).then(done, function () { el.select(); document.execCommand('copy'); done(); });
        } else { el.select(); document.execCommand('copy'); done(); }
    });
    $app.on('click', '[data-act="connect"]', function () {
        var key = $.trim($('#peiwm-rs-paste').val());
        if (!key) { notice(t('needKey', 'Paste a connection key first.'), 'error'); return; }
        var $b = $(this); busy($b, true);
        api('POST', 'admin/connect', { key: key, mode: $('input[name="peiwm-rs-paste-mode"]:checked').val() || 'two_way' }).done(function () {
            $('#peiwm-rs-paste').val('');
            notice(t('connected', 'Site connected.'), 'ok');
            loadState();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $app.on('click', '[data-act="peer-run"]', function () {
        var id = $(this).closest('.peiwm-rs-peer').data('id'), $b = $(this); busy($b, true);
        api('POST', 'admin/run', { peer_id: id }).done(function (r) {
            notice(summary(r), 'ok'); loadState();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $app.on('click', '[data-act="peer-test"]', function () {
        var id = $(this).closest('.peiwm-rs-peer').data('id'), $b = $(this); busy($b, true);
        api('POST', 'admin/peers/' + id + '/test', {}).done(function (r) {
            var rn = r.remote && r.remote.name ? ' (' + r.remote.name + (r.remote.version ? ' v' + r.remote.version : '') + ')' : '';
            if (r.ok === false) { notice(r.message || t('testFailed', 'Connection test failed.'), 'error'); }
            else { notice(t('testOk', 'Connection OK') + ' - ' + (r.latency_ms || 0) + ' ms' + rn, 'ok'); }
            loadState();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $app.on('click', '[data-act="peer-settings"]', function () {
        var id = $(this).closest('.peiwm-rs-peer').data('id');
        openSettings[id] = !openSettings[id];
        renderPeers();
    });
    $app.on('click', '[data-act="peer-save"]', function () {
        var $form = $(this).closest('.peiwm-rs-settings'), id = $form.data('id'), $b = $(this);
        busy($b, true);
        api('POST', 'admin/peers/' + id, collectSettings($form)).done(function () {
            notice(t('saved', 'Settings saved.'), 'ok'); loadState();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $app.on('click', '[data-act="peer-resync"]', function () {
        var id = $(this).closest('.peiwm-rs-peer').data('id'), $b = $(this);
        if (!window.confirm(t('confirmResync', 'Queue every selected post for this site again? This can take a while on large sites.'))) { return; }
        busy($b, true);
        api('POST', 'admin/resync', { peer_id: id }).done(function (r) {
            notice((r.queued || 0) + ' ' + t('queued', 'items queued for sync.'), 'ok'); loadState();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $app.on('click', '[data-act="peer-remove"]', function () {
        var id = $(this).closest('.peiwm-rs-peer').data('id'), $b = $(this);
        if (!window.confirm(t('confirmDisconnect', 'Disconnect this site? Posts already synced stay in place, but they will stop syncing.'))) { return; }
        busy($b, true);
        api('DELETE', 'admin/peers/' + id).done(function () {
            delete openSettings[id]; notice(t('disconnected', 'Site disconnected.'), 'ok'); loadState();
        }).fail(fail).always(function () { busy($b, false); });
    });
    $('#peiwm-rs-sync-now').on('click', function () {
        var $b = $(this); busy($b, true);
        api('POST', 'admin/run', {}).done(function (r) {
            notice(summary(r), 'ok'); loadState(); if (currentTab() === 'activity') { loadActivity(); }
        }).fail(fail).always(function () { busy($b, false); });
    });
    function summary(r) {
        r = r || {};
        return t('syncDone', 'Sync finished') + ': ' + (r.sent || 0) + ' ' + t('sent', 'sent') + ', ' + (r.received || 0) + ' ' + t('received', 'received') +
            (r.errors ? ', ' + r.errors + ' ' + t('errorsWord', 'errors') : '') + (r.remaining ? ' (' + t('moreQueued', 'more queued') + ')' : '');
    }

    // ---------- import & push ----------
    function peerOptions(cur) {
        var h = '';
        $.each(state.peers, function (_, p) { h += opt(p.id, p.name + ' (' + String(p.url || '').replace(/^https?:\/\//, '') + ')', cur); });
        return h;
    }
    function typeOptions() {
        var list = transfer.dir === 'import' ? transfer.types : state.post_types, h = '';
        $.each(list || [], function (_, pt) { h += opt(pt.name, pt.label + (pt.count !== undefined ? ' (' + pt.count + ')' : ''), transfer.type); });
        return h || opt('post', t('posts', 'Posts'), transfer.type);
    }

    // Which transfer directions this connection allows (this site's side of the pairing).
    function allowedDirs(p) {
        var mode = (p && p.mode) || 'two_way';
        if (mode === 'send') { return ['push']; }
        if (mode === 'receive') { return ['import']; }
        return ['import', 'push'];
    }
    function syncTransferPeer() {
        if (!transfer.peerId || !peerById(transfer.peerId)) { transfer.peerId = state.peers.length ? state.peers[0].id : ''; }
        var dirs = allowedDirs(peerById(transfer.peerId));
        if (dirs.indexOf(transfer.dir) === -1) { transfer.dir = dirs[0]; transfer.type = 'post'; }
    }
    function modeNote(p) {
        var name = (p && (p.name || p.url)) || '';
        if (!p || p.mode === 'two_way' || !p.mode) { return ''; }
        var lead = p.mode === 'send'
            ? t('sendOnlyLead', 'This site sends to %s (Send only).').replace('%s', name)
            : t('receiveOnlyLead', 'This site receives from %s (Receive only).').replace('%s', name);
        var body = p.mode === 'send'
            ? t('sendOnlyBody', 'You can push posts to it, but not import from it. To import too, set the Direction to Two-way in this site\'s Settings and on the other site, or disconnect and connect again with Two-way.')
            : t('receiveOnlyBody', 'You can import posts from it, but not push to it. To push too, set the Direction to Two-way in this site\'s Settings and on the other site, or disconnect and connect again with Two-way.');
        return '<div class="peiwm-rs-note"><span class="peiwm-rs-note-icon" aria-hidden="true">i</span><div><strong>' + esc(lead) + '</strong><p>' + esc(body) + '</p></div></div>';
    }
    function dirButton(dir, label, dirs) {
        var ok = dirs.indexOf(dir) !== -1;
        return '<button type="button" data-dir="' + dir + '" class="' + (transfer.dir === dir ? 'is-active' : '') + '"' +
            (ok ? '' : ' disabled title="' + esc(t('dirOff', 'Not allowed by this connection\'s direction')) + '"') + '>' + esc(label) + '</button>';
    }

    function renderTransfer() {
        var $box = $('#peiwm-rs-transfer');
        if (!state.peers.length) {
            $box.html('<div class="peiwm-rs-card"><div class="peiwm-rs-empty">' + esc(t('noPeersTransfer', 'Connect a site first to import or push posts.')) + '</div></div>');
            return;
        }
        syncTransferPeer();
        var tp = peerById(transfer.peerId), dirs = allowedDirs(tp);
        var h = '<div class="peiwm-rs-card"><div class="peiwm-rs-toolbar">' +
            '<select class="peiwm-rs-select" id="peiwm-rs-t-peer">' + peerOptions(transfer.peerId) + '</select>' +
            '<div class="peiwm-rs-seg">' + dirButton('import', t('importFrom', 'Import from site'), dirs) + dirButton('push', t('pushTo', 'Push to site'), dirs) + '</div>' +
            '<select class="peiwm-rs-select" id="peiwm-rs-t-type">' + typeOptions() + '</select>' +
            '<input type="search" class="peiwm-rs-input" id="peiwm-rs-t-search" placeholder="' + esc(t('search', 'Search...')) + '" value="' + esc(transfer.search) + '">' +
            '<select class="peiwm-rs-select" id="peiwm-rs-t-status">' +
            opt('', t('anyStatus', 'Any status'), transfer.status) + opt('publish', t('published', 'Published'), transfer.status) + opt('draft', t('draft', 'Draft'), transfer.status) +
            opt('pending', t('pendingReview', 'Pending'), transfer.status) + opt('private', t('private', 'Private'), transfer.status) + '</select>' +
            btn('btn-ghost', t('search', 'Search'), 'data-act="t-search"') + '</div>' +
            modeNote(tp) +
            '<div id="peiwm-rs-t-list"></div></div>';
        $box.html(h);
        renderTransferList();
    }

    function renderTransferList() {
        var $l = $('#peiwm-rs-t-list');
        if (!$l.length) { return; }
        var h = '';
        if (transfer.loading) {
            h = '<div class="peiwm-rs-empty">' + esc(t('loading', 'Loading...')) + '</div>';
        } else if (transfer.error) {
            h = '<div class="peiwm-rs-note is-error"><span class="peiwm-rs-note-icon" aria-hidden="true">!</span><div><strong>' +
                esc(transfer.dir === 'import' ? t('listFailedImport', 'Could not load posts from the other site') : t('listFailed', 'Could not load posts')) + '</strong><p>' + esc(transfer.error) + '</p></div></div>';
        } else if (!transfer.items.length) {
            h = '<div class="peiwm-rs-empty">' + esc(t('noItems', 'No items found.')) + '</div>';
        } else {
            var allSel = true;
            h = '<div class="peiwm-rs-table-wrap"><table class="peiwm-rs-table"><thead><tr><th style="width:28px"><input type="checkbox" id="peiwm-rs-t-all"></th><th>' + esc(t('title', 'Title')) + '</th><th>' + esc(t('type', 'Type')) + '</th><th>' + esc(t('status', 'Status')) + '</th><th>' + esc(t('modified', 'Modified')) + '</th><th></th></tr></thead><tbody>';
            $.each(transfer.items, function (_, it) {
                var linked = transfer.dir === 'import' ? it.linked_local_id : it.linked_remote_id;
                var on = !!transfer.selected[it.id];
                if (!on) { allSel = false; }
                h += '<tr><td><input type="checkbox" class="peiwm-rs-t-item" value="' + esc(it.id) + '"' + (on ? ' checked' : '') + '></td>' +
                    '<td>' + esc(it.title || t('untitled', '(no title)')) + ' <span class="peiwm-rs-hint">#' + esc(it.id) + '</span></td>' +
                    '<td>' + esc(it.type) + '</td><td>' + esc(it.status) + '</td><td>' + esc(relDate(it.modified)) + '</td>' +
                    '<td>' + (linked ? '<span class="peiwm-rs-badge is-ok">' + esc(t('alreadyLinked', 'Already linked')) + '</span>' : '') + '</td></tr>';
            });
            h += '</tbody></table></div>';
            h += '<div class="peiwm-rs-pager"><span>' + esc(transfer.total + ' ' + t('items', 'items')) + ' - ' + esc(t('page', 'Page')) + ' ' + transfer.page + '/' + Math.max(1, transfer.pages) + '</span>' +
                btn('btn-ghost', t('prev', 'Prev'), 'data-act="t-prev"' + (transfer.page <= 1 ? ' disabled' : '')) +
                btn('btn-ghost', t('next', 'Next'), 'data-act="t-next"' + (transfer.page >= transfer.pages ? ' disabled' : '')) + '</div>';
            h += '<div class="peiwm-rs-actions">' +
                btn('btn-primary', (transfer.dir === 'import' ? t('importSelected', 'Import selected') : t('pushSelected', 'Push selected')) + ' (' + selectedIds().length + ')', 'data-act="t-run"' + (transfer.running ? ' disabled' : '')) + '</div>';
        }
        h += '<div id="peiwm-rs-t-progress">' + progressHtml() + '</div>';
        $l.html(h);
        if (transfer.items.length) {
            $('#peiwm-rs-t-all').prop('checked', allSelectedOnPage());
        }
    }
    function allSelectedOnPage() {
        if (!transfer.items.length) { return false; }
        for (var i = 0; i < transfer.items.length; i++) { if (!transfer.selected[transfer.items[i].id]) { return false; } }
        return true;
    }
    function selectedIds() { return $.map(transfer.selected, function (v, k) { return v ? parseInt(k, 10) : null; }); }
    function progressHtml() {
        if (!transfer.running && !transfer.results.length) { return ''; }
        var h = '<div class="peiwm-rs-progress"><span style="width:' + transfer.progress + '%"></span></div>';
        if (transfer.results.length) {
            h += '<ul class="peiwm-rs-results">';
            $.each(transfer.results, function (_, r) {
                var st = r.status === 'ok' || r.status === 'success' ? 'ok' : (r.status === 'skipped' ? 'skipped' : 'error');
                h += '<li><span class="peiwm-rs-dot is-' + st + '"></span><span>' + (r.title ? '<strong>' + esc(r.title) + '</strong> ' : '') + '#' + esc(r.remote_id || r.local_id || r.id || '') + ' ' + esc(r.action || '') + (r.message ? ' - ' + esc(r.message) : '') + '</span></li>';
            });
            h += '</ul>';
        }
        return h;
    }

    function loadTypes() {
        if (transfer.dir !== 'import') { transfer.types = []; return $.Deferred().resolve().promise(); }
        return api('POST', 'admin/remote-types', { peer_id: transfer.peerId }).done(function (r) {
            transfer.types = r.types || [];
            var found = false;
            $.each(transfer.types, function (_, x) { if (x.name === transfer.type) { found = true; } });
            if (!found && transfer.types.length) { transfer.type = transfer.types[0].name; }
        }).fail(function (xhr) { transfer.types = []; transfer.error = errMsg(xhr); });
    }
    function loadList() {
        if (!transfer.peerId) { return; }
        transfer.loading = true; transfer.error = ''; renderTransferList();
        var route = transfer.dir === 'import' ? 'admin/browse' : 'admin/local-browse';
        api('POST', route, { peer_id: transfer.peerId, post_type: transfer.type, search: transfer.search, status: transfer.status, page: transfer.page, per_page: PER_PAGE }).done(function (r) {
            transfer.items = r.items || []; transfer.total = r.total || 0; transfer.pages = r.pages || Math.max(1, Math.ceil(transfer.total / PER_PAGE));
        }).fail(function (xhr) { transfer.items = []; transfer.total = 0; transfer.pages = 1; transfer.error = errMsg(xhr); })
          .always(function () { transfer.loading = false; renderTransferList(); });
    }
    function reloadTransfer(full) {
        syncTransferPeer();
        transfer.page = 1; transfer.selected = {}; transfer.results = []; transfer.progress = 0; transfer.error = '';
        if (full) {
            loadTypes().always(function () { renderTransfer(); loadList(); });
        } else { loadList(); }
    }

    $app.on('change', '#peiwm-rs-t-peer', function () { transfer.peerId = $(this).val(); reloadTransfer(true); });
    $app.on('change', '#peiwm-rs-t-type', function () { transfer.type = $(this).val(); reloadTransfer(false); });
    $app.on('change', '#peiwm-rs-t-status', function () { transfer.status = $(this).val(); reloadTransfer(false); });
    $app.on('keydown', '#peiwm-rs-t-search', function (e) { if (e.which === 13) { transfer.search = $(this).val(); reloadTransfer(false); } });
    $app.on('click', '[data-act="t-search"]', function () { transfer.search = $('#peiwm-rs-t-search').val(); reloadTransfer(false); });
    $app.on('click', '.peiwm-rs-seg [data-dir]', function () {
        var d = $(this).data('dir');
        if (d === transfer.dir || $(this).prop('disabled')) { return; }
        transfer.dir = d; transfer.type = 'post'; reloadTransfer(true);
    });
    $app.on('change', '#peiwm-rs-t-all', function () {
        var on = $(this).is(':checked');
        $.each(transfer.items, function (_, it) { if (on) { transfer.selected[it.id] = true; } else { delete transfer.selected[it.id]; } });
        renderTransferList();
    });
    $app.on('change', '.peiwm-rs-t-item', function () {
        var id = $(this).val();
        if ($(this).is(':checked')) { transfer.selected[id] = true; } else { delete transfer.selected[id]; }
        renderTransferList();
    });
    $app.on('click', '[data-act="t-prev"]', function () { if (transfer.page > 1) { transfer.page--; loadList(); } });
    $app.on('click', '[data-act="t-next"]', function () { if (transfer.page < transfer.pages) { transfer.page++; loadList(); } });
    $app.on('click', '[data-act="t-run"]', function () {
        var ids = selectedIds();
        if (!ids.length) { notice(t('selectItems', 'Select at least one item.'), 'error'); return; }
        var route = transfer.dir === 'import' ? 'admin/pull' : 'admin/push';
        var chunks = [];
        for (var i = 0; i < ids.length; i += 5) { chunks.push(ids.slice(i, i + 5)); }
        transfer.running = true; transfer.results = []; transfer.progress = 0;
        renderTransferList();
        var done = 0;
        (function next() {
            if (!chunks.length) {
                transfer.running = false; transfer.progress = 100; transfer.selected = {};
                renderTransferList(); loadState();
                return;
            }
            var batch = chunks.shift();
            api('POST', route, { peer_id: transfer.peerId, ids: batch }).done(function (r) {
                transfer.results = transfer.results.concat(r.results || []);
            }).fail(function (xhr) {
                var m = errMsg(xhr);
                $.each(batch, function (_, id) { transfer.results.push({ id: id, status: 'error', action: t('failed', 'failed'), message: m }); });
            }).always(function () {
                done += batch.length; transfer.progress = Math.round(done / ids.length * 100);
                $('#peiwm-rs-t-progress').html(progressHtml());
                next();
            });
        })();
    });

    // ---------- activity ----------
    function renderActivityShell() {
        var h = '<div class="peiwm-rs-card"><div class="peiwm-rs-toolbar">' +
            '<select class="peiwm-rs-select" id="peiwm-rs-a-peer"><option value="">' + esc(t('allSites', 'All sites')) + '</option>' + peerOptions(activity.peer) + '</select>' +
            '<select class="peiwm-rs-select" id="peiwm-rs-a-status">' + opt('', t('allStatuses', 'All statuses'), activity.status) + opt('ok', t('ok', 'OK'), activity.status) + opt('skipped', t('skipped', 'Skipped'), activity.status) + opt('error', t('error', 'Error'), activity.status) + '</select>' +
            btn('btn-ghost', t('refresh', 'Refresh'), 'data-act="a-refresh"') + btn('btn-danger', t('clearLog', 'Clear log'), 'data-act="a-clear"') +
            '</div><div id="peiwm-rs-a-list"></div></div>';
        $('#peiwm-rs-activity').html(h);
        renderActivityList();
    }
    function renderActivityList() {
        var $l = $('#peiwm-rs-a-list');
        if (!$l.length) { return; }
        if (!activity.items.length) { $l.html('<div class="peiwm-rs-empty">' + esc(t('noActivity', 'No activity yet.')) + '</div>'); return; }
        var h = '<div class="peiwm-rs-table-wrap"><table class="peiwm-rs-table"><thead><tr><th></th><th>' + esc(t('direction2', 'Direction')) + '</th><th>' + esc(t('item', 'Item')) + '</th><th>' + esc(t('action', 'Action')) + '</th><th>' + esc(t('site', 'Site')) + '</th><th>' + esc(t('message', 'Message')) + '</th><th>' + esc(t('when', 'When')) + '</th><th></th></tr></thead><tbody>';
        $.each(activity.items, function (_, r) {
            var p = peerById(r.peer_id);
            var st = r.status === 'ok' ? 'ok' : (r.status === 'skipped' ? 'skipped' : 'error');
            h += '<tr><td><span class="peiwm-rs-dot is-' + st + '"></span></td><td>' + esc(r.direction === 'in' ? t('in', 'In') : t('out', 'Out')) + '</td><td>' + esc(r.title || ('#' + (r.local_id || r.remote_id))) + '</td><td>' + esc(r.action) + '</td><td>' + esc(p ? p.name : r.peer_name || '') + '</td><td>' + esc(r.message || '') + '</td><td title="' + esc(r.created_at) + '">' + esc(relDate(r.created_at)) + '</td><td class="peiwm-rs-row-actions">' +
                (r.can_revert ? '<button type="button" class="btn btn-ghost peiwm-rs-btn" data-act="a-revert" data-id="' + esc(r.id) + '" title="' + esc(t('revertLeft', 'Undo copy kept for another') + ' ' + fmtLeft(r.revert_left)) + '">' + esc(t('revert', 'Revert')) + '</button>' : '') +
                '</td></tr>';
        });
        h += '</tbody></table></div>';
        var pages = Math.max(1, Math.ceil(activity.total / 50));
        h += '<div class="peiwm-rs-pager"><span>' + esc(activity.total + ' ' + t('items', 'items')) + ' - ' + esc(t('page', 'Page')) + ' ' + activity.page + '/' + pages + '</span>' +
            btn('btn-ghost', t('prev', 'Prev'), 'data-act="a-prev"' + (activity.page <= 1 ? ' disabled' : '')) +
            btn('btn-ghost', t('next', 'Next'), 'data-act="a-next"' + (activity.page >= pages ? ' disabled' : '')) + '</div>';
        $l.html(h);
    }
    function loadActivity() {
        return api('GET', 'admin/log', { peer_id: activity.peer, status: activity.status, page: activity.page }).done(function (r) {
            activity.items = r.items || []; activity.total = r.total || 0; renderActivityList();
        }).fail(fail);
    }
    $app.on('change', '#peiwm-rs-a-peer', function () { activity.peer = $(this).val(); activity.page = 1; loadActivity(); });
    $app.on('change', '#peiwm-rs-a-status', function () { activity.status = $(this).val(); activity.page = 1; loadActivity(); });
    $app.on('click', '[data-act="a-refresh"]', function () { loadActivity(); });
    $app.on('click', '[data-act="a-prev"]', function () { if (activity.page > 1) { activity.page--; loadActivity(); } });
    $app.on('click', '[data-act="a-next"]', function () { activity.page++; loadActivity(); });
    $app.on('click', '[data-act="a-revert"]', function () {
        var $b = $(this);
        if (!window.confirm(t('confirmRevert', 'Revert this post to how it was before this sync? This changes this site only.'))) { return; }
        busy($b, true);
        api('POST', 'admin/log/revert', { id: parseInt($b.data('id'), 10) }).done(function () {
            notice(t('reverted', 'Post reverted.'), 'ok'); loadActivity(); loadSettings();
        }).fail(function (xhr) { busy($b, false); fail(xhr); loadActivity(); });
    });
    $app.on('click', '[data-act="a-clear"]', function () {
        if (!window.confirm(t('confirmClear', 'Clear the whole activity log? Undo copies for reverting changes are deleted too.'))) { return; }
        api('DELETE', 'admin/log').done(function () { activity.items = []; activity.total = 0; activity.page = 1; renderActivityList(); }).fail(fail);
    });

    function fillPeerSelects() {
        if ($('#peiwm-rs-t-peer').length) { $('#peiwm-rs-t-peer').html(peerOptions(transfer.peerId)); }
        if ($('#peiwm-rs-a-peer').length) { $('#peiwm-rs-a-peer').html('<option value="">' + esc(t('allSites', 'All sites')) + '</option>' + peerOptions(activity.peer)); }
    }

    // ---------- tabs ----------
    function currentTab() { return $app.find('.peiwm-rs-tab.is-active').data('tab'); }
    function showTab(tab) {
        if (!$app.find('.peiwm-rs-tab[data-tab="' + tab + '"]').length) { tab = 'sites'; }
        $app.find('.peiwm-rs-tab').removeClass('is-active').filter('[data-tab="' + tab + '"]').addClass('is-active');
        $app.find('.peiwm-rs-panel').prop('hidden', true).removeClass('is-active').filter('[data-panel="' + tab + '"]').prop('hidden', false).addClass('is-active');
        try { window.localStorage.setItem(TAB_KEY, tab); } catch (e) { /* ignore */ }
        clearInterval(timer); timer = null;
        stopLive();
        if (tab === 'sites') { startLive(); }
        if (tab === 'transfer') {
            renderTransfer();
            if (state.peers.length) { syncTransferPeer(); loadTypes().always(function () { renderTransfer(); loadList(); }); }
        } else if (tab === 'activity') {
            renderActivityShell(); loadActivity();
            timer = setInterval(function () { if (!document.hidden) { loadActivity(); } }, 15000);
        }
    }
    $app.on('click', '.peiwm-rs-tab', function () { showTab($(this).data('tab')); });
    $app.on('click', '[data-rs-goto-guide]', function (e) {
        e.preventDefault();
        $app.find('.peiwm-rs-tab[data-tab="how"]').trigger('click');
        var top = $app.find('.peiwm-rs-panel[data-panel="how"]').offset();
        if (top) { window.scrollTo({ top: Math.max(0, top.top - 60), behavior: 'smooth' }); }
    });
    // Guide contents links scroll inside the page without changing the URL.
    $app.on('click', '.peiwm-rs-guide-toc a', function (e) {
        var target = document.getElementById(String($(this).attr('href') || '').slice(1));
        if (!target) { return; }
        e.preventDefault();
        window.scrollTo({ top: Math.max(0, $(target).offset().top - 50), behavior: 'smooth' });
    });

    // ---------- init ----------
    renderAddPanel();
    renderLive(); renderQueue(); loadSettings();
    var saved = 'sites';
    try { saved = window.localStorage.getItem(TAB_KEY) || 'sites'; } catch (e) { /* ignore */ }
    renderHeader();
    loadState(function () { showTab(saved); });
    // Keep relative times / pending counts fresh on the Sites tab.
    setInterval(function () {
        if (!document.hidden && currentTab() === 'sites' && !$app.find('.peiwm-rs-settings').length) {
            loadState();
        }
    }, 30000);
})(jQuery);
