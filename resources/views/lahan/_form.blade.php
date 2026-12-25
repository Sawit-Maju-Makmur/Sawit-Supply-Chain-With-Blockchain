@php
    $v = fn($f) => old($f, $lahan->$f ?? '');
    $polygonCoordinates = old('polygon_coordinates', $lahan->polygon_coordinates ?? '');
    if (is_array($polygonCoordinates)) {
        $polygonCoordinates = json_encode($polygonCoordinates);
    }
@endphp

@if ($errors->any())
    <x-ui.alert tone="danger" title="Periksa kembali isian formulir" class="mb-5">
        <ul class="list-disc pl-5 m-0 space-y-0.5">
            @foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach
        </ul>
    </x-ui.alert>
@endif

<div class="grid grid-cols-1 md:grid-cols-2 gap-5">
    <div class="md:col-span-2">
        <x-ui.label :required="true">Nama Kebun</x-ui.label>
        <x-ui.input type="text" name="nama_kebun" value="{{ $v('nama_kebun') }}" placeholder="Contoh: Kebun Blok A" :invalid="$errors->has('nama_kebun')" required />
    </div>

    <div class="md:col-span-2">
        <x-ui.label :required="true">Lokasi (desa, kecamatan, kabupaten)</x-ui.label>
        <x-ui.input type="text" name="lokasi" value="{{ $v('lokasi') }}" placeholder="Contoh: Desa Makmur, Kec. Siak, Kab. Siak" :invalid="$errors->has('lokasi')" required />
    </div>

    <div>
        <x-ui.label>Latitude</x-ui.label>
        <x-ui.input type="text" name="latitude" id="input-latitude" value="{{ $v('latitude') }}" placeholder="-0.7893" :invalid="$errors->has('latitude')" class="tabular-nums" />
    </div>

    <div>
        <x-ui.label>Longitude</x-ui.label>
        <x-ui.input type="text" name="longitude" id="input-longitude" value="{{ $v('longitude') }}" placeholder="113.9213" :invalid="$errors->has('longitude')" class="tabular-nums" />
    </div>

    {{-- ── MAP SECTION ─────────────────────────────────────────── --}}
    <div class="md:col-span-2 p-4 sm:p-5 rounded-inner bg-canvas border border-border">
        <label class="block text-label-lg text-deep mb-1" for="polygon-map">Lokasi & Batas Poligon Lahan</label>
        <p class="mb-3 text-body-sm text-ink-muted">
            Gunakan <strong class="text-ink">Mode Titik Lokasi</strong> untuk menandai titik pusat lahan, atau <strong class="text-ink">Mode Batas Poligon</strong>
            untuk memetakan batas lahan (minimal 3 titik). Kedua fitur bersifat opsional.
        </p>

        {{-- Mode Toggle --}}
        <div class="mb-3 flex flex-wrap gap-2">
            <button type="button" id="mode-pin"
                class="inline-flex items-center gap-1.5 rounded-control px-3.5 py-2 text-label-md border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">location_on</span>
                <span>Mode Titik Lokasi (Pin)</span>
            </button>
            <button type="button" id="mode-polygon"
                class="inline-flex items-center gap-1.5 rounded-control px-3.5 py-2 text-label-md border transition-colors cursor-pointer">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">pentagon</span>
                <span>Mode Batas Poligon Area</span>
            </button>
        </div>

        {{-- Map Container --}}
        <div id="polygon-map" class="rounded-control border border-border overflow-hidden bg-surface"></div>

        {{-- Geolocation Toolbar --}}
        <div class="mt-3 flex flex-wrap items-center gap-3 text-body-sm">
            <button type="button" id="use-location"
                class="sips-btn sips-btn-primary sips-btn-sm">
                <span class="material-symbols-outlined text-[18px]" aria-hidden="true">my_location</span>
                <span>Gunakan lokasi saya</span>
            </button>
            <span id="location-status" class="text-gray-600" aria-live="polite">Lokasi belum diakses.</span>
        </div>

        {{-- Hidden polygon_coordinates input (backend-compatible, do NOT rename) --}}
        <input
            type="hidden"
            name="polygon_coordinates"
            id="polygon-coordinates"
            value="{{ $polygonCoordinates }}"
        >

        {{-- Polygon Status & Controls --}}
        <div class="mt-3 pt-3 border-t border-border flex flex-wrap items-center gap-2.5 text-body-sm">
            <span id="polygon-status" class="text-ink-muted" aria-live="polite">Belum ada titik batas.</span>
            <button type="button" id="polygon-undo"
                class="sips-btn sips-btn-secondary sips-btn-sm">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">undo</span>
                <span>Hapus Titik Terakhir</span>
            </button>
            <button type="button" id="polygon-reset"
                class="sips-btn sips-btn-secondary sips-btn-sm">
                <span class="material-symbols-outlined text-[16px]" aria-hidden="true">delete_outline</span>
                <span>Reset Peta</span>
            </button>
        </div>
    </div>
    {{-- ── END MAP SECTION ──────────────────────────────────────── --}}

    <div>
        <x-ui.label :required="true">Luas Lahan (hektar)</x-ui.label>
        <x-ui.input type="number" step="0.01" name="luas_ha" id="input-luas-ha" value="{{ $v('luas_ha') }}" :invalid="$errors->has('luas_ha')" class="tabular-nums" />
    </div>

    <div>
        <x-ui.label :required="true">Status Lahan</x-ui.label>
        <x-ui.select name="status_lahan" :invalid="$errors->has('status_lahan')">
            <option value="">-- Pilih --</option>
            @foreach (\App\Models\Lahan::STATUS as $key => $label)
                <option value="{{ $key }}" @selected($v('status_lahan') === $key)>{{ $label }}</option>
            @endforeach
        </x-ui.select>
    </div>

    <div class="md:col-span-2">
        <x-ui.label>No. Dokumen Kepemilikan</x-ui.label>
        <x-ui.input type="text" name="no_dokumen" value="{{ $v('no_dokumen') }}" :invalid="$errors->has('no_dokumen')" />
    </div>

    <div class="md:col-span-2">
        <x-ui.label>Keterangan</x-ui.label>
        <x-ui.textarea name="keterangan" rows="3" :invalid="$errors->has('keterangan')">{{ $v('keterangan') }}</x-ui.textarea>
    </div>
</div>

<div class="mt-6 pt-5 border-t border-border flex flex-wrap items-center gap-3">
    <x-ui.button type="submit" variant="primary" icon="save">Simpan</x-ui.button>
    <x-ui.button variant="secondary" :href="route('lahan.index')">Batal</x-ui.button>
</div>

@push('styles')
    <link
        rel="stylesheet"
        href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css"
        integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY="
        crossorigin=""
    >
    <style>
        #polygon-map {
            height: 360px;
            z-index: 0;
        }

        /* Mode toggle button styles (SIPS Sawit Final Tokens) */
        .map-mode-active {
            background-color: #1F7A4F;
            color: #FFFFFF;
            border-color: #1F7A4F;
        }
        .map-mode-inactive {
            background-color: #FFFFFF;
            color: #12382A;
            border-color: #DFE7E2;
        }
        .map-mode-inactive:hover {
            background-color: #F3F6F4;
            border-color: #1F7A4F;
        }
        .polygon-vertex-marker {
            background: transparent !important;
            border: none !important;
        }
    </style>
@endpush

@push('scripts')
    <script
        src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"
        integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo="
        crossorigin=""
    ></script>
    <script>
        (() => {
            // ── KONSTANTA & STATE ─────────────────────────────────────
            const DEFAULT_LAT  = -0.5897;
            const DEFAULT_LNG  = 101.3431;
            const DEFAULT_ZOOM = 12;

            let mode = 'pin'; // 'pin' | 'polygon'

            // ── DOM REFS ──────────────────────────────────────────────
            const latInput     = document.getElementById('input-latitude');
            const lngInput     = document.getElementById('input-longitude');
            const luasInput    = document.getElementById('input-luas-ha') || document.querySelector('input[name="luas_ha"]');
            const polyInput    = document.getElementById('polygon-coordinates');
            const polyStatus   = document.getElementById('polygon-status');
            const locStatus    = document.getElementById('location-status');
            const btnPin       = document.getElementById('mode-pin');
            const btnPoly      = document.getElementById('mode-polygon');
            const form         = polyInput.closest('form');

            // ── MAP INIT ──────────────────────────────────────────────
            const inputLat = Number(latInput?.value);
            const inputLng = Number(lngInput?.value);
            const hasValidInitialCoords =
                latInput?.value.trim() !== '' &&
                lngInput?.value.trim() !== '' &&
                Number.isFinite(inputLat) && inputLat >= -90 && inputLat <= 90 &&
                Number.isFinite(inputLng) && inputLng >= -180 && inputLng <= 180;
            const initLat  = hasValidInitialCoords ? inputLat : DEFAULT_LAT;
            const initLng  = hasValidInitialCoords ? inputLng : DEFAULT_LNG;
            const initZoom = hasValidInitialCoords ? 15 : DEFAULT_ZOOM;

            const map = L.map('polygon-map').setView([initLat, initLng], initZoom);
            L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                maxZoom: 19,
                attribution: '&copy; OpenStreetMap contributors'
            }).addTo(map);

            // Pastikan peta render sempurna dalam layout grid
            setTimeout(() => map.invalidateSize(), 0);
            window.addEventListener('load', () => map.invalidateSize());

            // ── PIN MARKER ────────────────────────────────────────────
            let pinMarker = null;

            function placePinMarker(lat, lng) {
                _movePinMarker(lat, lng, true);
            }

            function movePinMarkerSilent(lat, lng) {
                _movePinMarker(lat, lng, false);
            }

            function _movePinMarker(lat, lng, updateInputs) {
                if (pinMarker) map.removeLayer(pinMarker);

                const draggable = (mode === 'pin');
                const tooltip   = (mode === 'pin') ? 'Titik Lokasi Lahan' : 'Titik Tengah Poligon';

                pinMarker = L.marker([lat, lng], { draggable })
                    .addTo(map)
                    .bindTooltip(tooltip);

                if (draggable) {
                    pinMarker.on('drag', () => {
                        const pos = pinMarker.getLatLng();
                        setLatLngInputs(pos.lat, pos.lng);
                    });
                }

                if (updateInputs) setLatLngInputs(lat, lng);
            }

            function setLatLngInputs(lat, lng) {
                if (latInput) latInput.value = parseFloat(lat).toFixed(6);
                if (lngInput) lngInput.value = parseFloat(lng).toFixed(6);
            }

            function clearPinMarker() {
                if (pinMarker) {
                    map.removeLayer(pinMarker);
                    pinMarker = null;
                }
            }

            function clearLatLngInputs() {
                if (latInput) latInput.value = '';
                if (lngInput) lngInput.value = '';
            }

            // ── POLYGON ───────────────────────────────────────────────
            const points  = [];
            const markers = [];
            let polygon   = null;
            let isRestoring = false;

            function drawPolygon() {
                if (polygon) { map.removeLayer(polygon); polygon = null; }
                if (points.length >= 2) {
                    polygon = L.polygon(points, {
                        color: '#1F7A4F',
                        fillColor: '#5DB07A',
                        fillOpacity: 0.35,
                        weight: 3
                    }).addTo(map);
                }
            }

            function calcCentroid() {
                if (!points.length) return null;
                const sumLat = points.reduce((s, p) => s + p[0], 0);
                const sumLng = points.reduce((s, p) => s + p[1], 0);
                return [sumLat / points.length, sumLng / points.length];
            }

            function calcGeodesicArea(coords) {
                const count = coords.length;
                if (count < 3) return 0;

                let area = 0.0;
                const d2r = Math.PI / 180;
                const RADIUS = 6378137;

                for (let i = 0; i < count; i++) {
                    const p1 = coords[i];
                    const p2 = coords[(i + 1) % count];

                    const lat1 = (p1.lat !== undefined ? p1.lat : p1[0]) * d2r;
                    const lng1 = (p1.lng !== undefined ? p1.lng : p1[1]) * d2r;
                    const lat2 = (p2.lat !== undefined ? p2.lat : p2[0]) * d2r;
                    const lng2 = (p2.lng !== undefined ? p2.lng : p2[1]) * d2r;

                    area += (lng2 - lng1) * (2 + Math.sin(lat1) + Math.sin(lat2));
                }

                area = (area * RADIUS * RADIUS) / 2.0;
                return Math.abs(area);
            }

            function syncPolygon() {
                polyInput.value = points.length ? JSON.stringify(points) : '';

                if (points.length === 0) {
                    polyStatus.textContent = 'Belum ada titik batas.';
                } else if (points.length < 3) {
                    polyStatus.textContent = `${points.length} titik; tambahkan minimal ${3 - points.length} titik lagi.`;
                } else {
                    polyStatus.textContent = `${points.length} titik; poligon terbentuk.`;
                }

                if (points.length >= 3) {
                    const centroid = calcCentroid();
                    if (centroid) {
                        setLatLngInputs(centroid[0], centroid[1]);
                        movePinMarkerSilent(centroid[0], centroid[1]);
                    }

                    const areaSqMeters = calcGeodesicArea(points);
                    const areaHa = areaSqMeters / 10000;
                    if (luasInput && (!isRestoring || !luasInput.value)) {
                        luasInput.value = areaHa.toFixed(2);
                    }
                }
            }

            function addPolygonPoint(lat, lng) {
                const point = [
                    parseFloat(parseFloat(lat).toFixed(6)),
                    parseFloat(parseFloat(lng).toFixed(6))
                ];
                points.push(point);

                const vertexIcon = L.divIcon({
                    className: 'polygon-vertex-marker',
                    html: '<div style="width: 14px; height: 14px; background-color: #5DB07A; border: 2px solid #1F7A4F; border-radius: 50%; box-shadow: 0 1px 3px rgba(18,38,28,0.3); cursor: grab;"></div>',
                    iconSize: [14, 14],
                    iconAnchor: [7, 7]
                });

                const marker = L.marker(point, {
                    draggable: true,
                    icon: vertexIcon
                }).addTo(map);

                marker.bindTooltip(`Titik ${points.length}: ${point[0]}, ${point[1]}`);

                marker.on('click', e => {
                    if (e.originalEvent) {
                        e.originalEvent.stopPropagation();
                    }
                    L.DomEvent.stopPropagation(e);
                });

                marker.on('drag', () => {
                    const pos = marker.getLatLng();
                    const idx = markers.indexOf(marker);
                    if (idx !== -1) {
                        points[idx] = [
                            parseFloat(pos.lat.toFixed(6)),
                            parseFloat(pos.lng.toFixed(6))
                        ];
                        marker.setTooltipContent(`Titik ${idx + 1}: ${points[idx][0]}, ${points[idx][1]}`);
                        drawPolygon();
                        syncPolygon();
                    }
                });

                marker.on('dragend', () => {
                    const pos = marker.getLatLng();
                    const idx = markers.indexOf(marker);
                    if (idx !== -1) {
                        points[idx] = [
                            parseFloat(pos.lat.toFixed(6)),
                            parseFloat(pos.lng.toFixed(6))
                        ];
                        marker.setLatLng(points[idx]);
                        marker.setTooltipContent(`Titik ${idx + 1}: ${points[idx][0]}, ${points[idx][1]}`);
                        drawPolygon();
                        syncPolygon();
                    }
                });

                markers.push(marker);

                drawPolygon();
                syncPolygon();
            }

            // ── MAP CLICK ─────────────────────────────────────────────
            map.on('click', e => {
                if (mode === 'pin') {
                    placePinMarker(e.latlng.lat, e.latlng.lng);
                } else {
                    addPolygonPoint(e.latlng.lat, e.latlng.lng);
                }
            });

            // ── MODE TOGGLE ───────────────────────────────────────────
            function setMode(newMode) {
                mode = newMode;

                if (mode === 'pin') {
                    btnPin.className  = btnPin.className.replace(/map-mode-\w+/g, '') + ' map-mode-active';
                    btnPoly.className = btnPoly.className.replace(/map-mode-\w+/g, '') + ' map-mode-inactive';
                } else {
                    btnPoly.className = btnPoly.className.replace(/map-mode-\w+/g, '') + ' map-mode-active';
                    btnPin.className  = btnPin.className.replace(/map-mode-\w+/g, '') + ' map-mode-inactive';
                }

                if (pinMarker) {
                    const latLng = pinMarker.getLatLng();
                    movePinMarkerSilent(latLng.lat, latLng.lng);
                }
            }

            btnPin.addEventListener('click',  () => setMode('pin'));
            btnPoly.addEventListener('click', () => setMode('polygon'));

            // ── UNDO / RESET ──────────────────────────────────────────
            document.getElementById('polygon-undo').addEventListener('click', () => {
                const marker = markers.pop();
                if (marker) {
                    map.removeLayer(marker);
                    points.pop();
                    drawPolygon();
                    syncPolygon();
                    if (points.length < 3) {
                        clearPinMarker();
                        clearLatLngInputs();
                        if (luasInput) {
                            luasInput.value = '';
                        }
                    }
                }
            });

            document.getElementById('polygon-reset').addEventListener('click', () => {
                markers.forEach(m => map.removeLayer(m));
                markers.length = 0;
                points.length  = 0;
                drawPolygon();
                syncPolygon();
                clearPinMarker();
                clearLatLngInputs();
                if (luasInput) {
                    luasInput.value = '';
                }
            });

            // ── GEOLOCATION ───────────────────────────────────────────
            function setLocStatus(msg, isError = false) {
                locStatus.textContent = msg;
                locStatus.classList.toggle('text-red-600', isError);
                locStatus.classList.toggle('text-gray-600', !isError);
            }

            document.getElementById('use-location').addEventListener('click', () => {
                if (!navigator.geolocation) {
                    setLocStatus('Browser Anda tidak mendukung akses lokasi.', true);
                    return;
                }

                setLocStatus('Mencari lokasi Anda...');
                navigator.geolocation.getCurrentPosition(
                    ({ coords }) => {
                        const lat = coords.latitude;
                        const lng = coords.longitude;

                        placePinMarker(lat, lng);
                        map.setView([lat, lng], 15);
                        setLocStatus(`Lokasi Anda: ${lat.toFixed(6)}, ${lng.toFixed(6)}`);
                    },
                    err => {
                        const msgs = {
                            1: 'Akses lokasi ditolak. Izinkan akses lokasi di browser Anda.',
                            2: 'Lokasi saat ini tidak tersedia.',
                            3: 'Waktu untuk mengambil lokasi habis.'
                        };
                        setLocStatus(msgs[err.code] ?? 'Gagal mengambil lokasi Anda.', true);
                    },
                    { enableHighAccuracy: true, timeout: 10000, maximumAge: 60000 }
                );
            });

            // ── TWO-WAY SYNC: INPUT → MAP ─────────────────────────────
            function onLatLngInputChange() {
                const lat = parseFloat(latInput?.value);
                const lng = parseFloat(lngInput?.value);

                if (
                    Number.isFinite(lat) && Number.isFinite(lng) &&
                    lat >= -90  && lat <= 90 &&
                    lng >= -180 && lng <= 180
                ) {
                    const zoom = map.getZoom() < 10 ? 13 : map.getZoom();
                    map.setView([lat, lng], zoom);
                    movePinMarkerSilent(lat, lng);
                }
            }

            latInput?.addEventListener('input', onLatLngInputChange);
            lngInput?.addEventListener('input', onLatLngInputChange);

            // ── EDIT PAGE PRE-FILL ────────────────────────────────────
            const savedLat = parseFloat(latInput?.value);
            const savedLng = parseFloat(lngInput?.value);
            if (
                latInput?.value && lngInput?.value &&
                Number.isFinite(savedLat) && Number.isFinite(savedLng)
            ) {
                movePinMarkerSilent(savedLat, savedLng);
            }

            isRestoring = true;
            try {
                const previousPoints = JSON.parse(polyInput.value || '[]');
                if (Array.isArray(previousPoints) && previousPoints.length) {
                    previousPoints.forEach(pt => {
                        if (
                            Array.isArray(pt) && pt.length === 2 &&
                            Number.isFinite(Number(pt[0])) &&
                            Number.isFinite(Number(pt[1]))
                        ) {
                            addPolygonPoint(Number(pt[0]), Number(pt[1]));
                        }
                    });
                    if (polygon) map.fitBounds(polygon.getBounds());
                }
            } catch (err) {
                console.error('Gagal memuat koordinat batas lahan.', err);
                polyStatus.textContent = 'Koordinat batas lahan tidak dapat dimuat.';
            } finally {
                isRestoring = false;
            }

            // ── FORM SUBMIT GUARD ─────────────────────────────────────
            form.addEventListener('submit', e => {
                syncPolygon();

                if (points.length > 0 && points.length < 3) {
                    e.preventDefault();
                    alert(
                        'Tambahkan minimal 3 titik untuk membentuk poligon, ' +
                        'atau klik "Reset Peta" untuk menyimpan tanpa poligon.'
                    );
                }
            });

            // ── INISIALISASI AKHIR ────────────────────────────────────
            setMode('pin');
            syncPolygon();
        })();
    </script>
@endpush
