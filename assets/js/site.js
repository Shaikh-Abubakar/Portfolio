/*
 * Progressive-enhancement layer. Every page works without this file.
 * Features: scroll progress, header state, scroll reveals, rotating hero word,
 * count-up numbers, card spotlight + tilt, confetti burst.
 * All motion is skipped when the visitor prefers reduced motion.
 */
(function () {
    'use strict';

    var reduceMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var finePointer = window.matchMedia && window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var doc = document.documentElement;

    /* ---------- Confetti (also used by like button / contact success) ---------- */
    var COLORS = ['#6c4cff', '#ff4fa3', '#ff7a59', '#ffb62e', '#12c2a5', '#3aa5ff'];

    function confetti(x, y) {
        if (reduceMotion) return;
        var layer = document.createElement('div');
        layer.className = 'confetti';
        layer.setAttribute('aria-hidden', 'true');
        for (var i = 0; i < 26; i++) {
            var piece = document.createElement('i');
            var angle = Math.random() * Math.PI * 2;
            var distance = 70 + Math.random() * 110;
            piece.style.left = x + 'px';
            piece.style.top = y + 'px';
            piece.style.background = COLORS[i % COLORS.length];
            piece.style.setProperty('--dx', Math.cos(angle) * distance + 'px');
            piece.style.setProperty('--dy', Math.sin(angle) * distance - 40 + 'px');
            piece.style.setProperty('--rot', Math.round(Math.random() * 540 - 270) + 'deg');
            piece.style.animationDelay = Math.round(Math.random() * 80) + 'ms';
            layer.appendChild(piece);
        }
        document.body.appendChild(layer);
        window.setTimeout(function () { layer.remove(); }, 1400);
    }
    window.PF = { confetti: confetti };

    /* ---------- Scroll progress bar + header shadow ---------- */
    var bar = document.querySelector('.scroll-progress span');
    var header = document.querySelector('.site-header');
    var ticking = false;

    function onScroll() {
        if (ticking) return;
        ticking = true;
        window.requestAnimationFrame(function () {
            var max = doc.scrollHeight - window.innerHeight;
            var ratio = max > 0 ? Math.min(1, window.scrollY / max) : 0;
            if (bar) bar.style.transform = 'scaleX(' + ratio.toFixed(4) + ')';
            if (header) header.classList.toggle('is-scrolled', window.scrollY > 12);
            ticking = false;
        });
    }
    window.addEventListener('scroll', onScroll, { passive: true });
    window.addEventListener('resize', onScroll, { passive: true });
    onScroll();

    if (reduceMotion) return;

    /* ---------- Scroll reveal ---------- */
    var revealSelector = [
        '.section__head', '.project-card', '.project-row', '.skill-group', '.stat-row__item',
        '.cta__panel', '.contact-form', '.project-detail > *', '.page-head > *',
        '.admin-stat-card', '.admin-message-list__item', '.admin-section', '.admin-table-wrap'
    ].join(', ');

    if ('IntersectionObserver' in window) {
        var revealObserver = new IntersectionObserver(function (entries, instance) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                entry.target.classList.add('is-visible');
                instance.unobserve(entry.target);
            });
        }, { threshold: 0.12, rootMargin: '0px 0px -40px 0px' });

        document.querySelectorAll(revealSelector).forEach(function (element, index) {
            element.classList.add('js-reveal');
            element.style.transitionDelay = (Math.min(index % 4, 3) * 70) + 'ms';
            revealObserver.observe(element);
        });

        /* Count-up numbers start when they scroll into view. */
        var countObserver = new IntersectionObserver(function (entries, instance) {
            entries.forEach(function (entry) {
                if (!entry.isIntersecting) return;
                countUp(entry.target);
                instance.unobserve(entry.target);
            });
        }, { threshold: 0.4 });

        document.querySelectorAll('[data-count]').forEach(function (element) {
            countObserver.observe(element);
        });
    }

    function countUp(element) {
        var target = parseInt(element.getAttribute('data-count'), 10);
        if (isNaN(target) || target < 1) return;
        var duration = 1100;
        var start = null;
        element.textContent = '0';

        function frame(now) {
            if (start === null) start = now;
            var progress = Math.min(1, (now - start) / duration);
            var eased = 1 - Math.pow(1 - progress, 3);
            element.textContent = Math.round(target * eased).toLocaleString();
            if (progress < 1) window.requestAnimationFrame(frame);
        }
        window.requestAnimationFrame(frame);
    }

    /* ---------- Rotating hero word ---------- */
    var rotator = document.querySelector('.hero__rotator');
    if (rotator) {
        var words = (rotator.getAttribute('data-words') || '').split(',').filter(Boolean);
        var wordEl = rotator.querySelector('.hero__rotator-word');
        var current = 0;

        if (words.length > 1 && wordEl) {
            window.setInterval(function () {
                wordEl.classList.add('is-leaving');
                window.setTimeout(function () {
                    current = (current + 1) % words.length;
                    wordEl.textContent = words[current];
                    wordEl.classList.remove('is-leaving');
                    wordEl.classList.add('is-entering');
                    window.setTimeout(function () { wordEl.classList.remove('is-entering'); }, 380);
                }, 320);
            }, 2600);
        }
    }

    /* ---------- Cursor spotlight + gentle tilt ---------- */
    if (finePointer) {
        document.querySelectorAll(
            '.project-card, .project-row, .stat-row__item, .skill-group, .admin-stat-card'
        ).forEach(function (card) {
            var tilt = card.classList.contains('project-card');

            card.addEventListener('pointermove', function (event) {
                var rect = card.getBoundingClientRect();
                var x = event.clientX - rect.left;
                var y = event.clientY - rect.top;
                card.style.setProperty('--mx', x + 'px');
                card.style.setProperty('--my', y + 'px');

                if (tilt) {
                    card.style.setProperty('--rx', (((y / rect.height) - 0.5) * -6).toFixed(2) + 'deg');
                    card.style.setProperty('--ry', (((x / rect.width) - 0.5) * 6).toFixed(2) + 'deg');
                }
            });

            card.addEventListener('pointerleave', function () {
                card.style.removeProperty('--rx');
                card.style.removeProperty('--ry');
            });
        });
    }
})();
