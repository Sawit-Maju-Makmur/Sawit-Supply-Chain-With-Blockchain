<?php

namespace Tests\Feature\Exporter;

use App\Models\BatchIssue;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BatchIssueReportTest extends TestCase
{
    use RefreshDatabase;

    private function exporter(): User
    {
        return User::factory()->create(['role' => 'eksportir_importir']);
    }

    private function batch(string $status = 'dalam_perjalanan'): array
    {
        $supplierUser = User::factory()->create(['role' => 'pemasok']);
        $supplier = Supplier::factory()->create(['user_id' => $supplierUser->id]);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 500,
            'tanggal_panen' => today(),
        ]);
        $shipment = $harvest->pengirimanTbs()->create([
            'kode_batch' => 'TBS-ISSUE-'.strtoupper(str()->random(8)),
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => today(),
            'berat_tbs_kg' => 500,
            'status_pengiriman' => $status,
        ]);

        return [$supplierUser, $supplier, $shipment];
    }

    private function reportData(array $overrides = []): array
    {
        return array_merge([
            'category' => 'kualitas_buah',
            'severity' => 'sedang',
            'title' => 'Kualitas buah perlu diperiksa',
            'description' => 'Sebagian buah terlihat memar saat pemeriksaan.',
        ], $overrides);
    }

    public function test_exporter_can_report_issues_on_batches_in_transit_or_arrived_and_supplier_is_notified(): void
    {
        foreach (['dalam_perjalanan', 'tiba_di_mill'] as $status) {
            [$supplierUser, $supplier, $shipment] = $this->batch($status);
            $exporter = $this->exporter();

            $this->actingAs($exporter)
                ->post(route('eksportir.traceability.issues.store', $shipment), $this->reportData())
                ->assertRedirect(route('eksportir.traceability.show', $shipment))
                ->assertSessionHas('success', 'Laporan masalah batch berhasil dikirim ke pemasok.');

            $issue = BatchIssue::query()->where('pengiriman_tbs_id', $shipment->id)->firstOrFail();
            $this->assertSame($supplier->id, $issue->supplier_id);
            $this->assertSame($exporter->id, $issue->reported_by);
            $this->assertSame('open', $issue->status);
            $this->assertNotEmpty($issue->blockchain_tx);
            $this->assertSame('confirmed', $issue->blockchain_status);
            $this->assertNotNull($issue->blockchain_confirmed_at);

            $notification = DB::table('notifications')
                ->where('notifiable_id', $supplierUser->id)
                ->latest('created_at')
                ->first();
            $this->assertNotNull($notification);
            $this->assertSame('batch_issue_reported', json_decode($notification->data, true)['type']);
        }
    }

    public function test_issue_validation_rejects_missing_fields_invalid_category_and_short_description(): void
    {
        $exporter = $this->exporter();
        [, , $shipment] = $this->batch();

        $this->actingAs($exporter)
            ->from(route('eksportir.traceability.show', $shipment))
            ->post(route('eksportir.traceability.issues.store', $shipment), [])
            ->assertSessionHasErrors(['category', 'severity', 'title', 'description']);

        $this->actingAs($exporter)
            ->from(route('eksportir.traceability.show', $shipment))
            ->post(route('eksportir.traceability.issues.store', $shipment), $this->reportData([
                'category' => 'rusak',
                'description' => 'pendek',
            ]))
            ->assertSessionHasErrors(['category', 'description']);
    }

    public function test_dipanen_batches_and_duplicate_open_issues_are_rejected(): void
    {
        $exporter = $this->exporter();
        [, , $unstarted] = $this->batch('dipanen');

        $this->actingAs($exporter)
            ->post(route('eksportir.traceability.issues.store', $unstarted), $this->reportData())
            ->assertRedirect(route('eksportir.traceability.show', $unstarted))
            ->assertSessionHas('error');
        $this->assertDatabaseCount('batch_issues', 0);

        [, , $shipment] = $this->batch();
        $this->actingAs($exporter)
            ->post(route('eksportir.traceability.issues.store', $shipment), $this->reportData())
            ->assertSessionHas('success');
        $this->actingAs($exporter)
            ->post(route('eksportir.traceability.issues.store', $shipment), $this->reportData())
            ->assertSessionHas('error');
        $this->assertDatabaseCount('batch_issues', 1);
    }

    public function test_only_exporters_can_submit_batch_issues(): void
    {
        [, , $shipment] = $this->batch();

        $this->post(route('eksportir.traceability.issues.store', $shipment), $this->reportData())
            ->assertRedirect(route('login'));

        foreach (['pemasok', 'management'] as $role) {
            $user = User::factory()->create(['role' => $role]);
            $this->actingAs($user)
                ->post(route('eksportir.traceability.issues.store', $shipment), $this->reportData())
                ->assertForbidden();
        }
    }

    public function test_exporter_batch_detail_displays_report_form_and_issue_history(): void
    {
        $exporter = $this->exporter();
        [, $supplier, $shipment] = $this->batch('terverifikasi');
        $issue = BatchIssue::factory()->create([
            'pengiriman_tbs_id' => $shipment->id,
            'supplier_id' => $supplier->id,
            'reported_by' => $exporter->id,
            'title' => 'Memar pada buah',
            'description' => 'Ada beberapa buah yang memar.',
        ]);

        $this->actingAs($exporter)
            ->get(route('eksportir.traceability.show', $shipment))
            ->assertOk()
            ->assertSee('Laporkan Masalah Batch')
            ->assertSee('Riwayat Laporan Masalah')
            ->assertSee($issue->title);
    }
}
