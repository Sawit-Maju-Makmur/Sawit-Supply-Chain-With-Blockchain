/**
 * Modul interaksi input OTP 6 kotak terpisah SIPS Sawit.
 * Mendukung pengetikan 1 digit/kotak, pindah fokus otomatis, backspace,
 * panah kiri/kanan, paste 6 digit, autofill HP, auto-submit 1x, dan hitung mundur server.
 */

function formatClock(totalSeconds) {
    const safe = Math.max(0, Math.floor(totalSeconds));
    const minutes = Math.floor(safe / 60);
    const seconds = safe % 60;

    return `${String(minutes).padStart(2, '0')}:${String(seconds).padStart(2, '0')}`;
}

function initOtpContainer(root) {
    const length = Number(root.dataset.otpLength || 6);
    const digits = Array.from(root.querySelectorAll('[data-otp-digit]'));
    const hiddenInput = root.querySelector('[data-otp-hidden]');
    const boxesWrapper = root.querySelector('[data-otp-boxes]');
    const form = root.closest('form');
    const submitBtn = form?.querySelector('[data-otp-submit]');
    const submitLabel = submitBtn?.querySelector('[data-otp-submit-label]');
    const clockEl = root.querySelector('[data-otp-clock]');
    const resendBtn = root.querySelector('[data-otp-resend-btn]');

    if (!digits.length || !hiddenInput || !form) {
        return;
    }

    let isSubmitting = false;

    const syncHiddenValue = () => {
        const combined = digits.map((input) => (input.value || '').replace(/\D+/g, '').slice(0, 1)).join('');
        hiddenInput.value = combined;

        digits.forEach((input) => {
            input.classList.toggle('is-filled', input.value.length === 1);
        });

        return combined;
    };

    const setLoadingState = () => {
        if (!submitBtn) return;
        submitBtn.disabled = true;
        submitBtn.setAttribute('aria-busy', 'true');
        if (submitLabel) {
            submitLabel.textContent = 'Memverifikasi...';
        }
    };

    const triggerSubmitOnce = () => {
        if (isSubmitting) return;
        const code = syncHiddenValue();
        if (code.length < length) return;

        isSubmitting = true;
        setLoadingState();

        // Kirim form setelah frame agar UI nilai terakhir & loading terlihat
        window.requestAnimationFrame(() => {
            form.submit();
        });
    };

    const fillFromIndex = (startIndex, rawText) => {
        const cleaned = String(rawText || '').replace(/\D+/g, '');
        if (!cleaned) {
            return;
        }

        const start = cleaned.length >= length ? 0 : startIndex;
        let lastFilled = start;

        for (let offset = 0; offset < cleaned.length && start + offset < digits.length; offset += 1) {
            digits[start + offset].value = cleaned[offset];
            lastFilled = start + offset;
        }

        boxesWrapper?.classList.remove('is-error', 'otp-shake');
        digits.forEach((el) => el.removeAttribute('aria-invalid'));

        const code = syncHiddenValue();
        const nextIndex = Math.min(lastFilled + 1, digits.length - 1);
        digits[nextIndex].focus();

        if (code.length === length) {
            triggerSubmitOnce();
        }
    };

    digits.forEach((input, index) => {
        input.addEventListener('focus', () => {
            input.select();
        });

        input.addEventListener('keydown', (event) => {
            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                if (index > 0) digits[index - 1].focus();
                return;
            }

            if (event.key === 'ArrowRight') {
                event.preventDefault();
                if (index < digits.length - 1) digits[index + 1].focus();
                return;
            }

            if (event.key === 'Backspace') {
                if (input.value === '' && index > 0) {
                    event.preventDefault();
                    digits[index - 1].value = '';
                    digits[index - 1].focus();
                    syncHiddenValue();
                }
                return;
            }

            // Izinkan shortcut Ctrl/Cmd (paste, copy, select all), Tab, Enter, Delete
            if (event.ctrlKey || event.metaKey || event.altKey) {
                return;
            }

            if (['Tab', 'Enter', 'Delete', 'Home', 'End'].includes(event.key)) {
                return;
            }

            // Blokir karakter non-angka langsung saat keydown
            if (event.key.length === 1 && !/^\d$/.test(event.key)) {
                event.preventDefault();
            }
        });

        input.addEventListener('input', () => {
            if (isSubmitting) return;

            const cleaned = input.value.replace(/\D+/g, '');

            if (cleaned.length === 0) {
                input.value = '';
                syncHiddenValue();
                return;
            }

            if (cleaned.length > 1) {
                // Autofill HP (one-time-code) atau tempel cepat
                fillFromIndex(index, cleaned);
                return;
            }

            input.value = cleaned[0];
            boxesWrapper?.classList.remove('is-error', 'otp-shake');
            digits.forEach((el) => el.removeAttribute('aria-invalid'));

            const code = syncHiddenValue();

            if (index < digits.length - 1) {
                digits[index + 1].focus();
            }

            if (code.length === length) {
                triggerSubmitOnce();
            }
        });

        input.addEventListener('paste', (event) => {
            if (isSubmitting) {
                event.preventDefault();
                return;
            }

            event.preventDefault();
            const pasted = (event.clipboardData || window.clipboardData)?.getData('text') || '';
            fillFromIndex(index, pasted);
        });
    });

    form.addEventListener('submit', (event) => {
        if (isSubmitting) {
            event.preventDefault();
            return;
        }

        const code = syncHiddenValue();
        if (code.length === 0) {
            event.preventDefault();
            digits[0].focus();
            return;
        }

        isSubmitting = true;
        setLoadingState();
    });

    // Fokus otomatis pada kotak pertama saat halaman dibuka
    digits[0].focus();

    // Hitung mundur berbasis sisa detik dari server (last_sent_at)
    if (clockEl && resendBtn) {
        let remaining = Number(clockEl.dataset.remaining || 0);
        clockEl.textContent = formatClock(remaining);
        resendBtn.disabled = remaining > 0;

        if (remaining > 0) {
            const timer = window.setInterval(() => {
                remaining -= 1;
                if (remaining <= 0) {
                    clockEl.textContent = '00:00';
                    resendBtn.disabled = false;
                    window.clearInterval(timer);
                    return;
                }
                clockEl.textContent = formatClock(remaining);
            }, 1000);
        }
    }
}

document.addEventListener('DOMContentLoaded', () => {
    document.querySelectorAll('[data-otp-root]').forEach(initOtpContainer);
});
