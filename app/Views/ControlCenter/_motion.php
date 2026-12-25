<?php
/**
 * Control Center motion helpers — counters, glide lists, fold-save, context meters.
 * Theme-safe (uses CSS variables). Respects prefers-reduced-motion via CSS.
 */
?>
<script>
(function (window, document) {
    if (window.CCMotion) { return; }

    function reduceMotion() {
        try {
            return window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
        } catch (e) {
            return false;
        }
    }

    function animateCount(el, to, duration) {
        if (!el) { return; }
        var target = Number(to);
        if (!isFinite(target)) {
            el.textContent = String(to);
            return;
        }
        if (reduceMotion()) {
            el.textContent = String(Math.round(target));
            return;
        }
        var from = Number(el.getAttribute('data-cc-count-from') || el.textContent.replace(/[^\d.-]/g, '')) || 0;
        var start = null;
        var ms = duration || 780;
        el.classList.add('is-ticking');
        function frame(ts) {
            if (start === null) { start = ts; }
            var p = Math.min(1, (ts - start) / ms);
            var eased = 1 - Math.pow(1 - p, 3);
            var val = from + (target - from) * eased;
            el.textContent = (Math.abs(target - from) >= 20)
                ? String(Math.round(val))
                : (Number.isInteger(target) ? String(Math.round(val)) : val.toFixed(1));
            if (p < 1) {
                window.requestAnimationFrame(frame);
            } else {
                el.textContent = String(Math.round(target) === target ? Math.round(target) : target);
                el.classList.remove('is-ticking');
            }
        }
        window.requestAnimationFrame(frame);
    }

    function bootCounters(root) {
        var scope = root || document;
        scope.querySelectorAll('.cc-kpi-strip .cc-kpi-value').forEach(function (el) {
            if (el.getAttribute('data-cc-count')) { return; }
            var raw = String(el.textContent || '').replace(/[^\d.-]/g, '');
            if (raw === '' || !isFinite(Number(raw))) { return; }
            el.setAttribute('data-cc-count', raw);
            el.classList.add('cc-count');
            el.textContent = '0';
        });
        scope.querySelectorAll('[data-cc-count]').forEach(function (el) {
            if (el.getAttribute('data-cc-count-done') === '1') { return; }
            el.setAttribute('data-cc-count-done', '1');
            var to = el.getAttribute('data-cc-count');
            animateCount(el, to);
        });
    }

    function bootKpiSlots() {
        var cards = document.querySelectorAll('body.cc-standalone .cc-kpi-card');
        for (var i = 0; i < cards.length; i++) {
            cards[i].setAttribute('data-kpi-slot', String((i % 12) + 1));
        }
    }

    function bootMeters(root) {
        var scope = root || document;
        scope.querySelectorAll('[data-cc-meter]').forEach(function (meter) {
            var pct = Number(meter.getAttribute('data-cc-meter') || 0);
            if (!isFinite(pct)) { pct = 0; }
            pct = Math.max(0, Math.min(100, pct));
            var ring = meter.querySelector('.cc-context-ring');
            if (ring) {
                ring.style.setProperty('--cc-meter-pct', String(pct));
            }
            meter.querySelectorAll('.cc-context-fill[data-width]').forEach(function (fill) {
                var w = Number(fill.getAttribute('data-width') || 0);
                window.requestAnimationFrame(function () {
                    fill.style.width = Math.max(0, Math.min(100, w)) + '%';
                });
            });
        });
    }

    function bootGlideLists(root) {
        var scope = root || document;
        scope.querySelectorAll('.cc-glide-list').forEach(function (list) {
            if (list.getAttribute('data-cc-glide-ready') === '1') { return; }
            list.setAttribute('data-cc-glide-ready', '1');
            var cursor = list.querySelector('.cc-glide-cursor');
            if (!cursor) {
                cursor = document.createElement('div');
                cursor.className = 'cc-glide-cursor';
                list.insertBefore(cursor, list.firstChild);
            }
            function moveTo(row) {
                if (!row || reduceMotion()) { return; }
                var listBox = list.getBoundingClientRect();
                var rowBox = row.getBoundingClientRect();
                var top = rowBox.top - listBox.top + list.scrollTop;
                var height = rowBox.height;
                list.classList.add('is-active');
                cursor.style.top = top + 'px';
                cursor.style.height = height + 'px';
            }
            list.addEventListener('mouseover', function (e) {
                var row = e.target.closest('tbody tr, .cc-anim-item');
                if (row && list.contains(row)) { moveTo(row); }
            });
            list.addEventListener('mouseleave', function () {
                list.classList.remove('is-active');
            });
        });
    }

    function foldSave(target) {
        var el = typeof target === 'string' ? document.querySelector(target) : target;
        if (!el || reduceMotion()) { return; }
        el.classList.remove('is-folding');
        // reflow
        void el.offsetWidth;
        el.classList.add('cc-fold-save', 'is-folding');
        window.setTimeout(function () {
            el.classList.remove('is-folding');
        }, 700);
    }

    function bootSpotlights(root) {
        var scope = root || document;
        if (scope.getAttribute && scope.getAttribute('data-cc-spot-ready') === '1') { return; }
        if (document.documentElement.getAttribute('data-cc-spot-ready') === '1') { return; }
        document.documentElement.setAttribute('data-cc-spot-ready', '1');

        var proximity = 90;
        var pointer = { x: 0, y: 0, active: false, at: 0 };
        var spots = [];

        function cardsNow() {
            return document.querySelectorAll('body.cc-standalone .cc-kpi-card');
        }

        function ensureSpot(card) {
            if (!card._ccSpot) {
                card._ccSpot = { x: 50, y: 40, o: 0, tx: 50, ty: 40, to: 0, rx: 0, ry: 0, trx: 0, try: 0 };
                spots.push(card);
            }
            return card._ccSpot;
        }

        function aim(clientX, clientY) {
            var cards = cardsNow();
            for (var i = 0; i < cards.length; i++) {
                var card = cards[i];
                var spot = ensureSpot(card);
                var box = card.getBoundingClientRect();
                var dx = 0;
                var dy = 0;
                if (clientX < box.left) { dx = box.left - clientX; }
                else if (clientX > box.right) { dx = clientX - box.right; }
                if (clientY < box.top) { dy = box.top - clientY; }
                else if (clientY > box.bottom) { dy = clientY - box.bottom; }
                var dist = Math.sqrt(dx * dx + dy * dy);
                var inside = dist <= 0;
                spot.tx = ((clientX - box.left) / Math.max(box.width, 1)) * 100;
                spot.ty = ((clientY - box.top) / Math.max(box.height, 1)) * 100;
                spot.to = dist > proximity ? 0 : (inside ? 1 : Math.max(0, 1 - dist / proximity));
                if (inside && !reduceMotion()) {
                    spot.trx = ((0.5 - (spot.ty / 100)) * 7).toFixed(2);
                    spot.try = (((spot.tx / 100) - 0.5) * 8).toFixed(2);
                } else {
                    spot.trx = 0;
                    spot.try = 0;
                }
            }
        }

        function tick(ts) {
            var idle = !pointer.active || (ts - pointer.at > 1400);
            var cards = cardsNow();
            for (var i = 0; i < cards.length; i++) {
                var card = cards[i];
                var spot = ensureSpot(card);
                if (idle && !reduceMotion()) {
                    var wave = (ts / 1800) + i * 0.7;
                    spot.tx = 50 + Math.sin(wave) * 28;
                    spot.ty = 42 + Math.cos(wave * 0.85) * 22;
                    spot.to = 0.42;
                    spot.trx = 0;
                    spot.try = 0;
                }
                spot.x += (spot.tx - spot.x) * 0.18;
                spot.y += (spot.ty - spot.y) * 0.18;
                spot.o += (spot.to - spot.o) * 0.16;
                spot.rx += (Number(spot.trx) - spot.rx) * 0.16;
                spot.ry += (Number(spot.try) - spot.ry) * 0.16;
                card.style.setProperty('--cc-spot-x', spot.x.toFixed(2) + '%');
                card.style.setProperty('--cc-spot-y', spot.y.toFixed(2) + '%');
                card.style.setProperty('--cc-spot-o', spot.o.toFixed(3));
                card.style.setProperty('--cc-tilt-x', spot.rx.toFixed(2) + 'deg');
                card.style.setProperty('--cc-tilt-y', spot.ry.toFixed(2) + 'deg');
            }
            window.requestAnimationFrame(tick);
        }

        document.addEventListener('pointermove', function (e) {
            pointer.x = e.clientX;
            pointer.y = e.clientY;
            pointer.active = true;
            pointer.at = performance.now();
            aim(e.clientX, e.clientY);
        }, { passive: true });
        document.addEventListener('pointerleave', function () {
            pointer.active = false;
        });
        if (!reduceMotion()) {
            window.requestAnimationFrame(tick);
        }
    }

    function bootAll(root) {
        bootKpiSlots();
        bootCounters(root);
        bootMeters(root);
        bootGlideLists(root);
        bootSpotlights(root);
    }

    window.CCMotion = {
        count: animateCount,
        boot: bootAll,
        foldSave: foldSave,
        bootCounters: bootCounters,
        bootMeters: bootMeters,
        bootGlideLists: bootGlideLists
    };

    function onReady() {
        bootAll(document);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', onReady);
    } else {
        onReady();
    }

    // Re-boot after AJAX modal content / soft navigations
    document.addEventListener('ajaxSuccess', function () {
        window.setTimeout(function () { bootAll(document); }, 30);
    });
    if (window.jQuery) {
        jQuery(document).on('ajaxComplete shown.bs.modal', function () {
            window.setTimeout(function () { bootAll(document); }, 40);
        });
        jQuery(document).on('submit', '#ajaxModal form.general-form, #ajaxModal form.cc-mini-form, #ajaxModal form.cc-brand-form', function () {
            var footer = document.querySelector('#ajaxModal .modal-footer');
            var body = document.querySelector('#ajaxModal .modal-content');
            foldSave(footer || body);
        });
    }
})(window, document);
</script>
