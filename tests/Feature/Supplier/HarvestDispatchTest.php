<?php

namespace Tests\Feature\Supplier;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbsScanEvent;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarvestDispatchTest extends TestCase
{
    use RefreshDatabase;

    private function supplierUserWithLahan(): array
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun QR',
            'lokasi' => 'Kampar',
            'luas_ha' => 3,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'status' => 'approved',
            'file_path' => 'legal-documents/certificate.pdf',
        ]);

        return [$user, $supplier, $lahan];
    }

    public function test_recording_tbs_harvest_creates_shipment_and_authorized_qr_scan_starts_it_with_location(): void
    {
        [$user, $supplier, $lahan] = $this->supplierUserWithLahan();

        $this->actingAs($user)
            ->post(route('pemasok.harvests.store'), [
                'lahan_id' => $lahan->id,
                'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
                'jumlah_kg' => 750,
                'tanggal_panen' => today()->toDateString(),
            ])
            ->assertRedirect();

        $harvest = Harvest::query()->firstOrFail();
        $shipment = $harvest->pengirimanTbs;
        $this->assertNotNull($shipment);
        $this->assertSame('dipanen', $shipment->status_pengiriman);
        $this->assertSame($supplier->id, $shipment->supplier_id);

        $this->actingAs($user)
            ->get(route('harvest.verify', $harvest->qr_token))
            ->assertOk()
            ->assertSee('Scan QR & Mulai Perjalanan')
            ->assertSee('getCurrentPosition');

        $this->actingAs($user)
            ->patch(route('harvest.dispatch', $harvest->qr_token), [
                'latitude' => '0.5123456',
                'longitude' => '101.4567890',
                'accuracy_m' => '8.5',
            ])
            ->assertRedirect(route('harvest.verify', $harvest->qr_token))
            ->assertSessionHas('success');

        $this->assertSame('dalam_perjalanan', $shipment->fresh()->status_pengiriman);
        $this->assertNotNull($shipment->fresh()->waktu_berangkat);
        $this->assertDatabaseHas('pengiriman_tbs_scan_events', [
            'pengiriman_tbs_id' => $shipment->id,
            'user_id' => $user->id,
            'latitude' => '0.5123456',
            'longitude' => '101.4567890',
            'accuracy_m' => '8.50',
        ]);

        $departureTime = $shipment->fresh()->waktu_berangkat;
        $scanTime = $shipment->scanEvents()->firstOrFail()->scanned_at;
        $this->actingAs($user)
            ->get(route('harvest.verify', $harvest->qr_token))
            ->assertOk()
            ->assertSee('0.5123456')
            ->assertSee('Lihat lokasi scan')
            ->assertSee($departureTime->copy()->timezone(config('app.timezone'))->format('d M Y H:i'))
            ->assertSee($scanTime->copy()->timezone(config('app.timezone'))->format('d M Y H:i'));

        $officer = User::factory()->create(['role' => 'sustainability_officer']);
        $this->actingAs($officer)
            ->get(route('officer.traceability.show', $shipment))
            ->assertOk()
            ->assertSee('Riwayat scan QR keberangkatan')
            ->assertSee('0.5123456');
    }

    public function test_only_owner_or_sustainability_officer_can_start_a_shipment_and_pending_docs_block_it(): void
    {
        [$owner, $supplier, $lahan] = $this->supplierUserWithLahan();
        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 300,
            'tanggal_panen' => today(),
        ]);
        $shipment = $harvest->pengirimanTbs()->create([
            'kode_batch' => 'TBS-QR-AUTH-001',
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => $harvest->tanggal_panen,
            'berat_tbs_kg' => $harvest->jumlah_kg,
        ]);

        $otherSupplier = User::factory()->create(['role' => 'pemasok']);
        Supplier::factory()->create(['user_id' => $otherSupplier->id]);
        $this->actingAs($otherSupplier)
            ->patch(route('harvest.dispatch', $harvest->qr_token))
            ->assertForbidden();

        $lahan->documents()->create(['status' => 'pending']);
        $this->actingAs($owner)
            ->patch(route('harvest.dispatch', $harvest->qr_token))
            ->assertRedirect(route('harvest.verify', $harvest->qr_token))
            ->assertSessionHas('error');

        $this->assertSame('dipanen', $shipment->fresh()->status_pengiriman);
        $this->assertSame(0, PengirimanTbsScanEvent::count());
    }

    public function test_sustainability_officer_can_start_shipment_but_other_roles_cannot(): void
    {
        [$owner, $supplier, $lahan] = $this->supplierUserWithLahan();
        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 450,
            'tanggal_panen' => today(),
        ]);
        $shipment = $harvest->pengirimanTbs()->create([
            'kode_batch' => 'TBS-QR-AUTH-002',
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => $harvest->tanggal_panen,
            'berat_tbs_kg' => $harvest->jumlah_kg,
        ]);
        $officer = User::factory()->create(['role' => 'sustainability_officer']);

        $this->actingAs($officer)
            ->patch(route('harvest.dispatch', $harvest->qr_token))
            ->assertRedirect(route('harvest.verify', $harvest->qr_token))
            ->assertSessionHas('success');

        $this->assertSame('dalam_perjalanan', $shipment->fresh()->status_pengiriman);
        $this->assertDatabaseHas('pengiriman_tbs_scan_events', [
            'pengiriman_tbs_id' => $shipment->id,
            'user_id' => $officer->id,
            'latitude' => null,
            'longitude' => null,
        ]);
    }
}
