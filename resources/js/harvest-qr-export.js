/**
 * Modul aksi QR hasil panen SIPS Sawit:
 * - Dropdown "Cetak / Unduh QR" dengan navigasi keyboard penuh (Arrow/Home/End/Esc)
 * - Pilihan ukuran kertas (A6 / A4) untuk Cetak (PDF inline di tab baru) & Unduh PDF
 * - Tautan unduh PNG & JPG 300 DPI dari server
 * - Salin kode verifikasi & URL verifikasi
 */

function copyText(text) {
    if (navigator.clipboard && typeof navigator.clipboard.writeText === 'function') {
        return navigator.clipboard.writeText(text);
    }

    return new Promise((resolve, reject) => {
        try {
            const textarea = document.createElement('textarea');
            textarea.value = text;
            textarea.setAttribute('readonly', '');
            textarea.style.position = 'fixed';
            textarea.style.opacity = '0';
            document.body.appendChild(textarea);
            textarea.select();
            const ok = document.execCommand('copy');
            textarea.remove();
            if (ok) resolve();
            else reject(new Error('copy failed'));
        } catch (err) {
            reject(err);
        }
    });
}

function buildPdfUrl(baseUrl, params) {
    const url = new URL(baseUrl, window.location.origin);
    Object.entries(params).forEach(([key, val]) => {
        if (val === null || val === undefined) {
            url.searchParams.delete(key);
        } else {
            url.searchParams.set(key, String(val));
        }
    });

    return url.toString();
}

function initHarvestQrCard(root) {
    if (!root || root.dataset.qrExportInitialized === 'true') {
        return;
    }
    root.dataset.qrExportInitialized = 'true';

    const pdfBaseUrl = root.dataset.qrPdfBase || '';
    const toggleBtn = root.querySelector('[data-qr-menu-toggle]');
    const menuEl = root.querySelector('[data-qr-menu]');
    const printLink = root.querySelector('[data-qr-action-print]');
    const pdfLink = root.querySelector('[data-qr-action-pdf]');
    const printCaption = root.querySelector('[data-qr-print-caption]');
    const pdfCaption = root.querySelector('[data-qr-pdf-caption]');
    const paperButtons = Array.from(root.querySelectorAll('[data-qr-paper-option]'));
    const feedbackBox = root.querySelector('[data-qr-copy-feedback]');
    const copyCodeBtn = root.querySelector('[data-copy-code]');
    const copyUrlBtn = root.querySelector('[data-copy-url]');

    const showFeedback = (msg) => {
        if (!feedbackBox) return;
        feedbackBox.textContent = msg;
        feedbackBox.hidden = false;
        window.clearTimeout(Number(feedbackBox.dataset.timerId || 0));
        const timerId = window.setTimeout(() => {
            feedbackBox.hidden = true;
        }, 2800);
        feedbackBox.dataset.timerId = String(timerId);
    };

    const setPaper = (paper) => {
        const selected = paper === 'a4' ? 'a4' : 'a6';
        const label = selected.toUpperCase();

        paperButtons.forEach((btn) => {
            const active = btn.dataset.qrPaperOption === selected;
            btn.setAttribute('aria-pressed', active ? 'true' : 'false');
            btn.classList.toggle('bg-primary', active);
            btn.classList.toggle('text-white', active);
            btn.classList.toggle('font-bold', active);
            btn.classList.toggle('bg-transparent', !active);
            btn.classList.toggle('text-ink-muted', !active);
            btn.classList.toggle('font-semibold', !active);
        });

        if (pdfBaseUrl) {
            if (printLink) {
                printLink.setAttribute('href', buildPdfUrl(pdfBaseUrl, { inline: 1, paper: selected }));
            }
            if (pdfLink) {
                pdfLink.setAttribute('href', buildPdfUrl(pdfBaseUrl, { paper: selected }));
            }
        }

        if (printCaption) {
            printCaption.textContent = selected === 'a4'
                ? 'Buka PDF di tab baru (A4 + garis potong, 1 halaman)'
                : 'Buka PDF di tab baru (A6, 1 halaman)';
        }
        if (pdfCaption) {
            pdfCaption.textContent = `Siap cetak, ukuran ${label}`;
        }
    };

    paperButtons.forEach((btn) => {
        btn.addEventListener('click', (event) => {
            event.stopPropagation();
            setPaper(btn.dataset.qrPaperOption || 'a6');
        });
    });

    // Dropdown menu + aksesibilitas keyboard
    if (toggleBtn && menuEl) {
        const menuItems = () => Array.from(menuEl.querySelectorAll('[role="menuitem"]'));

        const openMenu = (focusFirst = false) => {
            menuEl.hidden = false;
            toggleBtn.setAttribute('aria-expanded', 'true');
            if (focusFirst) {
                menuItems()[0]?.focus();
            }
        };

        const closeMenu = (restoreFocus = false) => {
            if (menuEl.hidden) return;
            menuEl.hidden = true;
            toggleBtn.setAttribute('aria-expanded', 'false');
            if (restoreFocus) {
                toggleBtn.focus();
            }
        };

        toggleBtn.addEventListener('click', (event) => {
            event.stopPropagation();
            if (menuEl.hidden) openMenu(false);
            else closeMenu(false);
        });

        toggleBtn.addEventListener('keydown', (event) => {
            if (event.key === 'ArrowDown' || event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                openMenu(true);
            } else if (event.key === 'Escape') {
                closeMenu(true);
            }
        });

        menuEl.addEventListener('keydown', (event) => {
            const items = menuItems();
            const idx = items.indexOf(document.activeElement);

            if (event.key === 'Escape') {
                event.preventDefault();
                closeMenu(true);
            } else if (event.key === 'ArrowDown') {
                event.preventDefault();
                items[(idx + 1) % items.length]?.focus();
            } else if (event.key === 'ArrowUp') {
                event.preventDefault();
                items[(idx - 1 + items.length) % items.length]?.focus();
            } else if (event.key === 'Home') {
                event.preventDefault();
                items[0]?.focus();
            } else if (event.key === 'End') {
                event.preventDefault();
                items[items.length - 1]?.focus();
            }
        });

        document.addEventListener('click', (event) => {
            if (!menuEl.hidden && !root.contains(event.target)) {
                closeMenu(false);
            }
        });

        menuEl.querySelectorAll('[role="menuitem"]').forEach((link) => {
            link.addEventListener('click', () => closeMenu(false));
        });
    }

    if (copyCodeBtn) {
        copyCodeBtn.addEventListener('click', async () => {
            const code = copyCodeBtn.dataset.copyCode || '';
            if (!code) return;
            try {
                await copyText(code);
                showFeedback(`Kode verifikasi ${code} berhasil disalin.`);
            } catch {
                showFeedback('Gagal menyalin kode. Silakan salin secara manual.');
            }
        });
    }

    if (copyUrlBtn) {
        copyUrlBtn.addEventListener('click', async () => {
            const url = copyUrlBtn.dataset.copyUrl || '';
            if (!url) return;
            try {
                await copyText(url);
                showFeedback('URL verifikasi berhasil disalin.');
            } catch {
                showFeedback('Gagal menyalin URL. Silakan salin secara manual.');
            }
        });
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-harvest-qr-card]').forEach(initHarvestQrCard);
});
