/**
 * Interactive state controller for WPDate Widgets & Tier-A Admin Prototype.
 */
(function () {
    'use strict';

    var MONTHS_DATA = {
        '2026-01': {
            title: '2026 年 01 月',
            firstWeekday: 4,
            days: [
                [1, '元旦', '休'], [2, '十四', '休'], [3, '十五', '休'], [4, '十六', '班'],
                [5, '小寒', ''], [6, '十八', ''], [7, '十九', ''], [8, '二十', ''], [9, '廿一', ''], [10, '廿二', ''], [11, '廿三', ''],
                [12, '廿四', ''], [13, '廿五', ''], [14, '廿六', ''], [15, '廿七', ''], [16, '廿八', ''], [17, '廿九', ''], [18, '三十', ''],
                [19, '腊月', ''], [20, '大寒', ''], [21, '初三', ''], [22, '初四', ''], [23, '初五', ''], [24, '初六', ''], [25, '初七', ''],
                [26, '腊八节', ''], [27, '初九', ''], [28, '初十', ''], [29, '十一', ''], [30, '十二', ''], [31, '十三', '']
            ]
        },
        '2026-02': {
            title: '2026 年 02 月',
            firstWeekday: 7,
            days: [
                [1, '十四', ''], [2, '十五', ''], [3, '十六', ''], [4, '立春', ''], [5, '十八', ''], [6, '十九', ''], [7, '二十', ''],
                [8, '廿一', ''], [9, '廿二', ''], [10, '小年', ''], [11, '廿四', ''], [12, '廿五', ''], [13, '廿六', ''], [14, '廿七', '班'],
                [15, '廿八', '休'], [16, '除夕', '休'], [17, '春节', '休'], [18, '雨水', '休'], [19, '初三', '休'], [20, '初四', '休'], [21, '初五', '休'],
                [22, '初六', '休'], [23, '初七', '休'], [24, '初八', ''], [25, '初九', ''], [26, '初十', ''], [27, '十一', ''], [28, '十二', '班']
            ]
        }
    };

    var curKey = '2026-02';
    var hideStatutory = false;

    function renderMiniCal() {
        var m = MONTHS_DATA[curKey];
        var titleEl = document.getElementById('mini-cal-title');
        var tbody = document.getElementById('mini-cal-tbody');
        if (!m || !titleEl || !tbody) return;

        titleEl.textContent = m.title;
        var html = '<tr>';
        var col = 1;
        for (var p = 1; p < m.firstWeekday; p++) {
            html += '<td class="wpdate-cell-empty"></td>';
            col++;
        }
        m.days.forEach(function (item) {
            if (col > 7) {
                html += '</tr><tr>';
                col = 1;
            }
            var d = item[0];
            var sub = item[1];
            var badge = hideStatutory ? '' : item[2];
            var cls = 'wpdate-cell'
                + (badge === '休' ? ' is-off' : (badge === '班' ? ' is-work' : ''))
                + (curKey === '2026-02' && d === 17 ? ' is-today' : '');
            var tag = badge ? '<em class="wpdate-mini-tag">' + badge + '</em>' : '';
            html += '<td class="' + cls + '"><span class="wpdate-solar-num">' + d + tag + '</span><span class="wpdate-lunar-sub">' + sub + '</span></td>';
            col++;
        });
        while (col <= 7) {
            html += '<td class="wpdate-cell-empty"></td>';
            col++;
        }
        html += '</tr>';
        tbody.innerHTML = html;
    }

    document.addEventListener('DOMContentLoaded', function () {
        renderMiniCal();

        document.getElementById('mini-prev').addEventListener('click', function () {
            curKey = '2026-01';
            renderMiniCal();
        });
        document.getElementById('mini-today').addEventListener('click', function () {
            curKey = '2026-02';
            renderMiniCal();
        });
        document.getElementById('mini-next').addEventListener('click', function () {
            curKey = '2026-02';
            renderMiniCal();
        });

        document.querySelectorAll('[data-widget-preset]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('[data-widget-preset]').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                var preset = btn.getAttribute('data-widget-preset');

                var roots = [
                    document.getElementById('demo-today-card'),
                    document.getElementById('demo-mini-cal'),
                    document.getElementById('demo-banner-pre'),
                    document.getElementById('demo-banner-on')
                ];
                var stages = [
                    document.getElementById('stage-card-1'),
                    document.getElementById('stage-card-2'),
                    document.getElementById('stage-card-3')
                ];

                var isDark = preset === 'dark';
                roots.forEach(function (r) {
                    r.classList.toggle('wpdate-theme-dark', isDark);
                    r.classList.toggle('wpdate-theme-light', !isDark);
                });
                stages.forEach(function (s) {
                    s.classList.toggle('proto-card-dark', isDark);
                });

                document.getElementById('demo-almanac').hidden = (preset !== 'almanac');
                hideStatutory = (preset === 'hant');
                document.getElementById('demo-badge').hidden = hideStatutory;

                if (preset === 'hant') {
                    document.getElementById('demo-lunar').textContent = '農曆 丙午馬年正月初一';
                    document.getElementById('demo-tags').textContent = '春節 · 驚蟄將至';
                } else {
                    document.getElementById('demo-lunar').textContent = '农历 丙午马年正月初一';
                    document.getElementById('demo-tags').textContent = '春节 · 鱼陟负冰';
                }
                renderMiniCal();
            });
        });

        document.querySelectorAll('[data-admin-tab]').forEach(function (tab) {
            tab.addEventListener('click', function () {
                document.querySelectorAll('[data-admin-tab]').forEach(function (t) { t.classList.remove('is-active'); });
                tab.classList.add('is-active');
                var target = tab.getAttribute('data-admin-tab');
                ['tab-display', 'tab-holiday', 'tab-dev'].forEach(function (id) {
                    document.getElementById(id).hidden = (id !== target);
                });
            });
        });

        document.querySelectorAll('[data-admin-state]').forEach(function (btn) {
            btn.addEventListener('click', function () {
                document.querySelectorAll('[data-admin-state]').forEach(function (b) { b.classList.remove('is-active'); });
                btn.classList.add('is-active');
                var state = btn.getAttribute('data-admin-state');
                var health = document.getElementById('admin-health-line');
                var syncBox = document.getElementById('admin-sync-box');
                if (state === 'fallback') {
                    health.textContent = '远端网关当前离线，已自动启用本地内置 2026 / 2027 国务院节假日快照，日历与工时计算正常可用';
                    syncBox.textContent = '当前数据源：本地内置快照（bundled · 断网零依赖回退生效中）';
                } else {
                    health.textContent = '法定节假日数据已与公共网关同步（版本 2026.12.11-2 · 内置 2026 / 2027 快照）';
                    syncBox.textContent = '当前数据源：远端已校验缓存（SHA-256 一致 · 最近同步 2026-12-11 07:00 UTC+8）';
                }
            });
        });

        var enableBox = document.getElementById('proto-enable-lunar');
        var subRows = document.getElementById('proto-sub-rows');
        enableBox.addEventListener('change', function () {
            subRows.hidden = !enableBox.checked;
        });

        var helpBtn = document.getElementById('toggle-help-btn');
        var helpDrawer = document.getElementById('admin-help-drawer');
        helpBtn.addEventListener('click', function () {
            helpDrawer.hidden = !helpDrawer.hidden;
        });
    });
})();
