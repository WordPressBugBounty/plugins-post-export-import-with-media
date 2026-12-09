/**
 * Remote Sync editor toast: shows the pending live-sync countdown after a save.
 * Works in the block editor (wp.data) and the classic editor (page load + heartbeat).
 *
 * @package Post_Export_Import_With_Media
 */
(function () {
    'use strict';

    var cfg = window.peiwmRemoteSyncEditor || {};
    if (!cfg.restUrl) { return; }
    var S = cfg.strings || {};

    function t(key, def) { return S[key] || def; }
    function esc(v) {
        return String(v === null || v === undefined ? '' : v).replace(/[&<>"']/g, function (c) {
            return { '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c];
        });
    }
    function fmt(sec) {
        sec = Math.max(0, sec);
        var m = Math.floor(sec / 60), s = sec % 60;
        return m + ':' + (s < 10 ? '0' : '') + s;
    }
    function plural(n) {
        return n === 1 ? t('site1', '1 site') : t('siteN', '%d sites').replace('%d', n);
    }

    var postId = parseInt(cfg.postId, 10) || 0;
    var model = { queued: false, due: 0, offset: 0, peers: [], status: 'idle', message: '' };
    var el = null, tickTimer = null, pollTimer = null, dismissed = false, busy = false;

    function getPostId() {
        if (postId) { return postId; }
        try {
            if (window.wp && wp.data && wp.data.select) {
                var ed = wp.data.select('core/editor');
                if (ed && ed.getCurrentPostId) { postId = parseInt(ed.getCurrentPostId(), 10) || 0; }
            }
        } catch (e) { /* ignore */ }
        return postId;
    }

    function url(route, query) {
        var base = String(cfg.restUrl);
        var u = base + route;
        if (query) { u += (u.indexOf('?') === -1 ? '?' : '&') + query; }
        return u;
    }
    function request(method, route, body, query) {
        var opts = { method: method, credentials: 'same-origin', headers: { 'X-WP-Nonce': cfg.nonce } };
        if (body) {
            opts.headers['Content-Type'] = 'application/json; charset=utf-8';
            opts.body = JSON.stringify(body);
        }
        return fetch(url(route, query), opts).then(function (res) {
            return res.json().catch(function () { return {}; }).then(function (data) {
                if (!res.ok) { throw new Error((data && data.message) || t('requestFailed', 'Request failed. Please try again.')); }
                return data;
            });
        });
    }

    // ---------- DOM ----------
    function ensureEl() {
        if (el) { return el; }
        el = document.createElement('div');
        el.className = 'peiwm-rse-toast';
        el.setAttribute('role', 'status');
        el.setAttribute('aria-live', 'polite');
        el.hidden = true;
        el.addEventListener('click', function (e) {
            var b = e.target.closest ? e.target.closest('[data-act]') : null;
            if (!b) { return; }
            var act = b.getAttribute('data-act');
            if (act === 'close') { dismissed = true; render(); }
            else if (act === 'push') { pushNow(); }
            else if (act === 'stop') { stop(); }
        });
        document.body.appendChild(el);
        return el;
    }

    function remaining() { return model.due - (Math.floor(Date.now() / 1000) + model.offset); }

    function render() {
        var visible = !dismissed && (model.queued || model.status === 'sent' || model.status === 'error' || model.status === 'sending' || model.status === 'stopped');
        var box = ensureEl();
        if (!visible) { box.hidden = true; return; }
        var body = '', actions = '';
        if (model.status === 'sent' || model.status === 'error' || model.status === 'stopped') {
            body = esc(model.message);
        } else if (model.status === 'sending') {
            body = esc(t('sending', 'Sending...'));
        } else {
            var n = (model.peers || []).length;
            var rem = remaining();
            body = esc(t('prefix', 'Live sync')) + ': ' +
                (n ? esc(t('willSend', 'changes will be sent to %s in').replace('%s', plural(n))) : esc(t('willSendGeneric', 'changes will be sent in'))) +
                ' <strong class="peiwm-rse-time">' + esc(rem > 0 ? fmt(rem) : t('now', 'now')) + '</strong>';
            actions = '<button type="button" class="peiwm-rse-btn is-primary" data-act="push"' + (busy ? ' disabled' : '') + '>' + esc(t('pushNow', 'Push now')) + '</button>' +
                '<button type="button" class="peiwm-rse-btn" data-act="stop"' + (busy ? ' disabled' : '') + '>' + esc(t('stop', 'Stop')) + '</button>';
        }
        box.innerHTML = '<div class="peiwm-rse-main"><span class="peiwm-rse-icon" aria-hidden="true"></span><div class="peiwm-rse-text">' + body + '</div>' +
            '<button type="button" class="peiwm-rse-close" data-act="close" aria-label="' + esc(t('close', 'Close')) + '">&times;</button></div>' +
            (actions ? '<div class="peiwm-rse-actions">' + actions + '</div>' : '');
        box.hidden = false;
    }

    function tick() {
        if (!model.queued || model.status !== 'idle' || dismissed) { return; }
        var node = el && el.querySelector('.peiwm-rse-time');
        var rem = remaining();
        if (node) { node.textContent = rem > 0 ? fmt(rem) : t('now', 'now'); }
        // Timer finished while the editor is open: send it now (once per timer).
        if (rem <= 0 && autoFiredFor !== model.due) { autoFiredFor = model.due; pushNow(); return; }
        if (rem < -20) { poll(); }
    }
    function startTimers() {
        if (!tickTimer) { tickTimer = setInterval(tick, 1000); }
        if (!pollTimer) { pollTimer = setInterval(function () { if (!document.hidden && model.queued && model.status === 'idle') { poll(); } }, 15000); }
    }
    function stopTimers() {
        clearInterval(tickTimer); clearInterval(pollTimer); tickTimer = pollTimer = null;
    }

    // ---------- API ----------
    function poll() {
        var id = getPostId();
        if (!id) { return; }
        request('GET', 'admin/queue/post', null, 'post_id=' + encodeURIComponent(id)).then(function (r) {
            r = r || {};
            if (model.status === 'sending') { return; }
            if (r.queued) {
                model.queued = true;
                model.due = parseInt(r.due_at, 10) || 0;
                model.offset = r.now ? parseInt(r.now, 10) - Math.floor(Date.now() / 1000) : 0;
                model.peers = r.peers || [];
                if (model.status !== 'idle') { model.status = 'idle'; }
                startTimers();
            } else {
                model.queued = false;
                stopTimers();
                if (model.status === 'idle') { model.status = 'idle'; }
            }
            render();
        }).catch(function () { /* silent: toast is best effort */ });
    }
    var autoFiredFor = null;
    function afterSave() {
        dismissed = false;
        model.status = 'idle';
        setTimeout(poll, 800); // The queue row is written at the end of the save request.
    }
    function pushNow() {
        if (busy) { return; }
        busy = true; model.status = 'sending'; render();
        request('POST', 'admin/queue/push-now', { post_id: getPostId() }).then(function (r) {
            var ran = (r && r.ran) || {};
            var n = parseInt(ran.sent, 10);
            if (isNaN(n)) { n = (model.peers || []).length; }
            if (ran.errors) {
                model.status = 'error';
                model.message = t('sentErrors', 'Sent with errors. Check the Remote Sync activity log.');
            } else {
                model.status = 'sent';
                model.message = t('sentTo', 'Sent to %s').replace('%s', plural(Math.max(1, (model.peers || []).length || n)));
            }
            model.queued = false; stopTimers();
        }).catch(function (e) {
            model.status = 'error'; model.message = e.message;
        }).then(function () { busy = false; render(); });
    }
    function stop() {
        if (busy) { return; }
        busy = true; render();
        request('POST', 'admin/queue/cancel', { post_id: getPostId() }).then(function () {
            model.queued = false; model.status = 'stopped'; model.message = t('stopped', 'Live sync stopped. Your next save will queue it again.'); stopTimers();
        }).catch(function (e) {
            model.status = 'error'; model.message = e.message;
        }).then(function () { busy = false; render(); });
    }

    // ---------- save detection ----------
    var hasBlockEditor = false;
    try {
        if (window.wp && wp.data && typeof wp.data.subscribe === 'function' && typeof wp.data.select === 'function' && wp.data.select('core/editor') && wp.data.select('core/editor').isSavingPost) {
            hasBlockEditor = true;
            var wasSaving = false;
            wp.data.subscribe(function () {
                var ed = wp.data.select('core/editor');
                if (!ed) { return; }
                var saving = !!ed.isSavingPost(), auto = ed.isAutosavingPost ? !!ed.isAutosavingPost() : false;
                if (wasSaving && !saving && !auto) {
                    var ok = ed.didPostSaveRequestSucceed ? ed.didPostSaveRequestSucceed() : true;
                    if (ok) { afterSave(); }
                }
                wasSaving = saving && !auto;
            });
        }
    } catch (e) { hasBlockEditor = false; }

    function init() {
        // Page load: Classic editor reloads after saving, so check straight away.
        if (getPostId()) { poll(); }
        if (!hasBlockEditor && window.jQuery) {
            window.jQuery(document).on('heartbeat-tick', function () { if (getPostId()) { poll(); } });
        }
    }
    if (document.readyState === 'loading') { document.addEventListener('DOMContentLoaded', init); } else { init(); }
})();
