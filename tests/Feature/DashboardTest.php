<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\LandArea;
use App\Models\PengirimanTbs;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class DashboardTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_dashboard_shows_only_data_linked_to_the_supplier_account(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Akun Saya',
            'lokasi' => 'Kampar',
            'luas_ha' => 4.5,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahan->id, 'type' => 'SHM', 'status' => 'pending']);

        $otherSupplier = Supplier::factory()->create();
        $otherLahan = Lahan::create([
            'supplier_id' => $otherSupplier->id,
            'nama_pemasok' => $otherSupplier->name,
            'nama_kebun' => 'Kebun Pemasok Lain',
            'lokasi' => 'Siak',
            'luas_ha' => 8,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $otherLahan->id, 'type' => 'SHM', 'status' => 'approved']);

        LandArea::create([
            'user_id' => $user->id,
            'name' => 'Peta Akun Saya',
            'polygon_coordinates' => [[-0.5, 101.3], [-0.6, 101.4], [-0.7, 101.2]],
        ]);
        LandArea::create([
            'user_id' => $otherSupplier->user_id ?? User::factory()->create()->id,
            'name' => 'Peta Akun Lain',
            'polygon_coordinates' => [[-0.5, 101.3], [-0.6, 101.4], [-0.7, 101.2]],
        ]);

        $this->actingAs($user)
            ->get(route('pemasok.dashboard'))
            ->assertOk()
            ->assertViewHas('plotCount', 1)
            ->assertViewHas('landAreaCount', 1)
            ->assertViewHas('documentCount', 1)
            ->assertViewHas('pendingDocumentCount', 1)
            ->assertViewHas('recentDocuments', fn ($documents) => $documents->count() === 1)
            ->assertSee('Kebun Akun Saya')
            ->assertDontSee('Kebun Pemasok Lain')
            ->assertSee('SHM')
            ->assertSee('Peta Akun Saya')
            ->assertDontSee('Peta Akun Lain');
    }

    public function test_officer_dashboard_shows_live_system_counts_and_recent_records(): void
    {
        $officer = User::factory()->create(['role' => 'sustainability_officer']);
        $supplier = Supplier::factory()->create(['name' => 'Pemasok Dashboard']);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Plot Dashboard',
            'lokasi' => 'Kampar',
            'luas_ha' => 3,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahan->id, 'type' => 'SHM', 'status' => 'pending']);
        $operableSupplier = Supplier::factory()->create(['name' => 'Pemasok Bersertifikat']);
        $operableLahan = Lahan::create([
            'supplier_id' => $operableSupplier->id,
            'nama_pemasok' => $operableSupplier->name,
            'nama_kebun' => 'Plot Bersertifikat',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $operableLahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'file_path' => 'certificate.pdf',
        ]);

        $this->actingAs($officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertViewHas('supplierCount', 2)
            ->assertViewHas('activeSupplierCount', 1)
            ->assertViewHas('plotCount', 2)
            ->assertViewHas('documentCount', 2)
            ->assertViewHas('pendingDocumentCount', 1)
            ->assertSee('Pemasok Dashboard')
            ->assertSee('SHM');
    }

    public function test_exporter_dashboard_prioritizes_live_shipment_operations(): void
    {
        $exporter = User::factory()->create(['role' => 'eksportir_importir']);
        $supplier = Supplier::factory()->create(['name' => 'Pemasok Ekspor']);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Plot Ekspor',
            'lokasi' => 'Kampar',
            'luas_ha' => 6,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahan->id, 'type' => 'SHM', 'status' => 'rejected']);

        foreach ([
            'dipanen' => 100,
            'dalam_perjalanan' => 200,
            'tiba_di_mill' => 300,
            'terverifikasi' => 600,
        ] as $status => $weight) {
            PengirimanTbs::create([
                'kode_batch' => 'TBS-DASH-'.$status,
                'lahan_id' => $lahan->id,
                'supplier_id' => $supplier->id,
                'tanggal_panen' => today(),
                'berat_tbs_kg' => $weight,
                'status_pengiriman' => $status,
            ]);
        }

        $this->actingAs($exporter)
            ->get(route('eksportir.dashboard'))
            ->assertOk()
            ->assertViewHas('waitingDepartureCount', 1)
            ->assertViewHas('inTransitCount', 1)
            ->assertViewHas('awaitingVerificationCount', 1)
            ->assertViewHas('readyForExportCount', 1)
            ->assertViewHas('readyForExportWeightKg', fn ($weight) => (float) $weight === 600.0)
            ->assertViewHas('shipmentsNeedingAttention', fn ($shipments) => $shipments->count() === 2)
            ->assertViewHas('readyShipments', fn ($shipments) => $shipments->count() === 1)
            ->assertSee('Monitoring batch TBS')
            ->assertSee('TBS-DASH-terverifikasi')
            ->assertSee('Volume batch siap ekspor')
            ->assertSee('Aksi tertahan: legalitas pemasok belum memenuhi syarat.')
            ->assertDontSee('Dokumen terbaru')
            ->assertDontSee('Ditolak');
    }

    public function test_exporter_dashboard_explains_empty_shipment_queues(): void
    {
        $exporter = User::factory()->create(['role' => 'eksportir_importir']);

        $this->actingAs($exporter)
            ->get(route('eksportir.dashboard'))
            ->assertOk()
            ->assertViewHas('waitingDepartureCount', 0)
            ->assertViewHas('inTransitCount', 0)
            ->assertViewHas('awaitingVerificationCount', 0)
            ->assertViewHas('readyForExportCount', 0)
            ->assertSee('Batch baru akan muncul di antrean setelah pemasok memulai pengiriman.')
            ->assertSee('Belum ada batch terverifikasi.');
    }
}
