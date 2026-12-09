jQuery(document).ready(function ($) {
    'use strict';

    // ── Cached download URL from last export ──────────────────────────────
    var lastExportFilename = '';

    // ── Premium modal listener (admin.js not loaded on this page) ─────────
    $(document).on('click', '.peiwm-open-premium-modal, .peiwm-locked-section', function (e) {
        if ($(e.target).is('input, select, textarea, button:not(.peiwm-open-premium-modal), label, a')) return;
        e.preventDefault();
        e.stopPropagation();
        var $modal = $('#peiwm-premium-modal');
        $modal.show().addClass('peiwm-show');
        $modal.find('.peiwm-premium-close, .peiwm-modal-close').off('click').on('click', function () {
            $modal.removeClass('peiwm-show').hide();
        });
        $modal.off('click.premium').on('click.premium', function (ev) {
            if (ev.target === this) $modal.removeClass('peiwm-show').hide();
        });
        $(document).off('keydown.premium-modal').on('keydown.premium-modal', function (ev) {
            if (ev.key === 'Escape') $modal.removeClass('peiwm-show').hide();
        });
    });

    // ── Toggle: default password input (PRO only; no-op when disabled) ───
    $('#peiwm-users-set-password').on('change', function () {
        if ($(this).prop('disabled')) return;
        if ($(this).is(':checked')) {
            $('#peiwm-users-password-wrap').slideDown(200);
        } else {
            $('#peiwm-users-password-wrap').slideUp(200);
        }
    });

    // ── Toggle: password export security warning ──────────────────────────
    $('#peiwm-export-password').on('change', function () {
        if ($(this).prop('disabled')) return;
        if ($(this).is(':checked')) {
            $('#peiwm-password-warning').slideDown(200);
        } else {
            $('#peiwm-password-warning').slideUp(200);
        }
    });

    // ── Password key helper (same helper is defined in admin.js; whichever loads first wins) ──
    // A random 256-bit key encrypts the exported password hashes. It is never stored in the JSON:
    // the admin downloads it as a .txt key file and uploads it again on import.
    window.PEIWMPasswordKey = window.PEIWMPasswordKey || {
        generate: function () {
            var bytes = new Uint8Array(32);
            window.crypto.getRandomValues(bytes);
            var bin = '';
            for (var i = 0; i < bytes.length; i++) { bin += String.fromCharCode(bytes[i]); }
            return window.btoa(bin);
        },
        download: function (text, filename) {
            var url = window.URL.createObjectURL(new Blob([text], { type: 'text/plain' }));
            var a = document.createElement('a');
            a.href = url;
            a.download = filename;
            document.body.appendChild(a);
            a.click();
            document.body.removeChild(a);
            setTimeout(function () { window.URL.revokeObjectURL(url); }, 1000);
        },
        // Reads a chosen key file; calls back with its text ('' when none / unreadable). The server validates it.
        read: function (input, callback) {
            var file = input && input.files && input.files[0];
            if (!file) { callback(''); return; }
            var reader = new FileReader();
            reader.onload = function (e) { callback(String(e.target.result || '')); };
            reader.onerror = function () { callback(''); };
            reader.readAsText(file);
        },
        looksValid: function (text) { return /[A-Za-z0-9+\/]{43}=/.test(text || ''); }
    };

    // ── Export Users ───────────────────────────────────────────────────────
    $('#peiwm-export-users').on('click', function () {
        var $btn = $(this);
        $btn.prop('disabled', true).text(peiwm_users_ajax.strings.exporting);
        $('#peiwm-users-export-result').hide().empty();

        var withPasswords = $('#peiwm-export-password').is(':checked') && !$('#peiwm-export-password').prop('disabled');

        $.ajax({
            url:  peiwm_users_ajax.ajax_url,
            type: 'POST',
            data: {
                action:             'peiwm_export_users',
                nonce:              peiwm_users_ajax.nonce,
                password_key:       withPasswords ? window.PEIWMPasswordKey.generate() : '',
                export_password:    withPasswords ? '1' : '0',
                export_meta:        $('#peiwm-export-meta').is(':checked')     && !$('#peiwm-export-meta').prop('disabled')     ? '1' : '0',
                export_woocommerce: $('#peiwm-export-woocommerce').is(':checked') && !$('#peiwm-export-woocommerce').prop('disabled') ? '1' : '0',
                export_acf:         $('#peiwm-export-acf').is(':checked')      && !$('#peiwm-export-acf').prop('disabled')      ? '1' : '0',
                export_cpt:         $('#peiwm-export-cpt').is(':checked')      && !$('#peiwm-export-cpt').prop('disabled')      ? '1' : '0',
            },
            success: function (response) {
                $btn.prop('disabled', false).text(peiwm_users_ajax.strings.export_btn);
                if (response.success) {
                    lastExportFilename = response.data.filename;
                    // Build download URL via admin-post handler with nonce
                    var dlUrl = peiwm_users_ajax.download_url 
                        + '&file=' + encodeURIComponent(lastExportFilename)
                        + '&_wpnonce=' + encodeURIComponent(peiwm_users_ajax.download_nonce);
                    var keyHtml = '';
                    if (response.data.password_key_file) {
                        var keyText = response.data.password_key_file;
                        var keyName = response.data.password_key_filename || 'peiwm-password-key.txt';
                        // One-time key: downloaded now and kept only in this page (never saved on the server).
                        window.PEIWMPasswordKey.download(keyText, keyName);
                        keyHtml = '<p style="margin:10px 0 6px;padding:8px 10px;background:#fff3cd;border-left:4px solid #ffc107;border-radius:4px;color:#856404;font-size:13px;">' + usersIcon('lock') +
                                $('<div>').text(peiwm_users_ajax.strings.key_downloaded).html() +
                                ' <code>' + $('<div>').text(response.data.password_key_id || '').html() + '</code></p>' +
                            '<button type="button" class="button button-secondary peiwm-users-key-redownload" style="display:inline-flex;align-items:center;">' + usersIcon('key') +
                                escHtml(peiwm_users_ajax.strings.download_key) + '</button> ';
                        $(document).off('click.peiwmkey').on('click.peiwmkey', '.peiwm-users-key-redownload', function () {
                            window.PEIWMPasswordKey.download(keyText, keyName);
                        });
                    }
                    $('#peiwm-users-export-result').html(
                        '<p style="color:#10b981;">✅ ' + $('<div>').text(response.data.message).html() + '</p>' +
                        keyHtml +
                        '<a href="' + dlUrl + '" class="button button-secondary" download>' +
                            '⬇ ' + peiwm_users_ajax.strings.download_json +
                        '</a>'
                    ).show();
                } else {
                    $('#peiwm-users-export-result').html(
                        '<p style="color:#ef4444;">❌ ' + $('<div>').text(response.data.message || peiwm_users_ajax.strings.error).html() + '</p>'
                    ).show();
                }
            },
            error: function () {
                $btn.prop('disabled', false).text(peiwm_users_ajax.strings.export_btn);
                $('#peiwm-users-export-result').html(
                    '<p style="color:#ef4444;">❌ ' + peiwm_users_ajax.strings.error + '</p>'
                ).show();
            }
        });
    });

    // ── Select Users File Drop Zone Setup ──────────────────────────────────
    // The drop zone takes the users JSON AND the optional password key .txt (together, or one
    // after the other). Both are remembered here so a second drop does not replace the first.
    var usersImportFiles = { json: null, key: null };

    function escHtml(text) {
        return $('<div>').text(String(text)).html();
    }

    // Small inline SVG icons (file, key, lock) used instead of emoji.
    function usersIcon(name, color) {
        var paths = {
            file: '<path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><polyline points="14 2 14 8 20 8"/>',
            key: '<circle cx="7.5" cy="15.5" r="5.5"/><path d="M21 2l-9.6 9.6M15.5 7.5l3 3L22 7l-3-3"/>',
            lock: '<rect x="3" y="11" width="18" height="11" rx="2" ry="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>'
        };
        return '<svg viewBox="0 0 24 24" width="14" height="14" fill="none" stroke="' + (color || 'currentColor') + '" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" style="width:14px;height:14px;margin:0 4px 0 0;vertical-align:-2px;display:inline-block;">' + (paths[name] || '') + '</svg>';
    }

    function isJsonFile(f) {
        return /\.json$/i.test(f.name) || f.type === 'application/json';
    }

    function isKeyFile(f) {
        return /\.txt$/i.test(f.name) || f.type === 'text/plain';
    }

    function setupDropZoneUsers(zoneId, inputId) {
        var zone = $(zoneId);
        var input = $(inputId);
        var s = peiwm_users_ajax.strings;

        function render() {
            var json = usersImportFiles.json;
            var key  = usersImportFiles.key;
            if (!json && !key) {
                return; // keep the original "Drop your users JSON file here" text
            }
            var html = '<svg viewBox="0 0 24 24" fill="none" stroke="#2563eb" stroke-width="2"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M17 8l-5-5-5 5M12 3v12"/></svg>' +
                '<b style="font-size: 14.5px; margin-bottom: 2px; color: #1e1e1e;">' +
                    (json ? usersIcon('file') + escHtml(json.name) : escHtml(s.json_missing)) +
                '</b>' +
                '<span style="font-size: 13px; color: ' + (key ? '#047857' : '#6c7385') + ';">' +
                    (key
                        ? usersIcon('key', '#047857') + escHtml(key.name) + ' — ' + escHtml(s.key_ready) +
                          ' <a href="#" class="peiwm-users-remove-key" style="margin-left:6px;">' + escHtml(s.remove_key) + '</a>'
                        : escHtml(s.key_none)) +
                '</span>' +
                (json ? '<span style="font-size: 13.5px; color: #6c7385;">' + escHtml(s.drop_ready) + '</span>' : '');
            zone.html(html);
            $('#peiwm-import-users').toggle(!!json);
        }

        zone.on('click', '.peiwm-users-remove-key', function (e) {
            e.preventDefault();
            e.stopPropagation(); // do not open the file picker
            usersImportFiles.key = null;
            render();
        });

        zone.on('click', function() {
            input.click();
        });

        zone.on('dragover', function(e) {
            e.preventDefault();
            zone.addClass('dragover');
        });

        zone.on('dragleave', function(e) {
            e.preventDefault();
            zone.removeClass('dragover');
        });

        zone.on('drop', function(e) {
            e.preventDefault();
            zone.removeClass('dragover');
            if (e.originalEvent.dataTransfer.files.length) {
                input[0].files = e.originalEvent.dataTransfer.files;
                input.trigger('change');
            }
        });

        input.on('change', function() {
            var files = Array.prototype.slice.call(this.files || []);
            this.value = ''; // allow choosing the same file again / adding the key later
            if (!files.length) {
                return; // picker cancelled: keep the current selection
            }

            var rejected = [];
            var newKey = null;
            files.forEach(function (f) {
                if (isJsonFile(f)) {
                    usersImportFiles.json = f;
                } else if (isKeyFile(f)) {
                    newKey = f;
                } else {
                    rejected.push(f.name);
                }
            });
            if (rejected.length) {
                alert(s.unsupported_file + '\n' + rejected.join('\n'));
            }

            if (!newKey) {
                render();
                return;
            }
            // Check the .txt really is a password key file before accepting it.
            window.PEIWMPasswordKey.read({ files: [newKey] }, function (text) {
                if (window.PEIWMPasswordKey.looksValid(text)) {
                    usersImportFiles.key = newKey;
                } else {
                    alert(s.key_invalid);
                }
                render();
            });
        });
    }

    setupDropZoneUsers('#peiwm-users-select-file', '#peiwm-users-file');

    // ── Import Users ───────────────────────────────────────────────────────
    $('#peiwm-import-users').on('click', function () {
        var file = usersImportFiles.json;
        if (!file) {
            alert(peiwm_users_ajax.strings.select_file);
            return;
        }

        var $btn = $(this);
        $btn.prop('disabled', true).text(peiwm_users_ajax.strings.importing);
        $('#peiwm-users-import-result').hide().empty();

        var reader = new FileReader();
        reader.onload = function (e) {
            var usersJson = e.target.result;

            // Validate JSON before sending
            try {
                JSON.parse(usersJson);
            } catch (err) {
                $btn.prop('disabled', false).text(peiwm_users_ajax.strings.import_btn);
                $('#peiwm-users-import-result').html(
                    '<p style="color:#ef4444;">❌ ' + peiwm_users_ajax.strings.invalid_json + '</p>'
                ).show();
                return;
            }

            // Ticked = highest priority for every user (typed password, or blank = random per user).
            var setPasswordForAll = $('#peiwm-users-set-password').is(':checked') && !$('#peiwm-users-set-password').prop('disabled');
            var defaultPassword = setPasswordForAll ? $('#peiwm-users-default-password').val() : '';

            // Optional password key file (decrypts encrypted password hashes), added in the drop zone
            // together with the JSON. Ignored by the server while "Set a default password" is ticked.
            var keySource = usersImportFiles.key ? { files: [usersImportFiles.key] } : null;
            window.PEIWMPasswordKey.read(keySource, function (keyText) {
            if (keyText && !window.PEIWMPasswordKey.looksValid(keyText)) {
                $btn.prop('disabled', false).text(peiwm_users_ajax.strings.import_btn);
                $('#peiwm-users-import-result').html(
                    '<p style="color:#ef4444;">❌ ' + $('<div>').text(peiwm_users_ajax.strings.key_invalid).html() + '</p>'
                ).show();
                return;
            }

            $.ajax({
                url:  peiwm_users_ajax.ajax_url,
                type: 'POST',
                data: {
                    action:           'peiwm_import_users',
                    nonce:            peiwm_users_ajax.nonce,
                    users_json:       usersJson,
                    password_key:     keyText,
                    default_password: defaultPassword,
                    set_default_password: setPasswordForAll ? '1' : '0',
                    send_email:       $('#peiwm-users-send-email').is(':checked') ? '1' : '0',
                    force_same_id:    $('#peiwm-users-force-id').is(':checked') ? '1' : '0',
                    import_password:  $('#peiwm-export-password').is(':checked') && !$('#peiwm-export-password').prop('disabled') ? '1' : '0',
                    import_meta:      $('#peiwm-export-meta').is(':checked')     && !$('#peiwm-export-meta').prop('disabled')     ? '1' : '0',
                    import_woocommerce: $('#peiwm-export-woocommerce').is(':checked') && !$('#peiwm-export-woocommerce').prop('disabled') ? '1' : '0',
                    import_acf:       $('#peiwm-export-acf').is(':checked')      && !$('#peiwm-export-acf').prop('disabled')      ? '1' : '0',
                },
                success: function (response) {
                    $btn.prop('disabled', false).text(peiwm_users_ajax.strings.import_btn);
                    if (response.success) {
                        renderImportSummary(response.data);
                    } else {
                        $('#peiwm-users-import-result').html(
                            '<p style="color:#ef4444;">❌ ' + $('<div>').text(response.data.message || peiwm_users_ajax.strings.error).html() + '</p>'
                        ).show();
                    }
                },
                error: function () {
                    $btn.prop('disabled', false).text(peiwm_users_ajax.strings.import_btn);
                    $('#peiwm-users-import-result').html(
                        '<p style="color:#ef4444;">❌ ' + peiwm_users_ajax.strings.error + '</p>'
                    ).show();
                }
            });
            }); // end PEIWMPasswordKey.read
        };
        reader.readAsText(file);
    });

    // ── Build import summary card from JSON response ───────────────────────
    function renderImportSummary(data) {
        var sendEmail   = $('#peiwm-users-send-email').is(':checked');
        var forceId     = $('#peiwm-users-force-id').is(':checked');
        var hasMismatch = data.id_mismatches && data.id_mismatches.length > 0;

        var rows = '';

        rows += summaryRow('✅', peiwm_users_ajax.strings.summary_imported, data.imported);
        rows += summaryRow('⏭', peiwm_users_ajax.strings.summary_skipped, data.skipped);

        if (forceId) {
            rows += summaryRow('🔒', peiwm_users_ajax.strings.summary_id_preserved, data.id_preserved);

            if (hasMismatch) {
                var detailRows = '';
                $.each(data.id_mismatches, function (i, m) {
                    detailRows += '<tr><td>' + $('<div>').text(m.login).html() + '</td>' +
                        '<td>' + m.original_id + ' → ' + m.new_id + '</td></tr>';
                });
                rows += '<tr>' +
                    '<td>⚠</td>' +
                    '<td>' + peiwm_users_ajax.strings.summary_id_mismatch + '</td>' +
                    '<td>' + data.id_mismatches.length +
                        ' <button type="button" class="button-link peiwm-toggle-mismatch" style="font-size:0.8rem;">▼ ' +
                        peiwm_users_ajax.strings.show_details + '</button>' +
                    '</td>' +
                '</tr>' +
                '<tr class="peiwm-mismatch-details" style="display:none;">' +
                    '<td colspan="3">' +
                        '<table style="width:100%;font-size:0.8rem;margin-top:0.5rem;">' +
                            '<thead><tr><th style="text-align:left;">Login</th><th style="text-align:left;">ID change</th></tr></thead>' +
                            '<tbody>' + detailRows + '</tbody>' +
                        '</table>' +
                    '</td>' +
                '</tr>';
            }
        }

        if (sendEmail) {
            if (data.mail_not_configured) {
                rows += '<tr><td>ℹ</td><td colspan="2">' + peiwm_users_ajax.strings.mail_not_configured + '</td></tr>';
            } else {
                rows += summaryRow('✉', peiwm_users_ajax.strings.summary_emails_sent, data.emails_sent);
                if (data.emails_failed > 0) {
                    rows += summaryRow('✉', peiwm_users_ajax.strings.summary_emails_failed, data.emails_failed);
                }
            }
        }

        // Password outcome (encrypted hashes need the key file).
        var pw = data.password_stats || {};
        if (pw.admin_password > 0) { rows += summaryRow('🔒', peiwm_users_ajax.strings.summary_pw_admin, pw.admin_password); }
        if (pw.admin_random > 0)   { rows += summaryRow('🎲', peiwm_users_ajax.strings.summary_pw_admin_random, pw.admin_random); }
        if (pw.restored > 0) { rows += summaryRow('🔐', peiwm_users_ajax.strings.summary_pw_restored, pw.restored); }
        if (pw.legacy > 0)   { rows += summaryRow('🔑', peiwm_users_ajax.strings.summary_pw_legacy, pw.legacy); }
        if (pw.site_default > 0) { rows += summaryRow('⚙', peiwm_users_ajax.strings.summary_pw_site_default, pw.site_default); }
        var pwFallback = (pw.missing_key || 0) + (pw.bad_key || 0);
        if (pw.missing_key > 0) { rows += summaryRow('⚠', peiwm_users_ajax.strings.summary_pw_missing, pw.missing_key); }
        if (pw.bad_key > 0)     { rows += summaryRow('⚠', peiwm_users_ajax.strings.summary_pw_bad, pw.bad_key); }
        if (pwFallback > 0) {
            rows += '<tr><td>ℹ</td><td colspan="2">' + peiwm_users_ajax.strings.summary_pw_fallback +
                (data.password_settings_url ? ' <a href="' + $('<div>').text(data.password_settings_url).html() + '" target="_blank">' + peiwm_users_ajax.strings.summary_pw_settings + ' ↗</a>' : '') +
                '</td></tr>';
        }

        var html = '<div class="peiwm-users-summary-card">' +
            '<h4>' + peiwm_users_ajax.strings.summary_title + '</h4>' +
            '<table class="peiwm-users-summary-table">' +
                '<tbody>' + rows + '</tbody>' +
            '</table>' +
        '</div>';

        $('#peiwm-users-import-result').html(html).show();

        // Toggle mismatch details
        $(document).off('click.mismatch').on('click.mismatch', '.peiwm-toggle-mismatch', function () {
            var $row = $(this).closest('tr').next('.peiwm-mismatch-details');
            $row.toggle();
            $(this).text($row.is(':visible') ? '▲ ' + peiwm_users_ajax.strings.hide_details : '▼ ' + peiwm_users_ajax.strings.show_details);
        });
    }

    function summaryRow(icon, label, value) {
        return '<tr><td>' + icon + '</td><td>' + label + '</td><td><strong>' + value + '</strong></td></tr>';
    }

    // ── Advanced Options Toggle ──────────────────────────────────────────────
    $(document).on('click', '.peiwm-advanced-toggle', function () {
        var $btn    = $(this);
        var targetId = $btn.attr('aria-controls');
        var $panel  = $('#' + targetId);
        var isOpen  = $btn.hasClass('is-open');

        $btn.toggleClass('is-open', !isOpen)
            .attr('aria-expanded', String(!isOpen));

        $panel.toggleClass('is-open', !isOpen)
              .attr('aria-hidden', String(isOpen));
    });

    // ── PRO inline row click → show toast (only for locked rows) ─────────────
    $(document).on('click', '.peiwm-pro-inline-row.is-locked', function (e) {
        // Don't fire if user clicked a real link or checkbox
        if ($(e.target).is('a, input, label')) return;

        var $section = $(this).closest('.peiwm-export-section, .peiwm-import-section, .peiwm-section');
        var $toast   = $section.find('.peiwm-pro-toast');
        if ($toast.length) {
            $toast.show().addClass('is-visible');
            setTimeout(function() {
                if ($toast[0]) {
                    $toast[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
                }
            }, 50);
        }
    });

    // ── Toast close button ────────────────────────────────────────────────────
    $(document).on('click', '.peiwm-pro-toast-close', function () {
        $(this).closest('.peiwm-pro-toast').removeClass('is-visible').fadeOut(200);
    });

    // ── Keyboard: Enter/Space on toggle ──────────────────────────────────────
    $(document).on('keydown', '.peiwm-advanced-toggle', function (e) {
        if (e.key === 'Enter' || e.key === ' ') {
            e.preventDefault();
            $(this).trigger('click');
        }
    });

});
