<?php

namespace App\Http\Controllers\Exporter;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\Harvest;
use App\Models\PengirimanTbs;
use App\Services\BlockchainService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class ExporterController extends Controller
{
    public function traceability(Request $request): View
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'status_pengiriman' => ['nullable', Rule::in(array_keys(PengirimanTbs::STATUSES))],
        ]);

        $search = trim($filters['search'] ?? '');

        $query = PengirimanTbs::query()
            ->with(['lahan.supplier', 'supplier'])
            ->when($search !== '', function ($query) use ($search): void {
                $query->where(function ($query) use ($search): void {
                    $query->where('kode_batch', 'like', '%'.$search.'%')
                        ->orWhereHas('lahan', fn ($lahans) => $lahans->where('nama_kebun', 'like', '%'.$search.'%'))
                        ->orWhereHas('supplier', fn ($suppliers) => $suppliers->where('name', 'like', '%'.$search.'%'))
                        ->orWhereHas('lahan.supplier', fn ($suppliers) => $suppliers->where('name', 'like', '%'.$search.'%'));
                });
            })
            ->when(
                $filters['status_pengiriman'] ?? null,
                fn ($query, $status) => $query->where('status_pengiriman', $status)
            );

        $pengirimanTbs = $query->latest()->paginate(15)->withQueryString();

        $statistics = [
            'total' => PengirimanTbs::count(),
            'dipanen' => PengirimanTbs::where('status_pengiriman', 'dipanen')->count(),
            'dalam_perjalanan' => PengirimanTbs::where('status_pengiriman', 'dalam_perjalanan')->count(),
            'tiba_di_mill' => PengirimanTbs::where('status_pengiriman', 'tiba_di_mill')->count(),
            'terverifikasi' => PengirimanTbs::where('status_pengiriman', 'terverifikasi')->count(),
        ];

        return view('exporter.traceability.index', compact('pengirimanTbs', 'statistics', 'filters'));
    }

    public function show(PengirimanTbs $pengirimanTbs): View
    {
        $pengirimanTbs->load([
            'lahan.supplier',
            'supplier',
            'scanEvents.scanner',
            'harvest',
        ]);

        $supplier = $pengirimanTbs->supplier ?? $pengirimanTbs->lahan?->supplier;
        $supplierOperable = $supplier?->isActive() ?? false;

        $documents = Document::query()
            ->where(function ($query) use ($supplier): void {
                if ($supplier) {
                    $query->whereHas('lahan', fn ($q) => $q->where('supplier_id', $supplier->id))
                        ->orWhereHas('plot', fn ($q) => $q->where('supplier_id', $supplier->id));
                }
            })
            ->latest()
            ->take(5)
            ->get();

        return view('exporter.traceability.show', compact(
            'pengirimanTbs',
            'supplier',
            'supplierOperable',
            'documents'
        ));
    }

    public function receive(Request $request, PengirimanTbs $pengirimanTbs): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:100000', 'required_with:latitude,longitude'],
        ]);

        $result = DB::transaction(function () use ($pengirimanTbs, $request, $validated): string {
            $shipment = PengirimanTbs::query()
                ->whereKey($pengirimanTbs->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
            if (! $supplier || ! $supplier->isActive()) {
                return 'supplier_blocked';
            }

            if ($shipment->status_pengiriman !== 'dalam_perjalanan') {
                return 'shipment_not_ready';
            }

            $receivedAt = now(config('app.timezone'));
            $shipment->update([
                'status_pengiriman' => 'tiba_di_mill',
                'waktu_tiba_mill' => $receivedAt,
            ]);
            $shipment->scanEvents()->create([
                'user_id' => $request->user()->id,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'accuracy_m' => $validated['accuracy_m'] ?? null,
                'scanned_at' => $receivedAt,
            ]);

            return 'received';
        });

        if ($result !== 'received') {
            $message = match ($result) {
                'supplier_blocked' => 'Penerimaan diblokir sampai pemasok aktif dan dokumen legalitasnya disetujui serta masih berlaku.',
                'shipment_not_ready' => 'Hanya pengiriman dengan status Dalam Perjalanan yang dapat diterima di mill.',
            };

            return redirect()
                ->route('eksportir.traceability.show', $pengirimanTbs)
                ->with('error', $message);
        }

        return redirect()
            ->route('eksportir.traceability.show', $pengirimanTbs)
            ->with('success', 'Batch TBS telah diterima di mill dan scan penerimaan dicatat.');
    }

    public function verify(Request $request, PengirimanTbs $pengirimanTbs): RedirectResponse
    {
        $result = DB::transaction(function () use ($pengirimanTbs, $request): string {
            $shipment = PengirimanTbs::query()
                ->whereKey($pengirimanTbs->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
            if (! $supplier || ! $supplier->isActive()) {
                return 'supplier_blocked';
            }

            if ($shipment->status_pengiriman !== 'tiba_di_mill') {
                return 'shipment_not_ready';
            }

            $shipment->update([
                'status_pengiriman' => 'terverifikasi',
                'verified_by' => $request->user()->id,
            ]);

            return 'verified';
        });

        if ($result !== 'verified') {
            $message = match ($result) {
                'supplier_blocked' => 'Verifikasi diblokir sampai pemasok aktif dan dokumen legalitasnya disetujui serta masih berlaku.',
                'shipment_not_ready' => 'Hanya batch yang sudah tiba di mill yang dapat diverifikasi.',
            };

            return redirect()
                ->route('eksportir.traceability.show', $pengirimanTbs)
                ->with('error', $message);
        }

        return redirect()
            ->route('eksportir.traceability.show', $pengirimanTbs)
            ->with('success', 'Batch TBS telah terverifikasi dan siap untuk ekspor.');
    }

    private const UNKNOWN_CODE_MESSAGE = 'Kode tidak dikenali. Pastikan kode atau QR berasal dari sistem SIPS Sawit ini, lalu periksa kembali.';

    public function scanForm(Request $request): View|RedirectResponse
    {
        if (! $request->has('token')) {
            return view('exporter.scan');
        }

        $raw = trim((string) $request->query('token', ''));

        if ($raw === '') {
            return redirect()
                ->route('eksportir.scan.form')
                ->withErrors(['token' => self::UNKNOWN_CODE_MESSAGE]);
        }

        // 1. Kode verifikasi 8 digit (dengan atau tanpa tanda hubung / spasi)
        $normalizedCode = Harvest::normalizeKodeVerifikasi($raw);
        if ($normalizedCode !== null) {
            $rateKey = 'exporter-qr-code-lookup:'.$request->user()->id;
            if (RateLimiter::tooManyAttempts($rateKey, 10)) {
                $seconds = max(1, RateLimiter::availableIn($rateKey));

                return redirect()
                    ->route('eksportir.scan.form')
                    ->withInput(['token' => $raw])
                    ->withErrors(['token' => "Terlalu banyak percobaan pencarian kode. Tunggu {$seconds} detik lalu coba lagi."]);
            }

            RateLimiter::hit($rateKey, 60);

            $harvest = Harvest::query()->where('kode_verifikasi', $normalizedCode)->first();
            if ($harvest) {
                return redirect()->route('eksportir.scan.qr', ['token' => $harvest->qr_token]);
            }

            return redirect()
                ->route('eksportir.scan.form')
                ->withInput(['token' => $raw])
                ->withErrors(['token' => self::UNKNOWN_CODE_MESSAGE]);
        }

        // 2. URL verifikasi lengkap (hanya dari domain aplikasi ini & path yang diizinkan)
        if (preg_match('/^[a-zA-Z][a-zA-Z0-9+.-]*:\/\//', $raw) === 1 || str_starts_with($raw, '/')) {
            $extractedToken = $this->extractTokenFromAllowedUrl($raw, $request);

            if ($extractedToken !== null) {
                $harvest = Harvest::query()->where('qr_token', $extractedToken)->first();
                if ($harvest) {
                    return redirect()->route('eksportir.scan.qr', ['token' => $harvest->qr_token]);
                }
            }

            return redirect()
                ->route('eksportir.scan.form')
                ->withInput(['token' => $raw])
                ->withErrors(['token' => self::UNKNOWN_CODE_MESSAGE]);
        }

        // 3. Token panjang lama (kompatibilitas QR yang sudah tercetak)
        if (preg_match('/^[A-Za-z0-9_-]{1,100}$/', $raw) === 1) {
            $harvest = Harvest::query()->where('qr_token', $raw)->first();
            if ($harvest) {
                return redirect()->route('eksportir.scan.qr', ['token' => $harvest->qr_token]);
            }
        }

        return redirect()
            ->route('eksportir.scan.form')
            ->withInput(['token' => $raw])
            ->withErrors(['token' => self::UNKNOWN_CODE_MESSAGE]);
    }

    public function scanQr(string $token): View|RedirectResponse
    {
        $harvest = Harvest::where('qr_token', $token)
            ->with(['lahan', 'supplier', 'pengirimanTbs.scanEvents.scanner'])
            ->first();

        if (! $harvest) {
            return redirect()
                ->route('eksportir.scan.form')
                ->withErrors(['token' => self::UNKNOWN_CODE_MESSAGE]);
        }

        $supplier = $harvest->supplier;
        $supplierOperable = $supplier?->isActive() ?? false;
        $ledgerIntegrity = (new BlockchainService())->verifyHarvestIntegrity($harvest);

        return view('exporter.verify', compact(
            'harvest',
            'supplierOperable',
            'ledgerIntegrity'
        ));
    }

    private function extractTokenFromAllowedUrl(string $rawUrl, Request $request): ?string
    {
        $allowedOrigins = [];
        foreach ([$request->getSchemeAndHttpHost(), (string) config('app.url')] as $originCandidate) {
            $origin = $this->normalizeOrigin($originCandidate);
            if ($origin !== null) {
                $allowedOrigins[$origin] = true;
            }
        }

        if (str_starts_with($rawUrl, '/')) {
            $path = (string) parse_url($rawUrl, PHP_URL_PATH);
        } else {
            $parsed = parse_url($rawUrl);
            if (! is_array($parsed)) {
                return null;
            }

            $scheme = strtolower((string) ($parsed['scheme'] ?? ''));
            if (! in_array($scheme, ['http', 'https'], true)) {
                return null;
            }

            $origin = $this->normalizeOrigin($rawUrl);
            if ($origin === null || ! isset($allowedOrigins[$origin])) {
                return null;
            }

            $path = (string) ($parsed['path'] ?? '');
        }

        $cleanPath = rtrim($path, '/');
        foreach (['/verifikasi-panen/', '/eksportir/verifikasi-panen/'] as $prefix) {
            if (str_starts_with($cleanPath, $prefix)) {
                $rest = substr($cleanPath, strlen($prefix));
                if ($rest !== '' && ! str_contains($rest, '/')) {
                    $decoded = rawurldecode($rest);
                    if (preg_match('/^[A-Za-z0-9_-]{1,100}$/', $decoded) === 1) {
                        return $decoded;
                    }
                }
            }
        }

        return null;
    }

    private function normalizeOrigin(string $url): ?string
    {
        $parsed = parse_url(trim($url));
        if (! is_array($parsed) || empty($parsed['scheme']) || empty($parsed['host'])) {
            return null;
        }

        $scheme = strtolower((string) $parsed['scheme']);
        $host = strtolower((string) $parsed['host']);
        $port = isset($parsed['port']) ? (int) $parsed['port'] : null;

        $isDefaultPort = ($scheme === 'http' && $port === 80) || ($scheme === 'https' && $port === 443);

        return $scheme.'://'.$host.($port && ! $isDefaultPort ? ':'.$port : '');
    }
}
