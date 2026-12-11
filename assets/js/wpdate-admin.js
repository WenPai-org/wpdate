/**
 * WPDate Admin Settings Interactions (Zero jQuery Dependency).
 */
(function () {
    'use strict';

    document.addEventListener('DOMContentLoaded', function () {
        var cfg = window.wpdateAdmin || {};
        var enableToggle = document.getElementById('wpdate-enable-lunar');
        var subConfig = document.getElementById('wpdate-lunar-subconfig');
        var formatInput = document.getElementById('wpdate-display-format');
        var previewNode = document.getElementById('lunar_date_preview');
        var syncBtn = document.getElementById('wpdate-manual-sync-btn');
        var syncFeedback = document.getElementById('wpdate-sync-feedback');
        var gatewaySelect = document.getElementById('wpdate-gateway-mode');

        if (enableToggle && subConfig) {
            enableToggle.addEventListener('change', function () {
                subConfig.hidden = !enableToggle.checked;
            });
        }

        function requestPreview() {
            if (!formatInput || !previewNode || !cfg.ajaxUrl) {
                return;
            }
            var body = new URLSearchParams();
            body.set('action', 'lunar_date_preview');
            body.set('nonce', cfg.nonce || '');
            body.set('format', formatInput.value);

            var checks = document.querySelectorAll('input[name^="wplc_display_items["]');
            checks.forEach(function (box) {
                var match = box.name.match(/\[([a-z_]+)\]/);
                if (match) {
                    body.set('display_items[' + match[1] + ']', box.checked ? '1' : '0');
                }
            });

            fetch(cfg.ajaxUrl, {
                method: 'POST',
                credentials: 'same-origin',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                body: body.toString()
            })
                .then(function (res) { return res.json(); })
                .then(function (payload) {
                    if (payload && payload.success && payload.data && typeof payload.data.preview === 'string') {
                        previewNode.textContent = payload.data.preview;
                    }
                })
                .catch(function () {
                    // Keep last rendered preview quietly on transient network hiccup.
                });
        }

        if (formatInput) {
            formatInput.addEventListener('input', requestPreview);
            document.querySelectorAll('input[name^="wplc_display_items["]').forEach(function (box) {
                box.addEventListener('change', requestPreview);
            });
        }

        if (syncBtn && cfg.ajaxUrl) {
            syncBtn.addEventListener('click', function () {
                syncBtn.disabled = true;
                if (syncFeedback) {
                    syncFeedback.textContent = '正在连接公共日历网关校验 SHA-256 与数据格式…';
                }
                var body = new URLSearchParams();
                body.set('action', 'wpdate_manual_sync');
                body.set('nonce', cfg.nonce || '');
                if (gatewaySelect) {
                    body.set('gateway_mode', gatewaySelect.value);
                }

                fetch(cfg.ajaxUrl, {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded; charset=UTF-8' },
                    body: body.toString()
                })
                    .then(function (res) { return res.json(); })
                    .then(function (payload) {
                        syncBtn.disabled = false;
                        if (!payload || !payload.success || !payload.data) {
                            if (syncFeedback) {
                                syncFeedback.textContent = '校验请求未通过，已保留本地内置快照。';
                            }
                            return;
                        }
                        var summary = payload.data.summary || {};
                        var sync = payload.data.sync || {};
                        var relNode = document.getElementById('wpdate-remote-release');
                        var lastNode = document.getElementById('wpdate-last-sync');
                        var srcNode = document.getElementById('wpdate-active-source');

                        if (relNode && summary.remote_release) {
                            relNode.textContent = summary.remote_release;
                        }
                        if (lastNode && summary.last_status && summary.last_status.last_sync_at) {
                            lastNode.textContent = summary.last_status.last_sync_at;
                        }
                        if (srcNode && summary.last_status && summary.last_status.source) {
                            srcNode.textContent = summary.last_status.source;
                        }
                        if (syncFeedback) {
                            syncFeedback.textContent = sync.ok
                                ? '远端日历校验通过，缓存已刷新。'
                                : '远端暂不可达，已自动回退本地内置快照。';
                        }
                    })
                    .catch(function () {
                        syncBtn.disabled = false;
                        if (syncFeedback) {
                            syncFeedback.textContent = '网络请求异常，当前继续使用本地内置快照。';
                        }
                    });
            });
        }

        document.querySelectorAll('.wpdate-copy-btn').forEach(function (btn) {
            btn.addEventListener('click', function () {
                var text = btn.getAttribute('data-copy') || '';
                if (!text || !navigator.clipboard) {
                    return;
                }
                navigator.clipboard.writeText(text).then(function () {
                    var orig = btn.textContent;
                    btn.textContent = '已复制';
                    setTimeout(function () {
                        btn.textContent = orig;
                    }, 1500);
                });
            });
        });
    });
})();
