@props([
    'part' => 'body',
])

@php
    $splashEnabled = (bool) config('ui.splash', false);
    $logoWhiteUrl = asset('images/brand/logo-white.png');
@endphp

@if ($part === 'head')
    @if ($splashEnabled)
        <link rel="preload" as="image" href="{{ $logoWhiteUrl }}">
        <script>
            (function () {
                try {
                    if (window.sessionStorage && window.sessionStorage.getItem('sips_splash_seen') === '1') {
                        document.documentElement.classList.add('sips-splash-skip');
                    }
                } catch (e) {}
            })();
        </script>
    @endif
    <style id="sips-app-loader-critical-css">
        #sips-nav-progress {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 3px;
            z-index: 99998;
            pointer-events: none;
            opacity: 0;
            transition: opacity 180ms ease;
        }
        #sips-nav-progress.is-active {
            opacity: 1;
        }
        #sips-nav-progress-bar {
            position: relative;
            width: 0%;
            height: 100%;
            background: linear-gradient(90deg, #1F7A4F 0%, #2B9B64 82%, #D98E04 100%);
            transition: width 180ms ease-out;
        }
        #sips-nav-progress-bar::after {
            content: '';
            position: absolute;
            top: 0;
            right: 0;
            width: 36px;
            height: 100%;
            background: #D98E04;
            box-shadow: 0 0 10px rgba(217, 142, 4, 0.9), 0 0 4px #D98E04;
            border-radius: 0 2px 2px 0;
        }

        @if ($splashEnabled)
        html.sips-splash-skip #sips-splash {
            display: none !important;
        }
        #sips-splash {
            position: fixed;
            inset: 0;
            z-index: 99999;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            background-color: #12382A;
            background-image:
                radial-gradient(circle at 50% 45%, rgba(217, 142, 4, 0.16) 0%, rgba(93, 176, 122, 0.14) 26%, transparent 60%),
                linear-gradient(135deg, #12382A 0%, #164C37 52%, #1F7A4F 100%);
            color: #FFFFFF;
            font-family: "Plus Jakarta Sans", system-ui, -apple-system, BlinkMacSystemFont, "Segoe UI", sans-serif;
            opacity: 1;
            transition: opacity 300ms ease, visibility 300ms ease;
        }
        #sips-splash.is-hiding {
            opacity: 0;
            visibility: hidden;
            pointer-events: none;
        }
        .sips-splash-inner {
            display: flex;
            flex-direction: column;
            align-items: center;
            text-align: center;
            max-width: 360px;
            width: 100%;
            animation: sipsSplashReveal 400ms cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .sips-splash-logo-wrap {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            padding: 14px 20px;
            border-radius: 16px;
            background: rgba(255, 255, 255, 0.06);
            border: 1px solid rgba(255, 255, 255, 0.12);
            box-shadow: 0 20px 50px rgba(8, 28, 20, 0.28);
            margin-bottom: 18px;
        }
        .sips-splash-logo {
            height: 54px;
            width: auto;
            display: block;
            object-fit: contain;
        }
        .sips-splash-title {
            margin: 0;
            font-size: 24px;
            line-height: 1.25;
            font-weight: 700;
            letter-spacing: -0.015em;
            color: #FFFFFF;
        }
        .sips-splash-subtitle {
            margin: 6px 0 0;
            font-size: 13px;
            line-height: 1.5;
            font-weight: 500;
            color: rgba(255, 255, 255, 0.76);
        }
        .sips-splash-track {
            position: relative;
            width: 160px;
            height: 3px;
            margin-top: 24px;
            border-radius: 9999px;
            background: rgba(255, 255, 255, 0.2);
            overflow: hidden;
        }
        .sips-splash-indicator {
            position: absolute;
            top: 0;
            left: -42%;
            width: 42%;
            height: 100%;
            border-radius: 9999px;
            background: linear-gradient(90deg, rgba(217, 142, 4, 0.25) 0%, #D98E04 55%, #F6C553 100%);
            box-shadow: 0 0 10px rgba(217, 142, 4, 0.65);
            animation: sipsSplashSlide 1.15s cubic-bezier(0.4, 0, 0.2, 1) infinite;
        }
        .sips-splash-status {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            margin-top: 12px;
            font-size: 12px;
            font-weight: 600;
            letter-spacing: 0.04em;
            color: rgba(255, 255, 255, 0.8);
        }
        .sips-splash-dots {
            display: inline-flex;
            align-items: center;
            gap: 3px;
            margin-left: 2px;
        }
        .sips-splash-dot {
            width: 4px;
            height: 4px;
            border-radius: 9999px;
            background: #D98E04;
            animation: sipsSplashDot 1.1s ease-in-out infinite;
        }
        .sips-splash-dot:nth-child(2) { animation-delay: 160ms; }
        .sips-splash-dot:nth-child(3) { animation-delay: 320ms; }

        @keyframes sipsSplashReveal {
            from { opacity: 0; transform: scale(0.94) translateY(6px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        @keyframes sipsSplashSlide {
            0% { left: -42%; width: 38%; }
            55% { left: 45%; width: 52%; }
            100% { left: 105%; width: 36%; }
        }
        @keyframes sipsSplashDot {
            0%, 80%, 100% { opacity: 0.3; transform: scale(0.8); }
            40% { opacity: 1; transform: scale(1.15); }
        }
        @media (prefers-reduced-motion: reduce) {
            #sips-splash { transition: none !important; }
            .sips-splash-inner,
            .sips-splash-indicator,
            .sips-splash-dot { animation: none !important; }
            .sips-splash-indicator { left: 0; width: 65%; }
        }
        @endif
    </style>
    @if ($splashEnabled)
        <noscript><style>#sips-splash{display:none!important;}</style></noscript>
    @endif
@else
    <div id="sips-nav-progress" class="print:hidden" aria-hidden="true">
        <div id="sips-nav-progress-bar"></div>
    </div>

    @if ($splashEnabled)
        <div
            id="sips-splash"
            class="print:hidden"
            role="status"
            aria-label="Memuat SIPS Sawit"
            aria-live="polite"
            data-sips-splash
        >
            <div class="sips-splash-inner">
                <div class="sips-splash-logo-wrap">
                    <img
                        src="{{ $logoWhiteUrl }}"
                        alt="PT Sawit Maju Makmur"
                        width="847"
                        height="240"
                        class="sips-splash-logo"
                        decoding="sync"
                        fetchpriority="high"
                    >
                </div>
                <p class="sips-splash-title">SIPS Sawit</p>
                <p class="sips-splash-subtitle">Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan</p>
                <div class="sips-splash-track" aria-hidden="true">
                    <div class="sips-splash-indicator"></div>
                </div>
                <div class="sips-splash-status" aria-hidden="true">
                    <span>Memuat</span>
                    <span class="sips-splash-dots">
                        <span class="sips-splash-dot"></span>
                        <span class="sips-splash-dot"></span>
                        <span class="sips-splash-dot"></span>
                    </span>
                </div>
            </div>
        </div>
        <script>
            (function () {
                var splash = document.getElementById('sips-splash');
                if (!splash) return;

                var storageKey = 'sips_splash_seen';
                try {
                    if (window.sessionStorage && window.sessionStorage.getItem(storageKey) === '1') {
                        splash.remove();
                        return;
                    }
                    if (window.sessionStorage) {
                        window.sessionStorage.setItem(storageKey, '1');
                    }
                } catch (e) {}

                var startedAt = (window.performance && performance.now) ? performance.now() : Date.now();
                var reducedMotion = !!(window.matchMedia && window.matchMedia('(prefers-reduced-motion: reduce)').matches);
                var minDuration = reducedMotion ? 100 : 600;
                var fadeDuration = reducedMotion ? 0 : 300;
                var maxDuration = 4000;
                var dismissed = false;
                var maxTimer = null;

                function finish() {
                    if (dismissed) return;
                    dismissed = true;
                    if (maxTimer) window.clearTimeout(maxTimer);

                    window.__sipsSplashFinishedAt = (window.performance && performance.now) ? performance.now() : Date.now();
                    window.__sipsSplashDurationMs = Math.round(window.__sipsSplashFinishedAt - startedAt);

                    if (fadeDuration === 0) {
                        splash.remove();
                        return;
                    }

                    splash.classList.add('is-hiding');
                    window.setTimeout(function () {
                        if (splash && splash.parentNode) {
                            splash.remove();
                        }
                    }, fadeDuration);
                }

                function scheduleFinish() {
                    if (dismissed) return;
                    var now = (window.performance && performance.now) ? performance.now() : Date.now();
                    var remaining = Math.max(0, minDuration - (now - startedAt));
                    window.setTimeout(finish, remaining);
                }

                maxTimer = window.setTimeout(finish, maxDuration);

                if (document.readyState === 'complete') {
                    scheduleFinish();
                } else {
                    window.addEventListener('load', scheduleFinish, { once: true });
                }
            })();
        </script>
    @endif
@endif
