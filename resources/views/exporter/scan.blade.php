<x-app-layout title="Pindai QR – Eksportir">
    <div class="dashboard-header">
        <div>
            <p class="eyebrow">Portal Ekspor</p>
            <h1 class="dashboard-title">Pindai QR Panen</h1>
        </div>
        <a href="{{ route('eksportir.dashboard') }}" class="pill-link" style="background:var(--sips-muted);">← Kembali ke Dashboard</a>
    </div>

    @if ($errors->any())
        <div class="alert alert-error" role="alert">{{ $errors->first('token') }}</div>
    @endif

    <section class="action-card" style="max-width:720px; margin:0 auto;">
        <h2 class="card-title">Scan kode QR batch</h2>
        <p style="margin:0 0 1rem; color:var(--sips-muted); line-height:1.6;">
            Arahkan kamera ke QR panen untuk membuka detail batch. Setelah batch tiba di mill, Anda dapat mencatat penerimaan dan lokasi scan.
        </p>

        <div style="display:flex; gap:0.75rem; flex-wrap:wrap; margin-bottom:0.75rem;">
            <button type="button" id="start-camera" class="pill-link" style="border:0; cursor:pointer;">Buka Kamera</button>
            <button type="button" id="stop-camera" class="pill-link" style="border:0; cursor:pointer; background:var(--sips-muted);" hidden>Hentikan Kamera</button>
        </div>
        <p id="camera-status" role="status" aria-live="polite" style="margin:0 0 0.75rem; color:var(--sips-muted); font-size:0.88rem;">
            Izinkan akses kamera untuk memindai QR. Jika kamera tidak tersedia, masukkan token di bawah.
        </p>
        <video id="qr-camera" playsinline muted style="display:none; width:100%; max-height:420px; border-radius:0.75rem; background:#0f172a;"></video>

        <form method="GET" action="{{ route('eksportir.scan.form') }}" style="border-top:1px solid var(--sips-border); padding-top:1.25rem; margin-top:1.25rem;">
            <label for="qr-token" style="display:block; font-size:0.88rem; font-weight:700; margin-bottom:0.45rem;">Atau masukkan token QR</label>
            <div style="display:flex; gap:0.75rem; flex-wrap:wrap;">
                <input id="qr-token" name="token" type="text" value="{{ old('token') }}" maxlength="100" required
                       autocomplete="off" spellcheck="false" placeholder="Token pada QR panen"
                       style="flex:1; min-width:220px; padding:0.65rem 0.9rem; border:1px solid var(--sips-border); border-radius:0.65rem;">
                <button type="submit" class="pill-link" style="border:0; cursor:pointer;">Buka Batch</button>
            </div>
        </form>
    </section>

    <script>
        (() => {
            const startButton = document.getElementById('start-camera');
            const stopButton = document.getElementById('stop-camera');
            const status = document.getElementById('camera-status');
            const video = document.getElementById('qr-camera');
            const scanUrlTemplate = @json(route('eksportir.scan.qr', ['token' => '__TOKEN__']));
            let stream = null;

            const stopCamera = () => {
                if (stream) {
                    stream.getTracks().forEach(track => track.stop());
                    stream = null;
                }
                video.pause();
                video.srcObject = null;
                video.style.display = 'none';
                stopButton.hidden = true;
                startButton.hidden = false;
            };

            const tokenFromQr = value => {
                let token = value.trim();
                try {
                    const url = new URL(token, window.location.origin);
                    const segments = url.pathname.split('/').filter(Boolean);
                    const marker = segments.lastIndexOf('verifikasi-panen');
                    if (marker >= 0 && segments[marker + 1]) {
                        token = decodeURIComponent(segments[marker + 1]);
                    } else if (/^https?:\/\//i.test(value) || token.startsWith('/')) {
                        return null;
                    }
                } catch {
                    return null;
                }

                return /^[A-Za-z0-9_-]{1,100}$/.test(token) ? token : null;
            };

            if (!('BarcodeDetector' in window) || !navigator.mediaDevices?.getUserMedia) {
                startButton.disabled = true;
                status.textContent = 'Pemindaian kamera tidak didukung browser ini. Masukkan token QR secara manual.';
            } else {
                startButton.addEventListener('click', async () => {
                    startButton.disabled = true;
                    status.textContent = 'Meminta izin kamera...';

                    try {
                        const detector = new BarcodeDetector({ formats: ['qr_code'] });
                        stream = await navigator.mediaDevices.getUserMedia({
                            audio: false,
                            video: { facingMode: { ideal: 'environment' } },
                        });
                        video.srcObject = stream;
                        video.style.display = 'block';
                        await video.play();
                        startButton.hidden = true;
                        startButton.disabled = false;
                        stopButton.hidden = false;
                        status.textContent = 'Kamera aktif. Arahkan ke QR panen.';

                        const detectFrame = async () => {
                            if (!stream) return;
                            try {
                                const codes = await detector.detect(video);
                                for (const code of codes) {
                                    const token = tokenFromQr(code.rawValue);
                                    if (token) {
                                        stopCamera();
                                        window.location.assign(scanUrlTemplate.replace('__TOKEN__', encodeURIComponent(token)));
                                        return;
                                    }
                                }
                            } catch {
                                status.textContent = 'QR belum terbaca. Pastikan kode berada di dalam bingkai kamera.';
                            }
                            if (stream) window.setTimeout(detectFrame, 250);
                        };

                        detectFrame();
                    } catch {
                        stopCamera();
                        startButton.disabled = false;
                        status.textContent = 'Kamera tidak dapat dibuka. Pastikan izin kamera aktif dan halaman memakai koneksi aman, atau masukkan token QR secara manual.';
                    }
                });
            }

            stopButton.addEventListener('click', () => {
                stopCamera();
                status.textContent = 'Kamera dihentikan. Anda dapat memulai scan kembali.';
            });
        })();
    </script>
</x-app-layout>
