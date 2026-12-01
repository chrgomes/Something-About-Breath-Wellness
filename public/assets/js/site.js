/* Public site behaviour: header state, scroll reveal, confirmations, cookie consent + GA4. */
(function () {
    'use strict';
    document.documentElement.classList.add('js');

    // Header shadow / solid background after scrolling
    var header = document.querySelector('[data-header]');
    if (header) {
        var onScroll = function () { header.classList.toggle('is-scrolled', window.scrollY > 24); };
        onScroll();
        window.addEventListener('scroll', onScroll, { passive: true });
    }

    // Reveal on scroll (respects reduced motion via CSS)
    var revealEls = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && revealEls.length) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-visible');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px', threshold: 0.05 });
        revealEls.forEach(function (el, i) {
            el.style.transitionDelay = Math.min(i % 4, 3) * 80 + 'ms';
            io.observe(el);
        });
    } else {
        revealEls.forEach(function (el) { el.classList.add('is-visible'); });
    }

    // Confirm before destructive public actions (e.g. cancelling a booking)
    document.addEventListener('submit', function (e) {
        var msg = e.target.getAttribute && e.target.getAttribute('data-confirm');
        if (msg && !window.confirm(msg)) {
            e.preventDefault();
        }
    });

    // Move focus to important alerts after a redirect (screen-reader friendly)
    var auto = document.querySelector('[data-autofocus]');
    if (auto) {
        auto.focus();
    }

    // Cookie consent + Google Analytics 4 (only loaded after explicit consent)
    var script = document.getElementById('site-js');
    var gaId = script && script.getAttribute('data-ga');
    var banner = document.querySelector('[data-cookie-banner]');
    var KEY = 'cookie-consent';

    function readConsent() {
        try { return window.localStorage.getItem(KEY); } catch (err) { return null; }
    }
    function writeConsent(v) {
        try { window.localStorage.setItem(KEY, v); } catch (err) { /* storage blocked */ }
    }
    function loadAnalytics() {
        if (!gaId || window.__gaLoaded || !/^G-[A-Z0-9]+$/i.test(gaId)) { return; }
        window.__gaLoaded = true;
        var s = document.createElement('script');
        s.async = true;
        s.src = 'https://www.googletagmanager.com/gtag/js?id=' + encodeURIComponent(gaId);
        document.head.appendChild(s);
        window.dataLayer = window.dataLayer || [];
        window.gtag = function () { window.dataLayer.push(arguments); };
        window.gtag('js', new Date());
        window.gtag('config', gaId, { anonymize_ip: true });
    }

    if (gaId && banner) {
        var consent = readConsent();
        if (consent === 'accept') {
            loadAnalytics();
        } else if (consent === null) {
            banner.hidden = false;
        }
        banner.addEventListener('click', function (e) {
            var choice = e.target.getAttribute('data-cookie-choice');
            if (!choice) { return; }
            writeConsent(choice);
            banner.hidden = true;
            if (choice === 'accept') { loadAnalytics(); }
        });
        var settingsBtn = document.querySelector('[data-cookie-settings]');
        if (settingsBtn) {
            settingsBtn.addEventListener('click', function () { banner.hidden = false; banner.querySelector('button').focus(); });
        }
    }
})();
