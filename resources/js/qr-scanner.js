import QrScanner from 'qr-scanner';

const TOKEN_PATTERN = /^[A-Za-z0-9_-]{1,100}$/;
const DEFAULT_ALLOWED_PATHS = ['/verifikasi-panen/', '/eksportir/verifikasi-panen/'];

const STATUS_TONE_CLASSES = {
    info: ['border-border', 'bg-canvas', 'text-ink-muted'],
    success: ['border-status-success/30', 'bg-status-success-bg', 'text-status-success'],
    warning: ['border-status-warning/30', 'bg-status-warning-bg', 'text-status-warning'],
    danger: ['border-status-danger/30', 'bg-status-danger-bg', 'text-status-danger'],
};

const ALL_TONE_CLASSES = Object.values(STATUS_TONE_CLASSES).flat();

/**
 * Parse and validate QR payload into a batch token.
 *
 * Accepts:
 *  - Same-origin URL matching one of the allowed batch verification paths
 *    (e.g. /verifikasi-panen/{token} or /eksportir/verifikasi-panen/{token})
 *  - Plain batch token matching /^[A-Za-z0-9_-]{1,100}$/
 *
 * Rejects URLs to foreign origins or unrelated paths so the app never navigates
 * to arbitrary URLs encoded in a QR code.
 */
export function parseQrToken(rawValue, options = {}) {
    if (typeof rawValue !== 'string') {
        return { ok: false, reason: 'invalid_type', message: 'QR ini bukan QR batch SIPS Sawit.' };
    }

    const trimmed = rawValue.trim();
    if (!trimmed) {
        return { ok: false, reason: 'empty', message: 'QR ini bukan QR batch SIPS Sawit.' };
    }

    const allowedOrigins = new Set(
        [options.currentOrigin, options.appOrigin]
            .filter((origin) => typeof origin === 'string' && origin.trim() !== '')
            .map((origin) => origin.trim().replace(/\/+$/, '').toLowerCase())
    );

    const allowedPaths = Array.isArray(options.allowedPaths) && options.allowedPaths.length > 0
        ? options.allowedPaths
        : DEFAULT_ALLOWED_PATHS;

    const looksLikeUrl = /^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//.test(trimmed) || trimmed.startsWith('/');

    if (looksLikeUrl) {
        let parsedUrl;
        try {
            const baseOrigin = options.currentOrigin || 'http://localhost';
            parsedUrl = new URL(trimmed, baseOrigin);
        } catch {
            return { ok: false, reason: 'malformed_url', message: 'QR ini bukan QR batch SIPS Sawit.' };
        }

        const isHttp = parsedUrl.protocol === 'http:' || parsedUrl.protocol === 'https:';
        if (!isHttp) {
            return { ok: false, reason: 'invalid_protocol', message: 'QR ini bukan QR batch SIPS Sawit.' };
        }

        const parsedOrigin = parsedUrl.origin.toLowerCase();
        if (allowedOrigins.size > 0 && !allowedOrigins.has(parsedOrigin)) {
            return { ok: false, reason: 'foreign_origin', message: 'QR ini bukan QR batch SIPS Sawit.' };
        }

        const pathname = parsedUrl.pathname.replace(/\/+$/, '');
        let extractedToken = null;

        for (const rawPrefix of allowedPaths) {
            const prefix = String(rawPrefix).replace(/\/+$/, '') + '/';
            if (pathname.startsWith(prefix)) {
                const rest = pathname.slice(prefix.length);
                if (rest && !rest.includes('/')) {
                    try {
                        extractedToken = decodeURIComponent(rest);
                    } catch {
                        return { ok: false, reason: 'invalid_encoding', message: 'QR ini bukan QR batch SIPS Sawit.' };
                    }
                    break;
                }
            }
        }

        if (!extractedToken || !TOKEN_PATTERN.test(extractedToken)) {
            return { ok: false, reason: 'invalid_path_or_token', message: 'QR ini bukan QR batch SIPS Sawit.' };
        }

        return { ok: true, token: extractedToken };
    }

    if (TOKEN_PATTERN.test(trimmed)) {
        return { ok: true, token: trimmed };
    }

    return { ok: false, reason: 'invalid_token', message: 'QR ini bukan QR batch SIPS Sawit.' };
}

/**
 * Translate camera/getUserMedia exceptions into clear Indonesian guidance.
 */
export function describeCameraError(error) {
    const name = typeof error === 'object' && error !== null ? String(error.name || '') : '';
    const rawMessage = typeof error === 'string'
        ? error
        : (typeof error === 'object' && error !== null ? String(error.message || '') : '');
    const lowered = `${name} ${rawMessage}`.toLowerCase();

    const fallbackHint = 'Sebagai alternatif, gunakan "Pindai dari Foto" atau masukkan token QR secara manual di bawah.';

    if (name === 'NotAllowedError' || name === 'PermissionDeniedError' || lowered.includes('permission denied') || lowered.includes('not allowed')) {
        return `Izin akses kamera ditolak. Buka ikon gembok/pengaturan situs di bilah alamat browser, aktifkan izin Kamera, lalu coba lagi. ${fallbackHint}`;
    }

    if (name === 'NotFoundError' || name === 'DevicesNotFoundError' || lowered.includes('camera not found') || lowered.includes('requested device not found')) {
        return `Kamera tidak ditemukan pada perangkat ini. Pastikan perangkat memiliki kamera yang aktif. ${fallbackHint}`;
    }

    if (name === 'NotReadableError' || name === 'TrackStartError' || lowered.includes('could not start video source') || lowered.includes('device in use')) {
        return `Kamera sedang digunakan oleh aplikasi lain. Tutup aplikasi lain yang memakai kamera lalu coba lagi. ${fallbackHint}`;
    }

    if (name === 'SecurityError') {
        return `Akses kamera diblokir oleh kebijakan keamanan browser. Pastikan halaman dibuka melalui HTTPS atau localhost. ${fallbackHint}`;
    }

    return `Kamera tidak dapat dibuka saat ini. ${fallbackHint}`;
}

export function initQrScanner(root) {
    if (!root || root.dataset.qrInitialized === 'true') {
        return;
    }
    root.dataset.qrInitialized = 'true';

    const startButton = root.querySelector('[data-qr-start]');
    const stopButton = root.querySelector('[data-qr-stop]');
    const switchButton = root.querySelector('[data-qr-switch]');
    const flashButton = root.querySelector('[data-qr-flash]');
    const flashIcon = root.querySelector('[data-qr-flash-icon]');
    const flashLabel = root.querySelector('[data-qr-flash-label]');
    const photoInput = root.querySelector('[data-qr-photo]');
    const statusBox = root.querySelector('[data-qr-status]');
    const viewport = root.querySelector('[data-qr-viewport]');
    const video = root.querySelector('[data-qr-video]');
    const form = root.querySelector('[data-qr-form]');
    const tokenInput = root.querySelector('[data-qr-token-input]');

    if (!startButton || !stopButton || !statusBox || !viewport || !video || !form || !tokenInput) {
        return;
    }

    const appOrigin = root.dataset.appOrigin || '';
    let allowedPaths = DEFAULT_ALLOWED_PATHS;
    try {
        if (root.dataset.allowedPaths) {
            const parsed = JSON.parse(root.dataset.allowedPaths);
            if (Array.isArray(parsed) && parsed.length > 0) {
                allowedPaths = parsed;
            }
        }
    } catch {
        allowedPaths = DEFAULT_ALLOWED_PATHS;
    }

    let scanner = null;
    let cameras = [];
    let currentCameraIndex = 0;
    let isProcessing = false;
    let lastInvalidRaw = '';
    let lastInvalidAt = 0;

    const setStatus = (message, tone = 'info') => {
        statusBox.textContent = message;
        statusBox.dataset.tone = tone;
        statusBox.classList.remove(...ALL_TONE_CLASSES);
        statusBox.classList.add(...(STATUS_TONE_CLASSES[tone] || STATUS_TONE_CLASSES.info));
    };

    const updateFlashUi = (isOn) => {
        if (!flashButton) return;
        flashButton.setAttribute('aria-pressed', isOn ? 'true' : 'false');
        if (flashIcon) {
            flashIcon.textContent = isOn ? 'flashlight_off' : 'flashlight_on';
        }
        if (flashLabel) {
            flashLabel.textContent = isOn ? 'Matikan Senter' : 'Senter';
        }
    };

    const stopCamera = () => {
        if (scanner) {
            try {
                scanner.stop();
                scanner.destroy();
            } catch {
                // Ignore cleanup errors if stream already ended
            }
            scanner = null;
        }

        if (video.srcObject) {
            const tracks = typeof video.srcObject.getTracks === 'function' ? video.srcObject.getTracks() : [];
            tracks.forEach((track) => track.stop());
            video.srcObject = null;
        }

        video.pause();
        viewport.hidden = true;
        stopButton.hidden = true;
        startButton.hidden = false;
        startButton.disabled = false;

        if (switchButton) {
            switchButton.hidden = true;
        }
        if (flashButton) {
            flashButton.hidden = true;
            updateFlashUi(false);
        }
    };

    const submitValidToken = (token) => {
        if (isProcessing) return;
        isProcessing = true;
        stopCamera();
        setStatus('QR batch valid terbaca. Membuka detail batch...', 'success');
        tokenInput.value = token;

        if (typeof form.requestSubmit === 'function') {
            form.requestSubmit();
        } else {
            form.submit();
        }
    };

    const handleDecodedValue = (rawValue, source = 'camera') => {
        if (isProcessing) return;

        const parsed = parseQrToken(rawValue, {
            currentOrigin: window.location.origin,
            appOrigin,
            allowedPaths,
        });

        if (parsed.ok) {
            submitValidToken(parsed.token);
            return;
        }

        const now = Date.now();
        if (source === 'camera' && rawValue === lastInvalidRaw && now - lastInvalidAt < 1500) {
            return;
        }
        lastInvalidRaw = rawValue;
        lastInvalidAt = now;
        setStatus(parsed.message, 'danger');
    };

    const checkEnvironment = () => {
        if (!window.isSecureContext) {
            setStatus(
                'Kamera tidak dapat diakses karena halaman ini tidak dibuka lewat koneksi aman (HTTPS atau localhost). Buka halaman melalui HTTPS, atau gunakan "Pindai dari Foto" / masukkan token QR manual di bawah.',
                'warning'
            );
            return false;
        }

        if (!navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
            setStatus(
                'Browser ini tidak mendukung akses kamera langsung (getUserMedia). Gunakan tombol "Pindai dari Foto" atau masukkan token QR secara manual di bawah.',
                'warning'
            );
            return false;
        }

        return true;
    };

    // Show immediate non-blocking hint if opened over plain HTTP (non-localhost) or unsupported browser
    if (!window.isSecureContext || !navigator.mediaDevices || typeof navigator.mediaDevices.getUserMedia !== 'function') {
        checkEnvironment();
    }

    const syncCameraControls = async () => {
        if (!scanner) return;

        try {
            cameras = await QrScanner.listCameras(true);
            if (switchButton) {
                switchButton.hidden = cameras.length <= 1;
            }
            const activeStream = video.srcObject;
            const activeTrack = activeStream && typeof activeStream.getVideoTracks === 'function'
                ? activeStream.getVideoTracks()[0]
                : null;
            const activeDeviceId = activeTrack && typeof activeTrack.getSettings === 'function'
                ? activeTrack.getSettings().deviceId
                : null;

            if (activeDeviceId && cameras.length > 0) {
                const idx = cameras.findIndex((cam) => cam.id === activeDeviceId);
                currentCameraIndex = idx >= 0 ? idx : 0;
            } else {
                currentCameraIndex = 0;
            }
        } catch {
            cameras = [];
            if (switchButton) {
                switchButton.hidden = true;
            }
        }

        if (flashButton) {
            try {
                const supported = await scanner.hasFlash();
                flashButton.hidden = !supported;
                updateFlashUi(supported ? scanner.isFlashOn() : false);
            } catch {
                flashButton.hidden = true;
            }
        }
    };

    startButton.addEventListener('click', async () => {
        if (!checkEnvironment()) {
            return;
        }

        isProcessing = false;
        startButton.disabled = true;
        setStatus('Meminta izin kamera...', 'info');
        viewport.hidden = false;

        try {
            stopCamera();
            viewport.hidden = false;
            startButton.disabled = true;

            scanner = new QrScanner(
                video,
                (result) => {
                    const value = typeof result === 'string' ? result : result?.data;
                    if (value) {
                        handleDecodedValue(value, 'camera');
                    }
                },
                {
                    preferredCamera: 'environment',
                    returnDetailedScanResult: true,
                    maxScansPerSecond: 5,
                    highlightScanRegion: false,
                    highlightCodeOutline: false,
                }
            );

            await scanner.start();

            startButton.hidden = true;
            startButton.disabled = false;
            stopButton.hidden = false;
            setStatus('Kamera aktif. Arahkan kode QR panen ke dalam kotak bidik.', 'success');

            await syncCameraControls();
        } catch (error) {
            stopCamera();
            setStatus(describeCameraError(error), 'danger');
        }
    });

    stopButton.addEventListener('click', () => {
        stopCamera();
        setStatus('Kamera ditutup. Tekan "Buka Kamera" untuk memindai lagi, gunakan "Pindai dari Foto", atau masukkan token manual.', 'info');
    });

    if (switchButton) {
        switchButton.addEventListener('click', async () => {
            if (!scanner || cameras.length <= 1) return;

            switchButton.disabled = true;
            try {
                currentCameraIndex = (currentCameraIndex + 1) % cameras.length;
                const nextCamera = cameras[currentCameraIndex];
                await scanner.setCamera(nextCamera.id);

                if (flashButton) {
                    const supported = await scanner.hasFlash();
                    flashButton.hidden = !supported;
                    updateFlashUi(supported ? scanner.isFlashOn() : false);
                }

                setStatus(`Kamera diganti${nextCamera.label ? `: ${nextCamera.label}` : ''}. Arahkan ke QR panen.`, 'success');
            } catch (error) {
                setStatus(describeCameraError(error), 'danger');
            } finally {
                switchButton.disabled = false;
            }
        });
    }

    if (flashButton) {
        flashButton.addEventListener('click', async () => {
            if (!scanner) return;

            flashButton.disabled = true;
            try {
                await scanner.toggleFlash();
                updateFlashUi(scanner.isFlashOn());
            } catch {
                setStatus('Senter tidak dapat diaktifkan pada kamera ini.', 'warning');
            } finally {
                flashButton.disabled = false;
            }
        });
    }

    if (photoInput) {
        photoInput.addEventListener('change', async () => {
            const file = photoInput.files && photoInput.files[0];
            photoInput.value = '';
            if (!file) return;

            stopCamera();
            isProcessing = false;
            setStatus('Memindai kode QR dari foto...', 'info');

            try {
                const result = await QrScanner.scanImage(file, { returnDetailedScanResult: true });
                const value = typeof result === 'string' ? result : result?.data;
                if (!value) {
                    setStatus('Kode QR tidak ditemukan pada foto. Pastikan foto jelas dan seluruh kode QR terlihat, atau masukkan token manual di bawah.', 'warning');
                    return;
                }
                handleDecodedValue(value, 'photo');
            } catch {
                setStatus('Kode QR tidak ditemukan pada foto. Pastikan foto jelas, tidak buram, dan seluruh kode QR terlihat, atau masukkan token manual di bawah.', 'warning');
            }
        });
    }

    document.addEventListener('visibilitychange', () => {
        if (document.hidden && scanner) {
            stopCamera();
            setStatus('Kamera dimatikan otomatis karena tab disembunyikan. Tekan "Buka Kamera" untuk melanjutkan.', 'info');
        }
    });

    document.querySelectorAll('[data-qr-rescan]').forEach((btn) => {
        btn.addEventListener('click', () => {
            tokenInput.value = '';
            const alertBox = btn.closest('[role="alert"]');
            if (alertBox) {
                alertBox.hidden = true;
            }
            setStatus('Silakan pindai ulang QR dengan kamera, unggah foto, atau masukkan kode verifikasi 8 digit.', 'info');
            tokenInput.focus();
        });
    });

    window.addEventListener('pagehide', stopCamera);
    window.addEventListener('beforeunload', stopCamera);
}

export function initAllQrScanners() {
    document.querySelectorAll('[data-qr-scanner]').forEach((el) => initQrScanner(el));
}

if (typeof document !== 'undefined') {
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', initAllQrScanners);
    } else {
        initAllQrScanners();
    }
}
