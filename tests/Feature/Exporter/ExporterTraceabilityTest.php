<?php

namespace Tests\Feature\Exporter;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbsScanEvent;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExporterTraceabilityTest extends TestCase
{
    use RefreshDatabase;

    private function exporter(): User
    {
        return User::factory()->create(['role' => 'eksportir_importir']);
    }

    private function shipment(string $status = 'dipanen'): array
    {
        $supplier = Supplier::factory()->create(['status' => Supplier::STATUS_ACTIVE]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun QR Eksportir',
            'lokasi' => 'Kampar',
            'luas_ha' => 5,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'file_path' => 'legal-documents/certificate.pdf',
        ]);

        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 500,
            'tanggal_panen' => today(),
        ]);
        $shipment = $harvest->pengirimanTbs()->create([
            'kode_batch' => 'TBS-EXPORTER-001',
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => $harvest->tanggal_panen,
            'berat_tbs_kg' => $harvest->jumlah_kg,
            'status_pengiriman' => $status,
        ]);

        return [$harvest, $shipment];
    }

    public function test_exporter_can_open_scanner_and_receive_an_in_transit_batch_with_scan_location(): void
    {
        $exporter = $this->exporter();
        [$harvest, $shipment] = $this->shipment('dalam_perjalanan');

        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form'))
            ->assertOk()
            ->assertSee('Pindai QR Panen')
            ->assertSee('Buka Kamera');

        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => $harvest->qr_token]))
            ->assertRedirect(route('eksportir.scan.qr', $harvest->qr_token));

        $this->actingAs($exporter)
            ->get(route('eksportir.scan.qr', $harvest->qr_token))
            ->assertOk()
            ->assertSee('Terima di Mill')
            ->assertSee(route('eksportir.traceability.receive', $shipment));

        $this->actingAs($exporter)
            ->patch(route('eksportir.traceability.receive', $shipment), [
                'latitude' => '0.5123456',
                'longitude' => '101.4567890',
                'accuracy_m' => '8.5',
            ])
            ->assertRedirect(route('eksportir.traceability.show', $shipment))
            ->assertSessionHas('success');

        $this->assertSame('tiba_di_mill', $shipment->fresh()->status_pengiriman);
        $this->assertNotNull($shipment->fresh()->waktu_tiba_mill);
        $this->assertDatabaseHas('pengiriman_tbs_scan_events', [
            'pengiriman_tbs_id' => $shipment->id,
            'user_id' => $exporter->id,
            'latitude' => '0.5123456',
            'longitude' => '101.4567890',
            'accuracy_m' => '8.50',
        ]);
    }

    public function test_exporter_cannot_receive_before_departure_and_can_verify_only_after_arrival(): void
    {
        $exporter = $this->exporter();
        [$harvest, $shipment] = $this->shipment();

        $this->actingAs($exporter)
            ->get(route('eksportir.scan.qr', $harvest->qr_token))
            ->assertOk()
            ->assertSee('Pengiriman belum dimulai')
            ->assertDontSee(route('eksportir.traceability.receive', $shipment));

        $this->actingAs($exporter)
            ->patch(route('eksportir.traceability.receive', $shipment))
            ->assertRedirect(route('eksportir.traceability.show', $shipment))
            ->assertSessionHas('error');

        $this->assertSame('dipanen', $shipment->fresh()->status_pengiriman);
        $this->assertSame(0, PengirimanTbsScanEvent::count());

        $this->actingAs($exporter)
            ->patch(route('eksportir.traceability.verify', $shipment))
            ->assertRedirect(route('eksportir.traceability.show', $shipment))
            ->assertSessionHas('error');

        $shipment->update(['status_pengiriman' => 'tiba_di_mill']);
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.qr', $harvest->qr_token))
            ->assertOk()
            ->assertSee('Verifikasi Batch');

        $this->actingAs($exporter)
            ->patch(route('eksportir.traceability.verify', $shipment))
            ->assertRedirect(route('eksportir.traceability.show', $shipment))
            ->assertSessionHas('success');

        $this->assertSame('terverifikasi', $shipment->fresh()->status_pengiriman);
        $this->assertSame($exporter->id, $shipment->fresh()->verified_by);
    }

    public function test_exporter_routes_are_restricted_to_the_exporter_role(): void
    {
        $user = User::factory()->create(['role' => 'management']);

        $this->actingAs($user)
            ->get(route('eksportir.scan.form'))
            ->assertForbidden();

        $this->actingAs($user)
            ->get(route('eksportir.traceability.index'))
            ->assertForbidden();
    }

    public function test_invalid_scan_location_does_not_change_the_shipment_state(): void
    {
        $exporter = $this->exporter();
        [, $shipment] = $this->shipment('dalam_perjalanan');

        $this->actingAs($exporter)
            ->from(route('eksportir.traceability.show', $shipment))
            ->patch(route('eksportir.traceability.receive', $shipment), [
                'latitude' => '100',
                'longitude' => '101.4567890',
                'accuracy_m' => '8.5',
            ])
            ->assertSessionHasErrors('latitude');

        $this->assertSame('dalam_perjalanan', $shipment->fresh()->status_pengiriman);
        $this->assertSame(0, PengirimanTbsScanEvent::count());
    }

    public function test_scan_page_renders_camera_photo_fallback_and_manual_token_form(): void
    {
        $exporter = $this->exporter();

        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form'))
            ->assertOk()
            ->assertSee('data-qr-scanner', false)
            ->assertSee('Buka Kamera')
            ->assertSee('Tutup Kamera')
            ->assertSee('Pindai dari Foto')
            ->assertSee('accept="image/*"', false)
            ->assertSee('capture="environment"', false)
            ->assertSee('playsinline', false)
            ->assertSee('muted', false)
            ->assertSee('autoplay', false)
            ->assertSee('Buka Batch')
            ->assertDontSee('BarcodeDetector', false);
    }

    public function test_invalid_manual_token_returns_validation_error(): void
    {
        $exporter = $this->exporter();

        $this->actingAs($exporter)
            ->from(route('eksportir.scan.form'))
            ->get(route('eksportir.scan.form', ['token' => 'https://evil.example/verifikasi-panen/abc']))
            ->assertRedirect(route('eksportir.scan.form'))
            ->assertSessionHasErrors('token');
    }
}
