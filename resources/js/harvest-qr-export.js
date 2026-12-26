/**
 * Modul aksi QR hasil panen SIPS Sawit:
 * - Dropdown "Cetak / Unduh QR" dengan navigasi keyboard penuh (Arrow/Home/End/Esc)
 * - Cetak langsung (@media print)
 * - Ekspor PNG & JPG resolusi tinggi (1200x1696, rasio A6) memakai Canvas API dari SVG QR lokal
 * - Salin kode verifikasi & URL verifikasi
 */

function drawRoundedRect(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
}

function wrapLines(ctx, text, maxWidth) {
    const words = String(text || '').split(/\s+/).filter(Boolean);
    const lines = [];
    let current = '';

    for (const word of words) {
        const candidate = current ? `${current} ${word}` : word;
        if (ctx.measureText(candidate).width <= maxWidth) {
            current = candidate;
        } else {
            if (current) lines.push(current);
            current = word;
        }
    }
    if (current) lines.push(current);

    return lines;
}

function loadSvgAsImage(svgElement) {
    return new Promise((resolve, reject) => {
        try {
            const clone = svgElement.cloneNode(true);
            clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            if (!clone.getAttribute('width')) clone.setAttribute('width', '640');
            if (!clone.getAttribute('height')) clone.setAttribute('height', '640');

            const serializer = new XMLSerializer();
            const svgString = serializer.serializeToString(clone);
            const blob = new Blob([svgString], { type: 'image/svg+xml;charset=utf-8' });
            const url = URL.createObjectURL(blob);
            const img = new Image();

            img.onload = () => {
                URL.revokeObjectURL(url);
                resolve(img);
            };
            img.onerror = () => {
                URL.revokeObjectURL(url);
                reject(new Error('SVG gagal dimuat ke canvas'));
            };
            img.src = url;
        } catch (err) {
            reject(err);
        }
    });
}

export async function renderQrLabelCanvas(svgElement, label) {
    const qrImage = await loadSvgAsImage(svgElement);

    // 1200 x 1696 px (rasio A6 portrait 105:148)
    const width = 1200;
    const height = 1696;
    const canvas = document.createElement('canvas');
    canvas.width = width;
    canvas.height = height;

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        throw new Error('Canvas 2D context tidak tersedia');
    }

    const sansFont = '"Plus Jakarta Sans", "Segoe UI", Arial, sans-serif';
    const monoFont = 'Consolas, "Courier New", Courier, monospace';

    // Latar putih penuh (wajib untuk JPG)
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(0, 0, width, height);

    // Kartu label berbingkai tipis #DFE7E2
    const pad = 48;
    const cardX = pad;
    const cardY = pad;
    const cardW = width - pad * 2;
    const cardH = height - pad * 2;

    drawRoundedRect(ctx, cardX, cardY, cardW, cardH, 32);
    ctx.fillStyle = '#FFFFFF';
    ctx.fill();
    ctx.lineWidth = 4;
    ctx.strokeStyle = '#DFE7E2';
    ctx.stroke();

    // Header kecil #1F7A4F
    ctx.fillStyle = '#1F7A4F';
    ctx.font = `700 32px ${sansFont}`;
    ctx.textAlign = 'center';
    ctx.textBaseline = 'middle';
    ctx.fillText(label.brand_header || 'SIPS Sawit · Sawit Maju Makmur', width / 2, cardY + 64);

    // Garis pemisah header
    ctx.beginPath();
    ctx.moveTo(cardX + 44, cardY + 112);
    ctx.lineTo(cardX + cardW - 44, cardY + 112);
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#DFE7E2';
    ctx.stroke();

    // QR Code besar di tengah (sudah memiliki quiet zone internal + margin putih)
    const qrSize = 620;
    const qrX = Math.round((width - qrSize) / 2);
    const qrY = cardY + 136;
    ctx.fillStyle = '#FFFFFF';
    ctx.fillRect(qrX - 16, qrY - 16, qrSize + 32, qrSize + 32);
    ctx.drawImage(qrImage, qrX, qrY, qrSize, qrSize);

    // Kotak Kode Verifikasi menonjol tepat di bawah QR
    const boxW = cardW - 120;
    const boxH = 176;
    const boxX = cardX + 60;
    const boxY = qrY + qrSize + 28;

    drawRoundedRect(ctx, boxX, boxY, boxW, boxH, 20);
    ctx.fillStyle = '#E8F3EC';
    ctx.fill();
    ctx.lineWidth = 4;
    ctx.strokeStyle = '#1F7A4F';
    ctx.stroke();

    ctx.fillStyle = '#1F7A4F';
    ctx.font = `700 24px ${sansFont}`;
    ctx.textAlign = 'center';
    ctx.fillText('KODE VERIFIKASI', width / 2, boxY + 46);

    ctx.fillStyle = '#12382A';
    ctx.font = `700 66px ${monoFont}`;
    ctx.fillText(label.kode_verifikasi || '-', width / 2, boxY + 118);

    // Baris metadata panen
    const rows = [
        ['Kode Panen', label.kode_panen || '-'],
        ['Komoditas', label.jenis_komoditas || '-'],
        ['Jumlah', label.jumlah_formatted || '-'],
        ['Tanggal Panen', label.tanggal_panen_formatted || '-'],
        ['Lahan / Kebun', label.nama_kebun || '-'],
    ];

    const tableLeft = cardX + 60;
    const tableRight = cardX + cardW - 60;
    let rowY = boxY + boxH + 54;
    const rowStep = 74;

    rows.forEach(([key, val], index) => {
        ctx.font = `600 28px ${sansFont}`;
        ctx.fillStyle = '#5D7066';
        ctx.textAlign = 'left';
        ctx.fillText(key, tableLeft, rowY);

        ctx.font = `700 28px ${sansFont}`;
        ctx.fillStyle = '#12261C';
        ctx.textAlign = 'right';
        // Potong teks terlalu panjang agar tidak menabrak label kiri
        let displayVal = String(val);
        const maxValWidth = (tableRight - tableLeft) * 0.62;
        while (displayVal.length > 3 && ctx.measureText(displayVal).width > maxValWidth) {
            displayVal = `${displayVal.slice(0, -2)}…`;
        }
        ctx.fillText(displayVal, tableRight, rowY);

        if (index < rows.length - 1) {
            ctx.beginPath();
            ctx.moveTo(tableLeft, rowY + 34);
            ctx.lineTo(tableRight, rowY + 34);
            ctx.lineWidth = 2;
            ctx.strokeStyle = '#EDF2EF';
            ctx.stroke();
        }
        rowY += rowStep;
    });

    // Garis pemisah petunjuk bawah
    const hintLineY = cardY + cardH - 134;
    ctx.beginPath();
    ctx.moveTo(tableLeft, hintLineY);
    ctx.lineTo(tableRight, hintLineY);
    ctx.lineWidth = 2;
    ctx.strokeStyle = '#DFE7E2';
    ctx.stroke();

    // Teks petunjuk kecil
    ctx.fillStyle = '#5D7066';
    ctx.font = `500 24px ${sansFont}`;
    ctx.textAlign = 'center';
    const hintText = label.hint || 'Pindai QR untuk verifikasi. Tidak bisa memindai? Masukkan kode verifikasi di menu Pindai QR.';
    const hintLines = wrapLines(ctx, hintText, tableRight - tableLeft);
    hintLines.slice(0, 3).forEach((line, idx) => {
        ctx.fillText(line, width / 2, hintLineY + 42 + idx * 34);
    });

    return canvas;
}

function triggerBlobDownload(blob, filename) {
    const url = URL.createObjectURL(blob);
    const link = document.createElement('a');
    link.href = url;
    link.download = filename;
    document.body.appendChild(link);
    link.click();
    link.remove();
    window.setTimeout(() => URL.revokeObjectURL(url), 1000);
}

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

function initHarvestQrCard(root) {
    if (!root || root.dataset.qrExportInitialized === 'true') {
        return;
    }
    root.dataset.qrExportInitialized = 'true';

    let labelData = {};
    try {
        labelData = JSON.parse(root.dataset.qrLabel || '{}');
    } catch {
        labelData = {};
    }

    const svgEl = root.querySelector('#qr-svg-container svg');
    const toggleBtn = root.querySelector('[data-qr-menu-toggle]');
    const menuEl = root.querySelector('[data-qr-menu]');
    const printBtn = root.querySelector('[data-qr-action-print]');
    const pngBtn = root.querySelector('[data-qr-action-png]');
    const jpgBtn = root.querySelector('[data-qr-action-jpg]');
    const errorBox = root.querySelector('[data-qr-export-error]');
    const feedbackBox = root.querySelector('[data-qr-copy-feedback]');
    const copyCodeBtn = root.querySelector('[data-copy-code]');
    const copyUrlBtn = root.querySelector('[data-copy-url]');

    const showError = (msg) => {
        if (!errorBox) return;
        errorBox.textContent = msg;
        errorBox.hidden = false;
    };

    const clearError = () => {
        if (!errorBox) return;
        errorBox.textContent = '';
        errorBox.hidden = true;
    };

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

        menuEl.querySelectorAll('a[role="menuitem"]').forEach((link) => {
            link.addEventListener('click', () => closeMenu(false));
        });

        if (printBtn) {
            printBtn.addEventListener('click', () => {
                clearError();
                closeMenu(false);
                window.print();
            });
        }

        const handleImageExport = async (mimeType, ext, quality) => {
            clearError();
            closeMenu(false);

            if (!svgEl) {
                showError('Gagal membuat gambar, silakan gunakan Unduh PDF.');
                return;
            }

            try {
                const canvas = await renderQrLabelCanvas(svgEl, labelData);
                const blob = await new Promise((resolve) => canvas.toBlob(resolve, mimeType, quality));
                if (!blob) {
                    throw new Error('Blob gambar kosong');
                }
                const base = labelData.filename_base || 'QR-Panen';
                triggerBlobDownload(blob, `${base}.${ext}`);
            } catch {
                showError('Gagal membuat gambar, silakan gunakan Unduh PDF.');
            }
        };

        if (pngBtn) {
            pngBtn.addEventListener('click', () => handleImageExport('image/png', 'png', undefined));
        }

        if (jpgBtn) {
            jpgBtn.addEventListener('click', () => handleImageExport('image/jpeg', 'jpg', 0.92));
        }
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
