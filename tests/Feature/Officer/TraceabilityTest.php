<?php

namespace Tests\Feature\Officer;

use App\Models\AssessmentCriterion;
use App\Models\Document;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\PengirimanTbsScanEvent;
use App\Models\Supplier;
use App\Models\User;
use Database\Seeders\PengirimanTbsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class TraceabilityTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    private function pengiriman(array $attributes = []): PengirimanTbs
    {
        $supplier = Supplier::factory()->create([
            'name' => 'Pemasok Traceability',
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Traceability',
            'lokasi' => 'Kampar',
            'latitude' => 0.5,
            'longitude' => 101.4,
            'luas_ha' => 12,
            'status_lahan' => 'SHM',
            'polygon_coordinates' => [[0.5, 101.4], [0.51, 101.4], [0.51, 101.41]],
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'file_path' => 'certificate.pdf',
        ]);

        return PengirimanTbs::create(array_merge([
            'kode_batch' => 'TBS-2026-001',
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => today()->subDay(),
            'berat_tbs_kg' => 1250,
            'status_pengiriman' => 'dipanen',
        ], $attributes));
    }

    public function test_officer_can_search_batches_and_view_end_to_end_details(): void
    {
        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman();
        Document::create([
            'lahan_id' => $pengiriman->lahan_id,
            'type' => 'SHM',
            'status' => 'approved',
        ]);

        $this->actingAs($officer)
            ->get(route('officer.traceability.index', ['search' => 'Kebun Traceability']))
            ->assertOk()
            ->assertSee($pengiriman->kode_batch)
            ->assertSee('Pemasok Traceability');

        $this->actingAs($officer)
            ->get(route('officer.traceability.show', $pengiriman))
            ->assertOk()
            ->assertSee('Lahan Asal')
            ->assertSee('Pemasok Traceability')
            ->assertSee('Dokumen legalitas lahan')
            ->assertSee('Peta asal lahan')
            ->assertSee('leaflet.css')
            ->assertSee('leaflet.js')
            ->assertSee('height:360px');
    }

    public function test_officer_can_download_legal_documents_from_traceability(): void
    {
        Storage::fake('local');
        Storage::disk('local')->put('certificate.pdf', 'certificate');

        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman();
        $document = Document::where('lahan_id', $pengiriman->lahan_id)->firstOrFail();

        $this->actingAs($officer)
            ->get(route('officer.traceability.documents.download', $document))
            ->assertDownload('certificate.pdf');
    }

    public function test_officer_can_record_arrival_and_verification_timestamps(): void
    {
        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman();

        $this->actingAs($officer)
            ->patch(route('officer.traceability.status', $pengiriman), [
                'status_pengiriman' => 'tiba_di_mill',
                'catatan_officer' => 'TBS telah diterima.',
            ])
            ->assertRedirect(route('officer.traceability.show', $pengiriman))
            ->assertSessionHas('success');

        $this->assertNotNull($pengiriman->fresh()->waktu_tiba_mill);
        $this->assertSame('TBS telah diterima.', $pengiriman->fresh()->catatan_officer);

        $this->actingAs($officer)
            ->patch(route('officer.traceability.status', $pengiriman), [
                'status_pengiriman' => 'terverifikasi',
                'catatan_officer' => 'Berat telah diperiksa.',
            ])
            ->assertRedirect();

        $this->assertSame('terverifikasi', $pengiriman->fresh()->status_pengiriman);
        $this->assertSame($officer->id, $pengiriman->fresh()->verified_by);
        $this->assertNotNull($pengiriman->fresh()->waktu_tiba_mill);
    }

    public function test_traceability_timestamps_are_displayed_in_the_application_timezone(): void
    {
        $this->assertSame('Asia/Jakarta', config('app.timezone'));

        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman([
            'status_pengiriman' => 'tiba_di_mill',
            'waktu_berangkat' => Carbon::parse('2026-12-05 10:15:00', 'Asia/Jakarta'),
            'waktu_tiba_mill' => Carbon::parse('2026-12-05 11:30:00', 'Asia/Jakarta'),
        ]);
        $pengiriman->scanEvents()->create([
            'scanned_at' => Carbon::parse('2026-12-05 10:16:00', 'Asia/Jakarta'),
        ]);

        $this->actingAs($officer)
            ->get(route('officer.traceability.show', $pengiriman))
            ->assertOk()
            ->assertSee('05/12/2026 10:15')
            ->assertSee('05/12/2026 11:30')
            ->assertSee('05/12/2026 10:16:00');
    }

    public function test_journey_stepper_tracks_each_shipment_status_and_its_details(): void
    {
        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman();
        $departureTime = Carbon::parse('2026-12-05 10:15:00', 'Asia/Jakarta');
        $arrivalTime = Carbon::parse('2026-12-05 11:30:00', 'Asia/Jakarta');
        $pengiriman->scanEvents()->create([
            'scanned_at' => Carbon::parse('2026-12-05 10:16:00', 'Asia/Jakarta'),
        ]);

        foreach ([
            'dipanen' => [1, 'Belum tiba', 'Belum diverifikasi'],
            'dalam_perjalanan' => [2, 'Scan QR: 05/12/2026 10:16', 'Belum diverifikasi'],
            'tiba_di_mill' => [3, '05/12/2026 11:30', 'Belum diverifikasi'],
            'terverifikasi' => [4, '05/12/2026 11:30', 'Diverifikasi:'],
        ] as $status => [$completedSteps, $expectedDetail, $verificationDetail]) {
            $pengiriman->update([
                'status_pengiriman' => $status,
                'waktu_berangkat' => in_array($status, ['dalam_perjalanan', 'tiba_di_mill', 'terverifikasi'], true)
                    ? $departureTime
                    : null,
                'waktu_tiba_mill' => in_array($status, ['tiba_di_mill', 'terverifikasi'], true)
                    ? $arrivalTime
                    : null,
                'verified_by' => $status === 'terverifikasi' ? $officer->id : null,
            ]);

            $response = $this->actingAs($officer)
                ->get(route('officer.traceability.show', $pengiriman))
                ->assertOk()
                ->assertSee('Dipanen')
                ->assertSee('Dalam Perjalanan')
                ->assertSee('Tiba di Mill')
                ->assertSee('Terverifikasi')
                ->assertSee('Lahan Asal: Kebun Traceability')
                ->assertSee('Pemasok: Pemasok Traceability')
                ->assertSee($expectedDetail)
                ->assertSee($verificationDetail);

            $this->assertSame(
                $completedSteps,
                substr_count($response->getContent(), 'class="trace-step done"')
            );
        }
    }

    public function test_traceability_score_uses_active_criteria_weights_and_current_shipment_stage(): void
    {
        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman();
        AssessmentCriterion::create([
            'category' => 'traceability',
            'name' => 'Catatan asal',
            'weight' => 60,
            'is_active' => true,
        ]);
        AssessmentCriterion::create([
            'category' => 'traceability',
            'name' => 'Verifikasi mill',
            'weight' => 40,
            'is_active' => true,
        ]);

        $this->actingAs($officer)
            ->get(route('officer.traceability.show', $pengiriman))
            ->assertOk()
            ->assertSee('25,00%')
            ->assertSee('Catatan asal');

        foreach ([
            'dalam_perjalanan' => '50,00%',
            'tiba_di_mill' => '75,00%',
            'terverifikasi' => '100,00%',
        ] as $status => $expectedScore) {
            $pengiriman->update(['status_pengiriman' => $status]);
            $this->actingAs($officer)
                ->get(route('officer.traceability.show', $pengiriman))
                ->assertOk()
                ->assertSee($expectedScore);
        }
    }

    public function test_supplier_without_approved_legal_documents_cannot_update_traceability(): void
    {
        $officer = $this->userWithRole('sustainability_officer');
        $pengiriman = $this->pengiriman();
        $pengiriman->lahan->documents()->create([
            'type' => 'NIB',
            'status' => 'pending',
        ]);

        $this->actingAs($officer)
            ->patch(route('officer.traceability.status', $pengiriman), [
                'status_pengiriman' => 'dalam_perjalanan',
            ])
            ->assertRedirect(route('officer.traceability.show', $pengiriman))
            ->assertSessionHas('error');

        $this->assertSame('dipanen', $pengiriman->fresh()->status_pengiriman);
    }

    public function test_non_officer_cannot_access_or_update_traceability(): void
    {
        $management = $this->userWithRole('management');
        $pengiriman = $this->pengiriman();

        $this->actingAs($management)
            ->get(route('officer.traceability.index'))
            ->assertForbidden();

        $this->actingAs($management)
            ->patch(route('officer.traceability.status', $pengiriman), [
                'status_pengiriman' => 'terverifikasi',
            ])
            ->assertForbidden();
    }

    public function test_seeder_creates_six_idempotent_batches_from_existing_lands(): void
    {
        $this->pengiriman();

        app(PengirimanTbsSeeder::class)->run();
        app(PengirimanTbsSeeder::class)->run();

        $this->assertDatabaseCount('pengiriman_tbs', 6);
        $this->assertDatabaseHas('pengiriman_tbs', [
            'kode_batch' => sprintf('TBS-%d-001', now()->year),
            'lahan_id' => Lahan::query()->value('id'),
            'supplier_id' => Supplier::query()->value('id'),
        ]);
        $this->assertDatabaseHas('pengiriman_tbs', ['status_pengiriman' => 'dipanen']);
        $this->assertDatabaseHas('pengiriman_tbs', ['status_pengiriman' => 'dalam_perjalanan']);
        $this->assertDatabaseHas('pengiriman_tbs', ['status_pengiriman' => 'tiba_di_mill']);
        $this->assertDatabaseHas('pengiriman_tbs', ['status_pengiriman' => 'terverifikasi']);
    }
}
