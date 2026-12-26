/**
 * Modul aksi QR hasil panen SIPS Sawit:
 * - Dropdown "Cetak / Unduh QR" dengan navigasi keyboard penuh (Arrow/Home/End/Esc)
 * - Pilihan ukuran kertas (A6 / A4) untuk Cetak (PDF inline di tab baru) & Unduh PDF
 * - Mode PNG/JPG: otomatis memakai server (GD) bila tersedia, atau Canvas API 300 DPI di browser bila GD tidak aktif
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

function drawRoundedRectPath(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h / 2);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
}

function drawTopRoundedRectPath(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h);
    ctx.beginPath();
    ctx.moveTo(x + radius, y);
    ctx.arcTo(x + w, y, x + w, y + h, radius);
    ctx.lineTo(x + w, y + h);
    ctx.lineTo(x, y + h);
    ctx.lineTo(x, y + radius);
    ctx.arcTo(x, y, x + w, y, radius);
    ctx.closePath();
}

function drawBottomRoundedRectPath(ctx, x, y, w, h, r) {
    const radius = Math.min(r, w / 2, h);
    ctx.beginPath();
    ctx.moveTo(x, y);
    ctx.lineTo(x + w, y);
    ctx.lineTo(x + w, y + h - radius);
    ctx.arcTo(x + w, y + h, x, y + h, radius);
    ctx.arcTo(x, y + h, x, y, radius);
    ctx.closePath();
}

function loadSvgAsImage(svgElement) {
    return new Promise((resolve, reject) => {
        try {
            const clone = svgElement.cloneNode(true);
            clone.setAttribute('xmlns', 'http://www.w3.org/2000/svg');
            if (!clone.getAttribute('width')) clone.setAttribute('width', '660');
            if (!clone.getAttribute('height')) clone.setAttribute('height', '660');

            const svgString = new XMLSerializer().serializeToString(clone);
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

function loadOptionalImage(url) {
    if (!url) return Promise.resolve(null);
    return new Promise((resolve) => {
        const img = new Image();
        img.crossOrigin = 'anonymous';
        img.onload = () => resolve(img);
        img.onerror = () => resolve(null);
        img.src = url;
    });
}

function wrapCanvasLines(ctx, text, maxWidth, maxLines = 2) {
    const words = String(text || '').trim().split(/\s+/).filter(Boolean);
    if (words.length === 0) return ['-'];

    const lines = [];
    let current = '';

    for (let i = 0; i < words.length; i++) {
        const word = words[i];
        const candidate = current ? `${current} ${word}` : word;
        if (ctx.measureText(candidate).width <= maxWidth || !current) {
            current = candidate;
        } else {
            lines.push(current);
            if (lines.length >= maxLines - 1) {
                current = words.slice(i).join(' ');
                break;
            }
            current = word;
        }
    }
    if (current) lines.push(current);

    let last = lines[lines.length - 1];
    while (last.length > 3 && ctx.measureText(last).width > maxWidth) {
        last = `${last.slice(0, -2)}…`;
    }
    lines[lines.length - 1] = last;

    return lines.slice(0, maxLines);
}

function drawSpacedCenteredText(ctx, text, centerX, baselineY, extraSpacingPx) {
    const chars = Array.from(String(text || ''));
    const widths = chars.map((ch) => ctx.measureText(ch).width);
    const totalW = widths.reduce((sum, w) => sum + w, 0) + Math.max(0, chars.length - 1) * extraSpacingPx;
    let x = centerX - totalW / 2;
    ctx.textAlign = 'left';
    chars.forEach((ch, idx) => {
        ctx.fillText(ch, x, baselineY);
        x += widths[idx] + extraSpacingPx;
    });
}

function drawCornerBrackets(ctx, x1, y1, x2, y2, len, thick, color) {
    ctx.fillStyle = color;
    // Kiri atas
    ctx.fillRect(x1, y1, len, thick);
    ctx.fillRect(x1, y1, thick, len);
    // Kanan atas
    ctx.fillRect(x2 - len, y1, len, thick);
    ctx.fillRect(x2 - thick, y1, thick, len);
    // Kiri bawah
    ctx.fillRect(x1, y2 - thick, len, thick);
    ctx.fillRect(x1, y2 - len, thick, len);
    // Kanan bawah
    ctx.fillRect(x2 - len, y2 - thick, len, thick);
    ctx.fillRect(x2 - thick, y2 - len, thick, len);
}

/**
 * Render label QR A6 300 DPI (1240 x 1748 px) di browser menggunakan spesifikasi terpusat dari server.
 * Digunakan otomatis ketika ekstensi PHP GD tidak aktif.
 */
export async function renderQrLabelCanvas(svgElement, label, spec = {}, logoUrl = '') {
    const [qrImage, logoImage] = await Promise.all([
        loadSvgAsImage(svgElement),
        loadOptionalImage(logoUrl),
    ]);

    const dpi = Number(spec.dpi || 300);
    const mm = (val) => Math.round(Number(val) * (dpi / 25.4));
    const ptPx = (val) => Number(val) * (dpi / 72);

    const a6 = spec.paper?.a6 || {};
    const cardSpec = spec.card || {};
    const colors = {
        white: '#FFFFFF',
        deep: '#12382A',
        primary: '#1F7A4F',
        gold: '#D98E04',
        code_bg: '#E8F3EC',
        footer_bg: '#F3F6F4',
        border: '#DFE7E2',
        divider: '#E7EEEA',
        ink: '#12261C',
        muted: '#5D7066',
        ...(spec.colors || {}),
    };

    const pageW = Number(a6.width_px || 1240);
    const pageH = Number(a6.height_px || 1748);

    const canvas = document.createElement('canvas');
    canvas.width = pageW;
    canvas.height = pageH;

    const ctx = canvas.getContext('2d');
    if (!ctx) {
        throw new Error('Canvas 2D context tidak tersedia');
    }

    const sansFont = '"DejaVu Sans", "Plus Jakarta Sans", "Segoe UI", Arial, sans-serif';
    const monoFont = '"DejaVu Sans Mono", Consolas, "Courier New", monospace';

    // Latar putih penuh (wajib untuk JPG)
    ctx.fillStyle = colors.white;
    ctx.fillRect(0, 0, pageW, pageH);

    // Kartu 93 x 136 mm di tengah (margin 6 mm tiap sisi)
    const cardW = mm(cardSpec.width_mm ?? 93.0);
    const cardH = mm(cardSpec.height_mm ?? 136.0);
    const cardX = Math.round((pageW - cardW) / 2);
    const cardY = Math.round((pageH - cardH) / 2);
    const cardR = mm(cardSpec.radius_mm ?? 3.0);
    const borderPx = Math.max(2, mm(cardSpec.border_mm ?? 0.4));
    const padX = mm(cardSpec.padding_x_mm ?? 5.0);
    const centerX = cardX + Math.round(cardW / 2);

    // Isi dasar kartu putih
    drawRoundedRectPath(ctx, cardX, cardY, cardW, cardH, cardR);
    ctx.fillStyle = colors.white;
    ctx.fill();

    // 1. Header #12382A sudut atas membulat + garis aksen emas #D98E04
    const headerH = mm(cardSpec.header_height_mm ?? 16.0);
    const goldH = mm(cardSpec.gold_bar_mm ?? 1.1);
    drawTopRoundedRectPath(ctx, cardX, cardY, cardW, headerH, cardR);
    ctx.fillStyle = colors.deep;
    ctx.fill();

    ctx.fillStyle = colors.gold;
    ctx.fillRect(cardX, cardY + headerH, cardW, goldH);

    if (logoImage && logoImage.naturalWidth > 0) {
        const targetLogoH = mm(9.0);
        const targetLogoW = Math.round(targetLogoH * (logoImage.naturalWidth / logoImage.naturalHeight));
        const logoX = cardX + padX;
        const logoY = cardY + Math.round((headerH - targetLogoH) / 2);
        ctx.drawImage(logoImage, logoX, logoY, targetLogoW, targetLogoH);
    }

    const rightEdge = cardX + cardW - padX;
    ctx.textBaseline = 'alphabetic';
    ctx.textAlign = 'right';
    ctx.fillStyle = colors.white;
    ctx.font = `700 ${ptPx(10.5)}px ${sansFont}`;
    ctx.fillText(label.app_name || 'SIPS Sawit', rightEdge, cardY + mm(7.6));

    ctx.fillStyle = 'rgba(255, 255, 255, 0.82)';
    ctx.font = `400 ${ptPx(6.7)}px ${sansFont}`;
    ctx.fillText(label.company_name || 'PT Sawit Maju Makmur', rightEdge, cardY + mm(11.8));

    // 2. Judul kecil di tengah: LABEL VERIFIKASI HASIL PANEN
    const subtitleY = cardY + headerH + goldH + mm(4.8);
    ctx.fillStyle = colors.primary;
    ctx.font = `700 ${ptPx(6.6)}px ${sansFont}`;
    drawSpacedCenteredText(ctx, label.subtitle || 'LABEL VERIFIKASI HASIL PANEN', centerX, subtitleY, 3.5);

    // 3. QR Code besar di tengah + bingkai sudut tipis #1F7A4F
    const qrPx = mm((cardSpec.qr_size_mm ?? 52.0) - 2.0);
    const framePadPx = mm(cardSpec.qr_frame_pad_mm ?? 2.2);
    const bracketLen = mm(cardSpec.qr_bracket_len_mm ?? 5.5);
    const bracketThick = Math.max(4, mm(cardSpec.qr_bracket_thick_mm ?? 0.75));

    const qrX = cardX + Math.round((cardW - qrPx) / 2);
    const qrY = subtitleY + mm(4.0);
    const frameX1 = qrX - framePadPx;
    const frameY1 = qrY - framePadPx;
    const frameX2 = qrX + qrPx + framePadPx;
    const frameY2 = qrY + qrPx + framePadPx;

    ctx.fillStyle = colors.white;
    ctx.fillRect(frameX1, frameY1, frameX2 - frameX1, frameY2 - frameY1);
    ctx.imageSmoothingEnabled = false;
    ctx.drawImage(qrImage, qrX, qrY, qrPx, qrPx);
    ctx.imageSmoothingEnabled = true;

    drawCornerBrackets(ctx, frameX1, frameY1, frameX2, frameY2, bracketLen, bracketThick, colors.primary);

    // 4. Kotak Kode Verifikasi (#E8F3EC, border #1F7A4F)
    const boxX = cardX + padX;
    const boxW = cardW - padX * 2;
    const boxH = mm(13.8);
    const boxY = frameY2 + mm(2.8);
    const boxR = mm(2.2);

    drawRoundedRectPath(ctx, boxX, boxY, boxW, boxH, boxR);
    ctx.fillStyle = colors.code_bg;
    ctx.fill();
    ctx.lineWidth = borderPx;
    ctx.strokeStyle = colors.primary;
    ctx.stroke();

    ctx.fillStyle = colors.primary;
    ctx.font = `700 ${ptPx(6.0)}px ${sansFont}`;
    drawSpacedCenteredText(ctx, label.code_label || 'KODE VERIFIKASI', centerX, boxY + mm(4.3), 3.0);

    ctx.fillStyle = colors.deep;
    ctx.font = `700 ${ptPx(14.5)}px ${monoFont}`;
    drawSpacedCenteredText(ctx, label.kode_verifikasi || '-', centerX, boxY + mm(11.1), 6.5);

    // 5. Tabel informasi 2 kolom
    const footerH = mm(cardSpec.footer_height_mm ?? 12.0);
    const footerY = cardY + cardH - footerH;
    const tableLeft = cardX + padX;
    const tableRight = cardX + cardW - padX;
    const tableW = tableRight - tableLeft;
    const maxValW = Math.round(tableW * 0.63);

    const rows = [
        ['Kode Panen', label.kode_panen || '-'],
        ['Komoditas', label.jenis_komoditas || '-'],
        ['Jumlah', label.jumlah_formatted || '-'],
        ['Tanggal Panen', label.tanggal_panen_formatted || '-'],
        ['Lahan / Kebun', label.nama_kebun || '-'],
    ];

    const fontTablePx = ptPx(7.2);
    const lineH = mm(3.3);
    const rowPadTop = mm(1.2);
    const rowPadBot = mm(1.3);
    let rowY = boxY + boxH + mm(2.4);
    const maxTableBottom = footerY - mm(1.2);

    rows.forEach(([key, val], idx) => {
        ctx.font = `700 ${fontTablePx}px ${sansFont}`;
        const lines = wrapCanvasLines(ctx, val, maxValW, 2);
        let rowHeight = rowPadTop + lines.length * lineH + rowPadBot;
        if (rowY + rowHeight > maxTableBottom) {
            rowHeight = Math.max(lineH + mm(1.0), maxTableBottom - rowY);
        }

        const baselineY = rowY + rowPadTop + Math.round(fontTablePx * 0.88);
        ctx.textAlign = 'left';
        ctx.fillStyle = colors.muted;
        ctx.fillText(key, tableLeft, baselineY);

        ctx.textAlign = 'right';
        ctx.fillStyle = colors.ink;
        lines.forEach((lineText, lIdx) => {
            ctx.fillText(lineText, tableRight, baselineY + lIdx * lineH);
        });

        rowY += rowHeight;
        if (idx < rows.length - 1 && rowY < maxTableBottom) {
            ctx.fillStyle = colors.divider;
            ctx.fillRect(tableLeft, rowY - 1, tableW, 2);
        }
    });

    // 6. Footer #F3F6F4 sudut bawah membulat
    drawBottomRoundedRectPath(ctx, cardX, footerY, cardW, footerH, cardR);
    ctx.fillStyle = colors.footer_bg;
    ctx.fill();

    ctx.fillStyle = colors.border;
    ctx.fillRect(cardX, footerY, cardW, 3);

    ctx.textAlign = 'center';
    ctx.fillStyle = colors.muted;
    ctx.font = `400 ${ptPx(6.0)}px ${sansFont}`;
    const hintLines = wrapCanvasLines(
        ctx,
        label.hint || 'Pindai QR atau masukkan kode verifikasi di menu Pindai QR SIPS Sawit.',
        tableW,
        2
    );
    const hintStartY = footerY + mm(4.3);
    hintLines.forEach((hLine, hIdx) => {
        ctx.fillText(hLine, centerX, hintStartY + hIdx * mm(2.7));
    });

    ctx.font = `700 ${ptPx(5.7)}px ${sansFont}`;
    ctx.fillText(`Dicetak: ${label.printed_at_formatted || ''}`, centerX, footerY + footerH - mm(2.8));

    // Bingkai luar kartu tipis #DFE7E2
    drawRoundedRectPath(ctx, cardX, cardY, cardW, cardH, cardR);
    ctx.lineWidth = borderPx;
    ctx.strokeStyle = colors.border;
    ctx.stroke();

    return canvas;
}

function initHarvestQrCard(root) {
    if (!root || root.dataset.qrExportInitialized === 'true') {
        return;
    }
    root.dataset.qrExportInitialized = 'true';

    const pdfBaseUrl = root.dataset.qrPdfBase || '';
    const imageMode = root.dataset.qrImageMode === 'browser' ? 'browser' : 'server';
    const logoUrl = root.dataset.qrLogoUrl || '';

    let labelData = {};
    let labelSpec = {};
    try {
        labelData = JSON.parse(root.dataset.qrLabel || '{}');
    } catch {
        labelData = {};
    }
    try {
        labelSpec = JSON.parse(root.dataset.qrSpec || '{}');
    } catch {
        labelSpec = {};
    }

    const svgEl = root.querySelector('#qr-svg-container svg');
    const toggleBtn = root.querySelector('[data-qr-menu-toggle]');
    const menuEl = root.querySelector('[data-qr-menu]');
    const printLink = root.querySelector('[data-qr-action-print]');
    const pdfLink = root.querySelector('[data-qr-action-pdf]');
    const pngLink = root.querySelector('[data-qr-action-png]');
    const jpgLink = root.querySelector('[data-qr-action-jpg]');
    const printCaption = root.querySelector('[data-qr-print-caption]');
    const pdfCaption = root.querySelector('[data-qr-pdf-caption]');
    const paperButtons = Array.from(root.querySelectorAll('[data-qr-paper-option]'));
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

        // Jalur cadangan browser Canvas API saat GD tidak aktif di server
        if (imageMode === 'browser') {
            const handleBrowserExport = async (event, mimeType, ext, quality) => {
                event.preventDefault();
                clearError();
                closeMenu(false);

                if (!svgEl) {
                    showError('Gagal membuat gambar, silakan gunakan Unduh PDF.');
                    return;
                }

                try {
                    const canvas = await renderQrLabelCanvas(svgEl, labelData, labelSpec, logoUrl);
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

            if (pngLink) {
                pngLink.addEventListener('click', (event) => handleBrowserExport(event, 'image/png', 'png', undefined));
            }
            if (jpgLink) {
                const jpgQuality = Number(labelSpec.jpg_quality || 92) / 100;
                jpgLink.addEventListener('click', (event) => handleBrowserExport(event, 'image/jpeg', 'jpg', jpgQuality));
            }
        }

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
