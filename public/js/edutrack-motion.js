// Page motion. Each layout picks a level with <html data-motion="...">:
// - full  (student pages): titles appear word by word, cards fade in and lift on hover, Lenis smooth scroll
// - light (lecturer pages): cards fade in quickly and lift on hover; titles and scrolling stay normal
// - hover (admin pages):    only a soft shadow on small cards; nothing moves, so saving a form does not replay animations
// Only the student layout loads lenis.min.js, and the admin layout does not load GSAP at all.
// Everything is skipped when the user's system asks for reduced motion.
(function () {
    'use strict';

    var root = document.documentElement;
    var level = root.getAttribute('data-motion') || 'full';

    var TITLE_SELECTOR = '.page-title, .card__title, .admin-content h1, .admin-panel h2, .system-data-card h2, .page-heading h1, .dashboard-card__title';
    var CARD_SELECTOR = '.card, .dashboard-card, .stat-card, .subject-card, .eu-card-task, .admin-card, .admin-panel, .system-data-card, .pc-card';
    // Cards that must not move on hover: draggable task cards and cards holding pop-ups.
    var NO_HOVER_SELECTOR = '.eu-card-task';
    var HOLDS_POPUP_SELECTOR = '.admin-modal, .photo-crop-modal, [role="dialog"], details';
    // Large cards (full tables, long lists) stay still so the text does not jump while reading.
    var MAX_HOVER_HEIGHT = 360;

    function showEverything() {
        root.classList.add('et-motion-ready');
    }

    if (!root.classList.contains('et-motion')) {
        showEverything();
        return;
    }

    var cards = Array.prototype.filter.call(document.querySelectorAll(CARD_SELECTOR), function (card) {
        // A card inside another card moves with its parent.
        return !card.parentElement.closest(CARD_SELECTOR);
    });
    var canHover = window.matchMedia('(hover: hover) and (pointer: fine)').matches;
    var hoverCards = !canHover ? [] : cards.filter(function (card) {
        return !card.matches(NO_HOVER_SELECTOR) && !card.querySelector(HOLDS_POPUP_SELECTOR);
    });

    /* ---------- Admin: shadow only ---------- */

    if (level === 'hover') {
        hoverCards.forEach(function (card) {
            if (card.offsetHeight <= MAX_HOVER_HEIGHT) {
                card.classList.add('et-hover-card');
            }
        });
        showEverything();
        return;
    }

    if (!window.gsap || !window.ScrollTrigger) {
        showEverything();
        return;
    }

    var gsap = window.gsap;
    gsap.registerPlugin(window.ScrollTrigger);
    var isFull = level === 'full';

    /* ---------- Which element scrolls ---------- */

    // Lecturer pages on a computer scroll inside .main-content (the page itself stays still);
    // on phones, and on student pages, the whole window scrolls.
    var scroller = window;
    var lecturerMain = document.querySelector('.main-content');
    if (lecturerMain && /(auto|scroll)/.test(window.getComputedStyle(lecturerMain).overflowY)) {
        scroller = lecturerMain;
        window.ScrollTrigger.defaults({ scroller: scroller });
    }

    /* ---------- Smooth scroll (student pages only) ---------- */

    var lenis = null;
    if (isFull && window.Lenis) {
        var lenisOptions = {
            lerp: 0.1,
            // Tables, pop-up lists and other boxes that scroll on their own keep their normal scroll.
            allowNestedScroll: true,
            prevent: function (node) {
                return insideFixedBox(node);
            }
        };
        if (scroller !== window) {
            lenisOptions.wrapper = scroller;
            lenisOptions.content = scroller.firstElementChild || scroller;
        }
        lenis = new window.Lenis(lenisOptions);

        if (scroller !== window && window.ResizeObserver) {
            // Lenis only watches one child; re-measure when any section grows.
            var resizeWatcher = new ResizeObserver(function () {
                lenis.resize();
            });
            Array.prototype.forEach.call(scroller.children, function (child) {
                resizeWatcher.observe(child);
            });
        }
        lenis.on('scroll', window.ScrollTrigger.update);
        gsap.ticker.add(function (time) {
            lenis.raf(time * 1000);
        });
        gsap.ticker.lagSmoothing(0);

        // Stop smooth scroll while an admin pop-up is open.
        new MutationObserver(function () {
            if (document.body.classList.contains('admin-modal-open')) {
                lenis.stop();
            } else {
                lenis.start();
            }
        }).observe(document.body, { attributes: true, attributeFilter: ['class'] });
    }

    function insideFixedBox(node) {
        for (var el = node; el && el !== document.body && el.nodeType === 1; el = el.parentElement) {
            if (window.getComputedStyle(el).position === 'fixed') {
                return true;
            }
        }
        return false;
    }

    /* ---------- Titles: word by word (student pages only) ---------- */

    function splitWords(heading) {
        var walker = document.createTreeWalker(heading, NodeFilter.SHOW_TEXT);
        var textNodes = [];
        while (walker.nextNode()) {
            if (walker.currentNode.nodeValue.trim() !== '') {
                textNodes.push(walker.currentNode);
            }
        }

        var words = [];
        textNodes.forEach(function (textNode) {
            var fragment = document.createDocumentFragment();
            textNode.nodeValue.split(/(\s+)/).forEach(function (part) {
                if (part === '') {
                    return;
                }
                if (/^\s+$/.test(part)) {
                    fragment.appendChild(document.createTextNode(part));
                    return;
                }
                var word = document.createElement('span');
                word.className = 'et-word';
                word.textContent = part;
                fragment.appendChild(word);
                words.push(word);
            });
            textNode.parentNode.replaceChild(fragment, textNode);
        });

        return words;
    }

    if (isFull) {
        document.querySelectorAll(TITLE_SELECTOR).forEach(function (heading) {
            var words = splitWords(heading);
            if (words.length === 0) {
                return;
            }
            gsap.fromTo(words,
                { autoAlpha: 0, yPercent: 60 },
                {
                    autoAlpha: 1,
                    yPercent: 0,
                    duration: 0.6,
                    ease: 'power3.out',
                    stagger: 0.08,
                    clearProps: 'transform',
                    scrollTrigger: { trigger: heading, scroller: scroller, start: 'top 90%', once: true }
                });
        });
    }

    /* ---------- Cards: enter (lecturer pages use a shorter, quicker version) ---------- */

    var enter = isFull
        ? { y: 28, duration: 0.6, stagger: 0.08 }
        : { y: 10, duration: 0.3, stagger: 0.04 };

    gsap.set(cards, { autoAlpha: 0, y: enter.y });
    window.ScrollTrigger.batch(cards, {
        scroller: scroller,
        start: 'top 92%',
        once: true,
        onEnter: function (batch) {
            gsap.to(batch, {
                autoAlpha: 1,
                y: 0,
                duration: enter.duration,
                ease: 'power2.out',
                stagger: enter.stagger,
                // No transform left behind, so pop-ups inside a card still cover the whole screen.
                clearProps: 'transform,opacity,visibility'
            });
        }
    });

    /* ---------- Cards: hover ---------- */

    hoverCards.forEach(function (card) {
        card.classList.add('et-hover-card');
        card.addEventListener('mouseenter', function () {
            if (card.offsetHeight > MAX_HOVER_HEIGHT) {
                return;
            }
            gsap.to(card, { y: -4, duration: 0.25, ease: 'power2.out', overwrite: 'auto' });
        });
        card.addEventListener('mouseleave', function () {
            gsap.to(card, { y: 0, duration: 0.3, ease: 'power2.out', overwrite: 'auto', clearProps: 'transform' });
        });
    });

    showEverything();
    window.addEventListener('load', function () {
        window.ScrollTrigger.refresh();
    });
})();
