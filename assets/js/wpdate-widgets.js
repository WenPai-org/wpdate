/**
 * WPDate Frontend Widgets Hydration & Client Month Navigation (Zero jQuery).
 *
 * 1. Static-page-cache midnight calibration in Asia/Shanghai (UTC+8):
 *    Refreshes `[data-wpdate-live="today"]` cards if cached HTML date is stale.
 * 2. Client-side button month navigation on `[data-wpdate-calendar="1"]`:
 *    Switches months via REST JSON without generating crawler-trap query URLs.
 */
(function () {
    'use strict';

    function getShanghaiYmd() {
        try {
            return new Intl.DateTimeFormat('en-CA', {
                timeZone: 'Asia/Shanghai',
                year: 'numeric',
                month: '2-digit',
                day: '2-digit'
            }).format(new Date());
        } catch (e) {
            return '';
        }
    }

    function escapeHtml(str) {
        return String(str || '')
            .replace(/&/g, '&amp;')
            .replace(/</g, '&lt;')
            .replace(/>/g, '&gt;')
            .replace(/"/g, '&quot;');
    }

    function hydrateStaleTodayCards(restBase, todayYmd) {
        if (!todayYmd) {
            return;
        }
        var cards = document.querySelectorAll('[data-wpdate-live="today"]');
        var stale = [];
        cards.forEach(function (el) {
            if (el.getAttribute('data-rendered-date') !== todayYmd) {
                stale.push(el);
            }
        });
        if (!stale.length) {
            return;
        }

        fetch(restBase + '/day?date=' + encodeURIComponent(todayYmd), { credentials: 'same-origin' })
            .then(function (r) { return r.ok ? r.json() : null; })
            .then(function (info) {
                if (!info || !info.date) {
                    return;
                }
                stale.forEach(function (card) {
                    card.setAttribute('data-rendered-date', info.date);
                    var ymNode = card.querySelector('.wpdate-card-ym');
                    if (ymNode) {
                        ymNode.textContent = info.date.slice(0, 7) + ' · ' + (info.weekday_cn || '');
                    }
                    var dayNode = card.querySelector('[data-wpdate-field="day"]');
                    if (dayNode) {
                        dayNode.textContent = String(info.day);
                    }
                    var lunarNode = card.querySelector('[data-wpdate-field="lunar"]');
                    if (lunarNode && info.lunar && info.lunar.full_cn) {
                        lunarNode.textContent = '农历 ' + info.lunar.full_cn;
                    }
                    var statusNode = card.querySelector('[data-wpdate-field="status"]');
                    if (statusNode) {
                        statusNode.textContent = info.is_workday
                            ? (info.is_workday_override ? '调休补班' : '工作日')
                            : (info.is_holiday ? '法定休假' : '周末休息');
                        statusNode.className = 'wpdate-badge ' + (info.is_workday ? 'wpdate-badge-work' : 'wpdate-badge-off');
                    }
                });
            })
            .catch(function () {});
    }

    function renderMonthRows(grid, todayYmd) {
        var html = '<tr>';
        var col = 1;
        for (var p = 1; p < grid.first_weekday; p++) {
            html += '<td class="wpdate-cell-empty"></td>';
            col++;
        }
        (grid.days || []).forEach(function (d) {
            if (col > 7) {
                html += '</tr><tr>';
                col = 1;
            }
            var lunar = d.lunar || {};
            var sub = d.holiday_name || lunar.solar_term || lunar.festival || (lunar.day === 1 ? lunar.month_cn : lunar.day_cn) || '';
            var cls = 'wpdate-cell'
                + (d.is_holiday ? ' is-off' : (d.is_workday_override ? ' is-work' : ''))
                + (d.date === todayYmd ? ' is-today' : '');
            var showTag = d.badge && d.holiday_schedule_status !== 'lunar_only' && d.holiday_schedule_status !== 'pending_announcement';
            var tag = showTag ? '<em class="wpdate-mini-tag">' + escapeHtml(d.badge) + '</em>' : '';
            var aria = d.date === todayYmd ? ' aria-current="date"' : '';
            html += '<td class="' + cls + '"' + aria + '><span class="wpdate-solar-num">' + Number(d.day) + tag + '</span><span class="wpdate-lunar-sub">' + escapeHtml(sub) + '</span></td>';
            col++;
        });
        while (col <= 7) {
            html += '<td class="wpdate-cell-empty"></td>';
            col++;
        }
        html += '</tr>';
        return html;
    }

    function bindMiniCalendars(restBase, todayYmd) {
        document.querySelectorAll('[data-wpdate-calendar="1"]').forEach(function (root) {
            var titleNode = root.querySelector('[data-wpdate-cal-title]');
            var bodyNode = root.querySelector('[data-wpdate-cal-body]');
            if (!titleNode || !bodyNode) {
                return;
            }

            function loadMonth(yr, mo) {
                fetch(restBase + '/month/' + yr + '/' + mo, { credentials: 'same-origin' })
                    .then(function (r) { return r.ok ? r.json() : null; })
                    .then(function (grid) {
                        if (!grid || !grid.days) {
                            return;
                        }
                        root.setAttribute('data-year', String(grid.year));
                        root.setAttribute('data-month', String(grid.month));
                        titleNode.textContent = grid.year + ' 年 ' + String(grid.month).padStart(2, '0') + ' 月';
                        bodyNode.innerHTML = renderMonthRows(grid, todayYmd);
                    })
                    .catch(function () {});
            }

            root.querySelectorAll('[data-wpdate-nav]').forEach(function (btn) {
                btn.addEventListener('click', function () {
                    var action = btn.getAttribute('data-wpdate-nav');
                    var yr = parseInt(root.getAttribute('data-year') || '2026', 10);
                    var mo = parseInt(root.getAttribute('data-month') || '1', 10);
                    if (action === 'today' && todayYmd) {
                        var parts = todayYmd.split('-');
                        yr = parseInt(parts[0], 10);
                        mo = parseInt(parts[1], 10);
                    } else if (action === 'prev') {
                        mo -= 1;
                        if (mo < 1) { mo = 12; yr -= 1; }
                    } else if (action === 'next') {
                        mo += 1;
                        if (mo > 12) { mo = 1; yr += 1; }
                    }
                    if (yr >= 1901 && yr <= 2100) {
                        loadMonth(yr, mo);
                    }
                });
            });
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        var cfg = window.wpdateWidgetsCfg || {};
        var restBase = (cfg.restBase || '/wp-json/wpdate/v1').replace(/\/$/, '');
        var todayYmd = getShanghaiYmd();
        hydrateStaleTodayCards(restBase, todayYmd);
        bindMiniCalendars(restBase, todayYmd);
    });
})();
