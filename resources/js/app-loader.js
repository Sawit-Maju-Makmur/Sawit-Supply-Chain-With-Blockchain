/**
 * Garis progres navigasi atas layar (3px #1F7A4F dengan ujung emas #D98E04).
 * Aktif saat klik tautan internal atau kirim form halaman yang sama,
 * dan otomatis berhenti/reset saat halaman tampil termasuk dari bfcache (tombol Back).
 */

const DOWNLOAD_EXT_RE = /\.(pdf|png|jpe?g|webp|gif|svg|csv|xlsx?|docx?|zip|rar)$/i;
const DOWNLOAD_PATH_RE = /(\/qr\.(pdf|png|jpg)|\/export\b|\/download\b|\/file\b)/i;
const DOWNLOAD_FORMATS = new Set(['pdf', 'csv', 'xlsx', 'xls', 'excel', 'png', 'jpg', 'jpeg']);

function isDownloadUrl(url) {
    if (DOWNLOAD_EXT_RE.test(url.pathname) || DOWNLOAD_PATH_RE.test(url.pathname)) {
        return true;
    }
    if (url.searchParams.has('download') || url.searchParams.get('inline') === '1') {
        return true;
    }
    const fmt = (url.searchParams.get('format') || '').toLowerCase();
    if (fmt && DOWNLOAD_FORMATS.has(fmt)) {
        return true;
    }

    return false;
}

function shouldTrackLink(link, event) {
    if (!link || event.defaultPrevented) return false;
    if (event.button !== 0 || event.metaKey || event.ctrlKey || event.shiftKey || event.altKey) return false;

    const rawHref = (link.getAttribute('href') || '').trim();
    if (!rawHref || rawHref.startsWith('#') || rawHref.startsWith('mailto:') || rawHref.startsWith('tel:') || rawHref.startsWith('javascript:')) {
        return false;
    }

    const target = (link.getAttribute('target') || '').trim().toLowerCase();
    if (target && target !== '_self') {
        return false;
    }

    if (
        link.hasAttribute('download')
        || link.hasAttribute('data-no-progress')
        || link.matches('[data-qr-action-print], [data-qr-action-pdf], [data-qr-action-png], [data-qr-action-jpg]')
    ) {
        return false;
    }

    let parsed;
    try {
        parsed = new URL(rawHref, window.location.href);
    } catch {
        return false;
    }

    if (parsed.origin !== window.location.origin) {
        return false;
    }

    // Abaikan tautan ke halaman yang sama dengan hash saja
    if (parsed.pathname === window.location.pathname && parsed.search === window.location.search && parsed.hash) {
        return false;
    }

    if (isDownloadUrl(parsed)) {
        return false;
    }

    return true;
}

function shouldTrackForm(form, event) {
    if (!form || event.defaultPrevented) return false;
    if (form.hasAttribute('data-no-progress')) return false;

    const target = (form.getAttribute('target') || '').trim().toLowerCase();
    if (target && target !== '_self') {
        return false;
    }

    const action = (form.getAttribute('action') || window.location.href).trim();
    try {
        const parsed = new URL(action, window.location.href);
        if (parsed.origin !== window.location.origin) {
            return false;
        }
        if (isDownloadUrl(parsed)) {
            return false;
        }
    } catch {
        return false;
    }

    // Jika form mengirim format ekspor file langsung (mis. unduh PDF/Excel PBI 17), jangan tampilkan garis macet
    const formatInput = form.querySelector('[name="format"]');
    if (formatInput && DOWNLOAD_FORMATS.has(String(formatInput.value || '').toLowerCase())) {
        return false;
    }

    return true;
}

function initNavProgress() {
    if (window.__sipsNavProgressInitialized) return;
    window.__sipsNavProgressInitialized = true;

    const container = document.getElementById('sips-nav-progress');
    const bar = document.getElementById('sips-nav-progress-bar');
    if (!container || !bar) return;

    let active = false;
    let progress = 0;
    let trickleTimer = null;
    let safetyTimer = null;

    const reset = () => {
        active = false;
        progress = 0;
        if (trickleTimer) {
            window.clearInterval(trickleTimer);
            trickleTimer = null;
        }
        if (safetyTimer) {
            window.clearTimeout(safetyTimer);
            safetyTimer = null;
        }
        container.classList.remove('is-active');
        bar.style.width = '0%';
    };

    const start = () => {
        if (active) return;
        active = true;
        progress = 18;
        bar.style.width = `${progress}%`;
        container.classList.add('is-active');

        trickleTimer = window.setInterval(() => {
            if (!active) return;
            progress = Math.min(82, progress + Math.max(1.5, (82 - progress) * 0.18));
            bar.style.width = `${progress.toFixed(1)}%`;
        }, 180);

        // Pengaman: jangan biarkan garis progres macet bila navigasi dibatalkan browser
        safetyTimer = window.setTimeout(reset, 8000);
    };

    document.addEventListener('click', (event) => {
        const link = event.target instanceof Element ? event.target.closest('a[href]') : null;
        if (shouldTrackLink(link, event)) {
            start();
        }
    }, false);

    document.addEventListener('submit', (event) => {
        const form = event.target instanceof HTMLFormElement ? event.target : null;
        if (shouldTrackForm(form, event)) {
            start();
        }
    }, false);

    window.addEventListener('pageshow', () => {
        reset();
    });

    window.addEventListener('pagehide', () => {
        reset();
    });

    window.__sipsNavProgress = { start, reset };
}

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', initNavProgress);
} else {
    initNavProgress();
}
