{{-- Animated splash screen UNCP Room.
     Ditampilkan sekali per tab/session (sessionStorage: uncpSplashSeen).
     Sinyal utama kesiapan: window.load, dengan minimum display 2500 ms sejak
     splash muncul (bukan ditambahkan setelah load). Progress visual maksimal
     90% sebelum load; fallback 8 detik mencegah loading tanpa akhir. Semua
     style/script inline agar overlay ter-paint sedini mungkin. --}}
<style>
    html.uncp-splash-active {
        background-color: #102B22;
    }

    #uncp-splash {
        position: fixed;
        inset: 0;
        z-index: 9999;
        display: flex;
        align-items: center;
        justify-content: center;
        overflow: hidden;
        background: #102B22;
        color: #FFFFFF;
        font-family: 'Instrument Sans', ui-sans-serif, system-ui, -apple-system, 'Segoe UI', sans-serif;
        touch-action: none;
        opacity: 1;
        transition: opacity 0.6s ease;
    }

    #uncp-splash.uncp-splash--out {
        opacity: 0;
        pointer-events: none;
    }

    #uncp-splash .uncp-splash__bg {
        position: absolute;
        inset: 0;
        background:
            radial-gradient(620px 620px at 50% 38%, rgba(8, 122, 67, 0.30), transparent 70%),
            radial-gradient(520px 420px at 72% 78%, rgba(234, 191, 38, 0.09), transparent 72%),
            linear-gradient(160deg, #102B22 0%, #0C211A 55%, #102B22 100%);
    }

    #uncp-splash .uncp-splash__inner {
        position: relative;
        z-index: 1;
        display: flex;
        flex-direction: column;
        align-items: center;
        padding: 24px;
        text-align: center;
    }

    #uncp-splash .uncp-splash__logo-wrap {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: center;
        width: clamp(88px, 22vw, 108px);
        height: clamp(88px, 22vw, 108px);
        margin-bottom: 30px;
    }

    #uncp-splash .uncp-splash__glow {
        position: absolute;
        inset: -34%;
        border-radius: 9999px;
        background: radial-gradient(circle, rgba(8, 122, 67, 0.55) 0%, rgba(234, 191, 38, 0.20) 45%, transparent 72%);
        filter: blur(18px);
        opacity: 0.6;
        animation: uncp-splash-glow 2.6s ease-in-out 0.4s infinite;
        will-change: opacity, transform;
    }

    #uncp-splash .uncp-splash__logo {
        position: relative;
        width: 100%;
        height: 100%;
        object-fit: contain;
        padding: 8px;
        border-radius: 24px;
        background: rgba(255, 255, 255, 0.06);
        box-shadow:
            0 0 36px rgba(8, 122, 67, 0.40),
            0 0 78px rgba(234, 191, 38, 0.14);
        animation: uncp-splash-logo-in 0.8s cubic-bezier(0.16, 1, 0.3, 1) both;
    }

    #uncp-splash .uncp-splash__title {
        margin: 0;
        font-size: clamp(1.25rem, 5vw, 1.65rem);
        font-weight: 700;
        letter-spacing: 0.30em;
        padding-left: 0.30em;
        color: #FFFFFF;
        animation: uncp-splash-rise 0.6s ease-out 0.35s both;
    }

    #uncp-splash .uncp-splash__subtitle {
        margin: 10px 0 0;
        font-size: clamp(0.62rem, 2.4vw, 0.72rem);
        font-weight: 500;
        letter-spacing: 0.16em;
        text-transform: uppercase;
        color: rgba(238, 245, 239, 0.55);
        animation: uncp-splash-rise 0.6s ease-out 0.50s both;
    }

    #uncp-splash .uncp-splash__progress {
        display: flex;
        align-items: center;
        gap: 12px;
        margin-top: 42px;
        animation: uncp-splash-rise 0.6s ease-out 0.65s both;
    }

    #uncp-splash .uncp-splash__track {
        width: min(260px, 66vw);
        height: 4px;
        border-radius: 9999px;
        background: rgba(255, 255, 255, 0.12);
        overflow: hidden;
    }

    #uncp-splash .uncp-splash__bar {
        width: 0;
        height: 100%;
        border-radius: inherit;
        background: linear-gradient(90deg, #087A43 0%, #18A05A 55%, #EABF26 100%);
        transition: width 0.2s linear;
    }

    #uncp-splash .uncp-splash__pct {
        min-width: 38px;
        font-size: 0.72rem;
        font-variant-numeric: tabular-nums;
        font-weight: 600;
        color: rgba(255, 255, 255, 0.62);
        text-align: right;
    }

    @keyframes uncp-splash-logo-in {
        from {
            opacity: 0;
            transform: scale(0.82) translateY(8px);
        }
        to {
            opacity: 1;
            transform: scale(1) translateY(0);
        }
    }

    @keyframes uncp-splash-glow {
        0%, 100% {
            opacity: 0.55;
            transform: scale(0.96);
        }
        50% {
            opacity: 1;
            transform: scale(1.06);
        }
    }

    @keyframes uncp-splash-rise {
        from {
            opacity: 0;
            transform: translateY(10px);
        }
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    @media (prefers-reduced-motion: reduce) {
        #uncp-splash,
        #uncp-splash * {
            animation: none !important;
            transition: none !important;
        }
    }
</style>

<div id="uncp-splash" role="status" aria-label="Memuat aplikasi UNCP Room" aria-busy="true">
    <div class="uncp-splash__bg" aria-hidden="true"></div>
    <div class="uncp-splash__inner">
        <div class="uncp-splash__logo-wrap">
            <span class="uncp-splash__glow" aria-hidden="true"></span>
            <img src="{{ asset('images/uncp-logo.png') }}"
                 alt="Logo UNCP Room"
                 class="uncp-splash__logo"
                 width="96"
                 height="96"
                 decoding="async">
        </div>
        <h1 class="uncp-splash__title">UNCP ROOM</h1>
        <p class="uncp-splash__subtitle">University Room Management System</p>
        <div class="uncp-splash__progress">
            <div id="uncp-splash-track" class="uncp-splash__track" role="progressbar"
                 aria-valuemin="0" aria-valuemax="100" aria-valuenow="0">
                <div id="uncp-splash-bar" class="uncp-splash__bar"></div>
            </div>
            <span id="uncp-splash-pct" class="uncp-splash__pct" aria-hidden="true">0%</span>
        </div>
    </div>
</div>

<noscript>
    <style>#uncp-splash { display: none !important; }</style>
</noscript>

<script>
(function () {
    'use strict';

    if (window.__uncpSplashBooted) {
        return;
    }
    window.__uncpSplashBooted = true;

    var overlay = document.getElementById('uncp-splash');
    if (!overlay) {
        return;
    }

    var root = document.documentElement;
    var bar = document.getElementById('uncp-splash-bar');
    var pct = document.getElementById('uncp-splash-pct');
    var track = document.getElementById('uncp-splash-track');
    var reducedMotion = window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches;
    var SEEN_KEY = 'uncpSplashSeen';
    var MAX_BEFORE_LOAD = 90;
    var GROW_MS = 2500;
    var MIN_DISPLAY_MS = 2500;
    var FALLBACK_MS = 8000;
    var HOLD_AFTER_LOAD_MS = 500;
    var FADE_MS = reducedMotion ? 0 : 600;

    var progress = 0;
    var rafId = null;
    var startedAt = null;
    var completed = false;
    var loadReached = false;
    var minDisplayReached = false;
    var fallbackTimer = null;
    var minDisplayTimer = null;

    function hasSeenSplash() {
        try {
            return window.sessionStorage.getItem(SEEN_KEY) === '1';
        } catch (e) {
            return false;
        }
    }

    function markSeen() {
        try {
            window.sessionStorage.setItem(SEEN_KEY, '1');
        } catch (e) {
            /* sessionStorage tidak tersedia: splash tetap tampil sekali per muat halaman. */
        }
    }

    function removeOverlay() {
        if (overlay && overlay.parentNode) {
            overlay.parentNode.removeChild(overlay);
        }
        root.classList.remove('uncp-splash-active');
        markSeen();
    }

    // Kunjungan ulang dalam session/tab yang sama: hapus sebelum paint pertama.
    if (hasSeenSplash()) {
        removeOverlay();
        return;
    }

    root.classList.add('uncp-splash-active');

    function render(value) {
        progress = Math.max(0, Math.min(100, value));
        if (bar) {
            bar.style.width = progress + '%';
        }
        if (pct) {
            pct.textContent = Math.round(progress) + '%';
        }
        if (track) {
            track.setAttribute('aria-valuenow', String(Math.round(progress)));
        }
    }

    function step(timestamp) {
        if (completed) {
            return;
        }

        if (startedAt === null) {
            startedAt = timestamp;
        }

        var t = Math.min((timestamp - startedAt) / GROW_MS, 1);
        var eased = 1 - Math.pow(1 - t, 3);
        render(Math.min(eased * MAX_BEFORE_LOAD, MAX_BEFORE_LOAD));

        if (t < 1 && !completed) {
            rafId = window.requestAnimationFrame(step);
        }
    }

    function maybeComplete() {
        if (!completed && loadReached && minDisplayReached) {
            complete();
        }
    }

    function handleLoad() {
        loadReached = true;
        maybeComplete();
    }

    function complete() {
        if (completed) {
            return;
        }
        completed = true;

        if (rafId !== null) {
            window.cancelAnimationFrame(rafId);
            rafId = null;
        }
        if (fallbackTimer !== null) {
            window.clearTimeout(fallbackTimer);
            fallbackTimer = null;
        }
        if (minDisplayTimer !== null) {
            window.clearTimeout(minDisplayTimer);
            minDisplayTimer = null;
        }

        // window.load tercapai DAN minimum display terpenuhi: bar boleh 100%.
        if (bar) {
            bar.style.transition = 'width 0.35s ease-out';
        }
        render(100);
        overlay.setAttribute('aria-busy', 'false');

        window.setTimeout(function () {
            overlay.classList.add('uncp-splash--out');
            window.setTimeout(removeOverlay, FADE_MS);
        }, HOLD_AFTER_LOAD_MS);
    }

    render(0);
    rafId = window.requestAnimationFrame(step);

    // Minimum display dihitung sejak splash mulai tampil, bukan setelah load.
    minDisplayTimer = window.setTimeout(function () {
        minDisplayReached = true;
        maybeComplete();
    }, MIN_DISPLAY_MS);

    // Fail-safe: jika load tidak pernah fire, jangan menahan pengguna tanpa akhir.
    fallbackTimer = window.setTimeout(function () {
        loadReached = true;
        minDisplayReached = true;
        complete();
    }, FALLBACK_MS);

    if (document.readyState === 'complete') {
        handleLoad();
    } else {
        window.addEventListener('load', handleLoad, { once: true });
    }
})();
</script>
