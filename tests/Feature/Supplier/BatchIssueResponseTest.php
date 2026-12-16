<?php

namespace Tests\Feature\Supplier;

use App\Models\BatchIssue;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class BatchIssueResponseTest extends TestCase
{
    use RefreshDatabase;

    private function issueFor(User $supplierUser, string $title = 'Masalah pada batch'): BatchIssue
    {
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
            'kode_batch' => 'TBS-SUPPLIER-'.strtoupper(str()->random(8)),
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => today(),
            'berat_tbs_kg' => 500,
            'status_pengiriman' => 'dalam_perjalanan',
        ]);

        return BatchIssue::factory()->create([
            'pengiriman_tbs_id' => $shipment->id,
            'supplier_id' => $supplier->id,
            'reported_by' => User::factory()->create(['role' => 'eksportir_importir'])->id,
            'title' => $title,
        ]);
    }

    public function test_supplier_can_only_see_own_issues_and_cannot_open_another_suppliers_issue(): void
    {
        $owner = User::factory()->create(['role' => 'pemasok']);
        $other = User::factory()->create(['role' => 'pemasok']);
        $ownIssue = $this->issueFor($owner, 'Laporan milik saya');
        $otherIssue = $this->issueFor($other, 'Laporan rahasia pemasok lain');

        $this->actingAs($owner)
            ->get(route('pemasok.issues.index'))
            ->assertOk()
            ->assertSee('Laporan milik saya')
            ->assertDontSee('Laporan rahasia pemasok lain');

        $this->actingAs($owner)
            ->get(route('pemasok.issues.show', $otherIssue))
            ->assertNotFound();

        $this->actingAs($owner)
            ->patch(route('pemasok.issues.respond', $otherIssue), [
                'supplier_response' => 'Kami akan segera melakukan pemeriksaan.',
                'status' => 'diakui',
            ])
            ->assertNotFound();

        $this->assertDatabaseHas('batch_issues', [
            'id' => $ownIssue->id,
            'status' => 'open',
        ]);
    }

    public function test_supplier_can_respond_and_reporter_receives_a_database_notification(): void
    {
        $supplierUser = User::factory()->create(['role' => 'pemasok']);
        $issue = $this->issueFor($supplierUser);
        $reporterId = $issue->reported_by;

        $this->actingAs($supplierUser)
            ->patch(route('pemasok.issues.respond', $issue), [
                'supplier_response' => 'Kami mengakui masalah dan sedang menindaklanjuti.',
                'status' => 'diakui',
            ])
            ->assertRedirect(route('pemasok.issues.show', $issue))
            ->assertSessionHas('success');

        $this->assertSame('diakui', $issue->fresh()->status);
        $this->assertNotNull($issue->fresh()->responded_at);
        $notification = DB::table('notifications')
            ->where('notifiable_id', $reporterId)
            ->first();
        $this->assertNotNull($notification);
        $this->assertSame('batch_issue_responded', json_decode($notification->data, true)['type']);

        $this->actingAs($supplierUser)
            ->patch(route('pemasok.issues.respond', $issue), [
                'supplier_response' => 'Tindak lanjut sudah selesai dan diperiksa.',
                'status' => 'ditindaklanjuti',
            ])
            ->assertSessionHas('success');
        $this->assertSame('ditindaklanjuti', $issue->fresh()->status);
    }

    public function test_supplier_response_requires_a_valid_message_and_status(): void
    {
        $supplierUser = User::factory()->create(['role' => 'pemasok']);
        $issue = $this->issueFor($supplierUser);

        $this->actingAs($supplierUser)
            ->from(route('pemasok.issues.show', $issue))
            ->patch(route('pemasok.issues.respond', $issue), [
                'supplier_response' => 'singkat',
                'status' => 'open',
            ])
            ->assertSessionHasErrors(['supplier_response', 'status']);
    }
}
