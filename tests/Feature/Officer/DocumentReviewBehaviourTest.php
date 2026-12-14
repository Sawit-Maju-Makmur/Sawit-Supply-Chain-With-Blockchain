<?php

namespace Tests\Feature\Officer;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\DocumentApproved;
use App\Notifications\DocumentRejected;
use App\Notifications\SupplierStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class DocumentReviewBehaviourTest extends TestCase
{
    use RefreshDatabase;

    private function officer(): User
    {
        return User::factory()->create(['role' => 'sustainability_officer']);
    }

    private function pemasok(): User
    {
        return User::factory()->create(['role' => 'pemasok']);
    }

    public function test_non_pending_document_cannot_be_reviewed(): void
    {
        Notification::fake();

        $officer = $this->officer();
        $pemasok = $this->pemasok();
        $supplier = Supplier::factory()->create([
            'user_id' => $pemasok->id,
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->approved()->create([
            'lahan_id' => $lahan->id,
            'type' => 'ISPO',
            'review_notes' => 'Sudah disetujui sebelumnya.',
        ]);

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'rejected',
                'review_notes' => 'Mencoba menolak dokumen yang sudah disetujui.',
            ])
            ->assertRedirect()
            ->assertSessionHas('error', 'Hanya dokumen yang masih menunggu yang dapat diputuskan.');

        $document->refresh();
        $this->assertSame('approved', $document->status);
        $this->assertSame('Sudah disetujui sebelumnya.', $document->review_notes);
        $this->assertSame(Supplier::STATUS_ACTIVE, $supplier->fresh()->status);
        $this->assertDatabaseCount('supplier_status_logs', 0);
        Notification::assertNothingSent();
    }

    public function test_rejecting_document_for_active_supplier_creates_single_status_log_and_sends_notifications(): void
    {
        Notification::fake();

        $officer = $this->officer();
        $pemasok = $this->pemasok();
        $supplier = Supplier::factory()->create([
            'user_id' => $pemasok->id,
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status' => 'pending',
            'type' => 'RSPO',
        ]);

        $notes = 'Sertifikat tidak valid.';
        $expectedReason = 'Dokumen RSPO ditolak: '.$notes;

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'rejected',
                'review_notes' => $notes,
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen legalitas ditolak dan status pemasok aktif dinonaktifkan.');

        $document->refresh();
        $this->assertSame('rejected', $document->status);
        $this->assertSame($officer->id, $document->reviewed_by);
        $this->assertNotNull($document->reviewed_at);
        $this->assertSame($notes, $document->review_notes);

        $supplier->refresh();
        $this->assertSame(Supplier::STATUS_INACTIVE, $supplier->status);
        $this->assertSame($expectedReason, $supplier->deactivation_reason);
        $this->assertNotNull($supplier->deactivated_at);

        $this->assertDatabaseCount('supplier_status_logs', 1);
        $this->assertDatabaseHas('supplier_status_logs', [
            'supplier_id' => $supplier->id,
            'user_id' => $officer->id,
            'from_status' => Supplier::STATUS_ACTIVE,
            'to_status' => Supplier::STATUS_INACTIVE,
            'reason' => $expectedReason,
        ]);

        Notification::assertSentTo($pemasok, DocumentRejected::class);
        Notification::assertSentTo(
            $pemasok,
            SupplierStatusChanged::class,
            fn (SupplierStatusChanged $notif): bool => $notif->fromStatus === Supplier::STATUS_ACTIVE
                && $notif->toStatus === Supplier::STATUS_INACTIVE
                && $notif->reason === $expectedReason
        );
    }

    public function test_rejecting_document_for_draft_supplier_does_not_deactivate_or_create_status_log_or_notify_status_change(): void
    {
        Notification::fake();

        $officer = $this->officer();
        $pemasok = $this->pemasok();
        $supplier = Supplier::factory()->draft()->create([
            'user_id' => $pemasok->id,
        ]);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status' => 'pending',
            'type' => 'ISPO',
        ]);

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'rejected',
                'review_notes' => 'Berkas belum lengkap.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen legalitas ditolak dan status pemasok aktif dinonaktifkan.');

        $this->assertSame('rejected', $document->fresh()->status);
        $this->assertSame(Supplier::STATUS_DRAFT, $supplier->fresh()->status);
        $this->assertNull($supplier->fresh()->deactivation_reason);
        $this->assertDatabaseCount('supplier_status_logs', 0);

        Notification::assertSentTo($pemasok, DocumentRejected::class);
        Notification::assertNotSentTo($pemasok, SupplierStatusChanged::class);
    }

    public function test_rejecting_document_for_already_inactive_supplier_does_not_create_status_log_or_notify_status_change(): void
    {
        Notification::fake();

        $officer = $this->officer();
        $pemasok = $this->pemasok();
        $supplier = Supplier::factory()->inactive()->create([
            'user_id' => $pemasok->id,
            'deactivation_reason' => 'Alasan sebelumnya.',
        ]);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status' => 'pending',
            'type' => 'ISCC',
        ]);

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'rejected',
                'review_notes' => 'Tanda tangan tidak terbaca.',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen legalitas ditolak dan status pemasok aktif dinonaktifkan.');

        $this->assertSame('rejected', $document->fresh()->status);
        $this->assertSame(Supplier::STATUS_INACTIVE, $supplier->fresh()->status);
        $this->assertSame('Alasan sebelumnya.', $supplier->fresh()->deactivation_reason);
        $this->assertDatabaseCount('supplier_status_logs', 0);

        Notification::assertSentTo($pemasok, DocumentRejected::class);
        Notification::assertNotSentTo($pemasok, SupplierStatusChanged::class);
    }

    public function test_rejection_requires_review_notes_with_exact_validation_message(): void
    {
        $officer = $this->officer();
        $document = Document::factory()->create(['status' => 'pending']);

        $response = $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'rejected',
            ]);

        $response->assertSessionHasErrors([
            'review_notes' => 'Alasan wajib diisi saat dokumen ditolak.',
        ]);
        $this->assertSame('pending', $document->fresh()->status);
    }

    public function test_approving_document_returns_exact_success_message_and_notifies_without_status_change(): void
    {
        Notification::fake();
        Storage::fake('local');

        $officer = $this->officer();
        $pemasok = $this->pemasok();
        $supplier = Supplier::factory()->create([
            'user_id' => $pemasok->id,
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $path = 'legal-documents/'.$supplier->id.'/sertifikat.pdf';
        Storage::disk('local')->put($path, 'pdf-content');

        $document = Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status' => 'pending',
            'file_path' => $path,
            'expires_at' => today()->addMonth(),
        ]);

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'approved',
            ])
            ->assertRedirect()
            ->assertSessionHas('success', 'Dokumen legalitas disetujui.');

        $document->refresh();
        $this->assertSame('approved', $document->status);
        $this->assertNull($document->review_notes);
        $this->assertDatabaseCount('supplier_status_logs', 0);

        Notification::assertSentTo($pemasok, DocumentApproved::class);
        Notification::assertNotSentTo($pemasok, SupplierStatusChanged::class);
    }
}
