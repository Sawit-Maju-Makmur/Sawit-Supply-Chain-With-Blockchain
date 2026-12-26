<?php

namespace App\Http\Controllers\Supplier;

use App\Http\Controllers\Controller;
use App\Http\Middleware\EnsureUserHasRole;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Services\BlockchainService;
use App\Services\HarvestQrLabelService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

/**
 * Controller QR Code Blockchain Hasil Panen (PBI: Pemasok).
 */
class HarvestController extends Controller
{
    // ─── Index: daftar semua panen milik pemasok ─────────────────────────────

    public function index(Request $request): View
    {
        $supplier = $request->user()->ensureSupplier();

        $harvests = Harvest::where('supplier_id', $supplier->id)
            ->with('lahan')
            ->latest()
            ->paginate(10);

        return view('supplier.harvests.index', compact('harvests', 'supplier'));
    }

    // ─── Create ───────────────────────────────────────────────────────────────

    public function create(Request $request): View
    {
        $supplier = $request->user()->ensureSupplier();

        $lahans = Lahan::where('supplier_id', $supplier->id)
            ->orderBy('nama_kebun')
            ->get();

        return view('supplier.harvests.create', [
            'supplier' => $supplier,
            'lahans' => $lahans,
            'supplierOperable' => $supplier->isActive(),
        ]);
    }

    // ─── Store: simpan panen & catat ke blockchain ────────────────────────────

    public function store(Request $request): RedirectResponse
    {
        $supplier = $request->user()->ensureSupplier();

        $validated = $request->validate([
            'lahan_id' => ['required', 'integer', 'exists:lahans,id'],
            'jenis_komoditas' => ['required', 'string', 'max:100'],
            'jumlah_kg' => ['required', 'numeric', 'min:0.01', 'max:999999'],
            'tanggal_panen' => ['required', 'date', 'before_or_equal:today'],
            'keterangan' => ['nullable', 'string', 'max:500'],
        ]);

        // Pastikan lahan milik supplier ini
        abort_unless(
            Lahan::where('id', $validated['lahan_id'])
                ->where('supplier_id', $supplier->id)
                ->exists(),
            403,
            'Lahan tidak ditemukan atau bukan milik Anda.'
        );

        $harvest = DB::transaction(function () use ($validated, $supplier): Harvest {
            $harvest = Harvest::create([
                ...$validated,
                'supplier_id' => $supplier->id,
                'blockchain_status' => 'pending',
            ]);

            if ($harvest->jenis_komoditas === 'Tandan Buah Segar (TBS)') {
                $shipment = $harvest->pengirimanTbs()->create([
                    'kode_batch' => 'TBS-'.str_pad((string) $harvest->id, 6, '0', STR_PAD_LEFT),
                    'lahan_id' => $harvest->lahan_id,
                    'supplier_id' => $harvest->supplier_id,
                    'tanggal_panen' => $harvest->tanggal_panen,
                    'berat_tbs_kg' => $harvest->jumlah_kg,
                    'status_pengiriman' => 'dipanen',
                ]);

                // Record the new shipment to blockchain immediately
                (new BlockchainService())->recordShipmentStart($shipment);
            }

            return $harvest;
        });

        // Simulasi pencatatan blockchain (dapat diganti dengan job/queue)
        $harvest->recordToBlockchain();

        return redirect()
            ->route('pemasok.harvests.show', $harvest)
            ->with('success', 'Hasil panen berhasil dicatat dan QR Code telah diterbitkan.');
    }

    // ─── Show: detail + tampilkan QR Code ────────────────────────────────────

    public function show(Request $request, Harvest $harvest, HarvestQrLabelService $qrLabelService): View
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($harvest->supplier_id === $supplier->id, 404);

        $harvest->load('lahan', 'supplier');

        $qrSvg = $qrLabelService->renderSvg($harvest, 320);
        $labelData = $qrLabelService->labelData($harvest);
        $labelSpec = $qrLabelService->spec();
        $gdAvailable = $qrLabelService->isGdAvailable();
        $logoWhiteUrl = asset((string) config('label_qr.brand.logo_white_path', 'images/brand/logo-white.png'));

        return view('supplier.harvests.show', compact(
            'harvest',
            'qrSvg',
            'labelData',
            'labelSpec',
            'gdAvailable',
            'logoWhiteUrl'
        ));
    }

    // ─── Unduh / Cetak Label QR (PDF A6 atau A4, inline atau attachment) ─────

    public function qrPdf(Request $request, Harvest $harvest, HarvestQrLabelService $qrLabelService): Response
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($harvest->supplier_id === $supplier->id, 404);

        $harvest->load('lahan');

        $paper = strtolower((string) $request->query('paper', 'a6')) === 'a4' ? 'a4' : 'a6';
        $inline = $request->boolean('inline');

        $labelData = $qrLabelService->labelData($harvest);
        $qrDataUri = $qrLabelService->renderPdfQrDataUri($harvest, 680);
        $logoWhiteDataUri = $qrLabelService->logoWhiteDataUri();

        $pdf = Pdf::loadView('supplier.harvests.qr-label-pdf', [
            'label' => $labelData,
            'spec' => $qrLabelService->spec(),
            'paper' => $paper,
            'qrDataUri' => $qrDataUri,
            'logoWhiteDataUri' => $logoWhiteDataUri,
        ])
            ->setPaper($paper, 'portrait')
            ->setOption('isHtml5ParserEnabled', true)
            ->setOption('isRemoteEnabled', false);

        $filename = $labelData['filename_base'].'.pdf';

        if ($inline) {
            return response($pdf->output(), 200, [
                'Content-Type' => 'application/pdf',
                'Content-Disposition' => 'inline; filename="'.$filename.'"',
                'X-Content-Type-Options' => 'nosniff',
            ]);
        }

        return $pdf->download($filename);
    }

    // ─── Unduh Label QR format PNG (300 DPI, 1240x1748 px) ───────────────────

    public function qrPng(Request $request, Harvest $harvest, HarvestQrLabelService $qrLabelService): Response
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($harvest->supplier_id === $supplier->id, 404);

        if (! $qrLabelService->isGdAvailable()) {
            return response(
                'Pembuatan gambar PNG di server belum tersedia pada lingkungan ini. Gunakan tombol Unduh PNG di halaman detail panen atau Unduh PDF.',
                503,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }

        $harvest->load('lahan');
        $labelData = $qrLabelService->labelData($harvest);
        $binary = $qrLabelService->renderLabelImage($harvest, 'png');

        return response($binary, 200, [
            'Content-Type' => 'image/png',
            'Content-Disposition' => 'attachment; filename="'.$labelData['filename_base'].'.png"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ─── Unduh Label QR format JPG (300 DPI, 1240x1748 px) ───────────────────

    public function qrJpg(Request $request, Harvest $harvest, HarvestQrLabelService $qrLabelService): Response
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($harvest->supplier_id === $supplier->id, 404);

        if (! $qrLabelService->isGdAvailable()) {
            return response(
                'Pembuatan gambar JPG di server belum tersedia pada lingkungan ini. Gunakan tombol Unduh JPG di halaman detail panen atau Unduh PDF.',
                503,
                ['Content-Type' => 'text/plain; charset=utf-8']
            );
        }

        $harvest->load('lahan');
        $labelData = $qrLabelService->labelData($harvest);
        $binary = $qrLabelService->renderLabelImage($harvest, 'jpg');

        return response($binary, 200, [
            'Content-Type' => 'image/jpeg',
            'Content-Disposition' => 'attachment; filename="'.$labelData['filename_base'].'.jpg"',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    // ─── Verify (public): scan QR → lihat detail tanpa login ─────────────────

    public function verify(Request $request, string $token): View
    {
        $harvest = Harvest::where('qr_token', $token)
            ->with(['lahan', 'supplier', 'pengirimanTbs.scanEvents.scanner'])
            ->firstOrFail();
        $role = EnsureUserHasRole::roleOf($request->user());
        $isOfficer = $role === 'sustainability_officer';
        $isSupplierOwner = $role === 'pemasok'
            && $request->user()->ensureSupplier()->is($harvest->supplier);
        $canManageShipment = $isOfficer || $isSupplierOwner;
        $supplierOperable = $harvest->supplier?->isActive() ?? false;
        $ledgerIntegrity = (new BlockchainService())->verifyHarvestIntegrity($harvest);

        return view('supplier.harvests.verify', compact(
            'harvest',
            'canManageShipment',
            'supplierOperable',
            'ledgerIntegrity',
        ));
    }

    public function startShipment(Request $request, string $token): RedirectResponse
    {
        $validated = $request->validate([
            'latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:longitude'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:latitude'],
            'accuracy_m' => ['nullable', 'numeric', 'min:0', 'max:100000', 'required_with:latitude,longitude'],
        ]);
        $harvest = Harvest::where('qr_token', $token)
            ->with(['supplier', 'lahan.supplier'])
            ->firstOrFail();
        $user = $request->user();
        $role = EnsureUserHasRole::roleOf($user);

        if ($role !== 'sustainability_officer') {
            abort_unless(
                $role === 'pemasok' && $user->ensureSupplier()->is($harvest->supplier),
                403,
                'Hanya pemasok pemilik batch atau Sustainability Officer yang dapat memulai pengiriman.'
            );
        }

        $result = DB::transaction(function () use ($harvest, $user, $validated): string {
            $shipment = PengirimanTbs::query()
                ->where('harvest_id', $harvest->id)
                ->lockForUpdate()
                ->first();

            if (! $shipment) {
                return 'shipment_missing';
            }

            if ($shipment->status_pengiriman !== 'dipanen') {
                return 'shipment_not_ready';
            }

            $supplier = $shipment->supplier ?? $shipment->lahan?->supplier;
            if (! $supplier || ! $supplier->isActive()) {
                return 'supplier_blocked';
            }

            $scannedAt = now(config('app.timezone'));
            $shipment->update([
                'status_pengiriman' => 'dalam_perjalanan',
                'waktu_berangkat' => $scannedAt,
            ]);
            $shipment->scanEvents()->create([
                'user_id' => $user->id,
                'latitude' => $validated['latitude'] ?? null,
                'longitude' => $validated['longitude'] ?? null,
                'accuracy_m' => $validated['accuracy_m'] ?? null,
                'scanned_at' => $scannedAt,
            ]);

            return 'started';
        });

        if ($result !== 'started') {
            $message = match ($result) {
                'shipment_missing' => 'Batch pengiriman belum terhubung ke QR panen ini.',
                'shipment_not_ready' => 'Pengiriman hanya dapat dimulai saat status batch masih dipanen.',
                'supplier_blocked' => 'Pemasok harus aktif dan seluruh dokumen legalitasnya disetujui serta masih berlaku.',
            };

            return redirect()->route('harvest.verify', $token)->with('error', $message);
        }

        return redirect()
            ->route('harvest.verify', $token)
            ->with('success', 'Pengiriman dimulai. Status batch berubah menjadi Dalam Perjalanan.');
    }

    // ─── Download QR Code image (SVG data-url) ────────────────────────────────

    public function downloadQr(Request $request, Harvest $harvest)
    {
        $supplier = $request->user()->ensureSupplier();
        abort_unless($harvest->supplier_id === $supplier->id, 404);

        // QR Code dihasilkan client-side via qrcodejs di view,
        // endpoint ini hanya fallback / print page
        return redirect()->route('pemasok.harvests.show', $harvest);
    }
}
