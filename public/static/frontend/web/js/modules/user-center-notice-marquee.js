document.addEventListener('DOMContentLoaded', function () {
    var el = document.getElementById('topBarNoticeMarqueeText');
    if (!el) return;

    var pill = document.getElementById('topBarNoticePill');
    var container = el.parentElement; // .notice-pill-content

    var raw = el.getAttribute('data-notice-items') || '[]';
    var list;
    try {
        list = JSON.parse(raw);
    } catch (e) {
        list = [];
    }
    if (!Array.isArray(list) || list.length === 0) return;

    function normalizeItem(idx) {
        var item = list[idx];
        if (typeof item === 'string') {
            return { text: item, level: null };
        }
        if (item && typeof item === 'object') {
            return {
                text: String(item.text || ''),
                level: item.level || null
            };
        }
        return { text: '', level: null };
    }

    function applyLevel(level) {
        if (!pill || !level) return;
        pill.classList.remove('notice-level-high', 'notice-level-medium', 'notice-level-low');
        pill.classList.add('notice-level-' + level);
    }

    // 跑马灯速度配置
    var PX_PER_SEC = 28;
    var MIN_MS = 18000;
    var MAX_MS = 90000;
    var DEFAULT_SWITCH_MS = 8000;

    function computeDurationMs() {
        if (!container) return 30000;
        var textW = el.scrollWidth || 0;
        var boxW = container.getBoundingClientRect().width || 0;
        if (textW <= 0 || boxW <= 0) return 30000;

        if (textW <= boxW + 2) return 0;

        var distance = (textW + boxW) * 2;
        var ms = Math.round((distance / PX_PER_SEC) * 1000);
        if (ms < MIN_MS) ms = MIN_MS;
        if (ms > MAX_MS) ms = MAX_MS;
        return ms;
    }

    function getSwitchIntervalMs(scrollMs) {
        if (!scrollMs || scrollMs <= 0) return DEFAULT_SWITCH_MS;
        var MIN_SWITCH_MS = 8000;
        var MAX_SWITCH_MS = 20000;
        var interval = Math.round(scrollMs * 0.6);
        if (interval < MIN_SWITCH_MS) interval = MIN_SWITCH_MS;
        if (interval > MAX_SWITCH_MS) interval = MAX_SWITCH_MS;
        return interval;
    }

    function applyMarqueeForCurrentText() {
        var ms = computeDurationMs();

        if (ms === 0) {
            el.classList.remove('notice-marquee-running');
            el.style.setProperty('--notice-marquee-duration', '');
            el.style.paddingLeft = '0';
            el.style.transform = 'none';
            el.style.animation = 'none';
            return 0;
        }

        el.style.animation = '';
        el.style.paddingLeft = '';
        el.style.transform = '';
        el.style.setProperty('--notice-marquee-duration', ms + 'ms');

        el.classList.remove('notice-marquee-running');
        void el.offsetWidth;
        el.classList.add('notice-marquee-running');
        return ms;
    }

    if (list.length === 1) {
        requestAnimationFrame(function () {
            applyMarqueeForCurrentText();
        });
        return;
    }

    var idx = 0;
    var timer = null;
    var currentIntervalMs = 0;

    function restartTimer(intervalMs) {
        if (timer) clearInterval(timer);
        currentIntervalMs = intervalMs;
        timer = setInterval(function () {
            nextNotice();
        }, currentIntervalMs);
    }

    function nextNotice() {
        idx = (idx + 1) % list.length;
        var item = normalizeItem(idx);

        el.textContent = item.text;
        if (item.level) {
            applyLevel(item.level);
        }

        var scrollMs = applyMarqueeForCurrentText();
        var intervalMs = getSwitchIntervalMs(scrollMs);
        if (intervalMs !== currentIntervalMs) restartTimer(intervalMs);
    }

    var first = normalizeItem(0);
    el.textContent = first.text;
    if (first.level) {
        applyLevel(first.level);
    }
    var firstScrollMs = applyMarqueeForCurrentText();
    var firstIntervalMs = getSwitchIntervalMs(firstScrollMs);
    restartTimer(firstIntervalMs);

    window.addEventListener('resize', function () {
        var scrollMs = applyMarqueeForCurrentText();
        var intervalMs = getSwitchIntervalMs(scrollMs);
        if (intervalMs !== currentIntervalMs) restartTimer(intervalMs);
    });

    window.addEventListener('beforeunload', function() {
        if (timer) {
            clearInterval(timer);
        }
    });
});

