<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use App\Notifications\DocumentExpired;
use App\Notifications\DocumentExpiringSoon;
use App\Notifications\DocumentRejected;
use App\Notifications\DocumentApproved;
use App\Notifications\SupplierStatusChanged;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NotificationTest extends TestCase
{
    use RefreshDatabase;

    private function pemasokUser(): User
    {
        return User::factory()->create(['role' => 'pemasok']);
    }

    private function officerUser(): User
    {
        return User::factory()->create(['role' => 'sustainability_officer']);
    }

    // ── AC1: Notifikasi dokumen ditolak ──────────────────────────────────────

    public function test_document_rejected_notification_is_sent_when_officer_rejects_document(): void
    {
        Notification::fake();

        $officer  = $this->officerUser();
        $pemasok  = $this->pemasokUser();
        $supplier = Supplier::factory()->create(['user_id' => $pemasok->id, 'status' => 'active']);
        $lahan    = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status'   => 'pending',
            'type'     => 'RSPO',
        ]);

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status'       => 'rejected',
                'review_notes' => 'Dokumen tidak lengkap.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($pemasok, DocumentRejected::class, function ($notif) use ($document) {
            return $notif->document->is($document);
        });
    }

    public function test_document_rejected_notification_contains_correct_data(): void
    {
        $pemasok  = $this->pemasokUser();
        $supplier = Supplier::factory()->create(['user_id' => $pemasok->id]);
        $lahan    = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id'     => $lahan->id,
            'type'         => 'ISPO',
            'review_notes' => 'Dokumen buram.',
            'status'       => 'rejected',
        ]);

        $notification = new DocumentRejected($document);
        $data = $notification->toArray($pemasok);

        $this->assertEquals('document_rejected', $data['type']);
        $this->assertStringContainsString('ISPO', $data['message']);
        $this->assertArrayHasKey('url', $data);
    }

    public function test_document_approved_notification_is_sent_when_officer_approves_document(): void
    {
        Notification::fake();

        $officer = $this->officerUser();
        $pemasok = $this->pemasokUser();
        $supplier = Supplier::factory()->create(['user_id' => $pemasok->id, 'status' => 'active']);
        $lahan = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status' => 'pending',
            'type' => 'ISPO',
            'file_path' => 'legal-documents/test.pdf',
            'expires_at' => now()->addYear(),
        ]);

        Storage::fake('local');
        Storage::disk('local')->put($document->file_path, 'test');

        $this->actingAs($officer)
            ->patch(route('officer.documents.review', $document), [
                'status' => 'approved',
                'review_notes' => 'Dokumen lengkap.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($pemasok, DocumentApproved::class);
    }

    // ── AC2: Notifikasi dokumen kedaluwarsa ──────────────────────────────────

    public function test_document_expired_notification_contains_correct_data(): void
    {
        $pemasok  = $this->pemasokUser();
        $supplier = Supplier::factory()->create(['user_id' => $pemasok->id]);
        $lahan    = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id'   => $lahan->id,
            'type'       => 'ISPO',
            'expires_at' => now()->subDays(2),
            'status'     => 'approved',
        ]);

        $notification = new DocumentExpired($document);
        $data = $notification->toArray($pemasok);

        $this->assertEquals('document_expired', $data['type']);
        $this->assertStringContainsString('kedaluwarsa', $data['message']);
        $this->assertEquals($document->id, $data['document_id']);
    }

    // ── AC3: Notifikasi dokumen akan segera kedaluwarsa ──────────────────────

    public function test_document_expiring_soon_notification_contains_days_left(): void
    {
        $pemasok  = $this->pemasokUser();
        $supplier = Supplier::factory()->create(['user_id' => $pemasok->id]);
        $lahan    = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        $document = Document::factory()->create([
            'lahan_id'   => $lahan->id,
            'type'       => 'RSPO',
            'expires_at' => now()->addDays(5),
            'status'     => 'approved',
        ]);

        $notification = new DocumentExpiringSoon($document, 5);
        $data = $notification->toArray($pemasok);

        $this->assertEquals('document_expiring_soon', $data['type']);
        $this->assertEquals(5, $data['days_left']);
        $this->assertStringContainsString('5', $data['message']);
    }

    // ── AC4: Notifikasi perubahan status supplier ─────────────────────────────

    public function test_supplier_status_changed_notification_contains_correct_data(): void
    {
        $pemasok = $this->pemasokUser();
        $notification = new SupplierStatusChanged('active', 'inactive', 'Dokumen ditolak.');
        $data = $notification->toArray($pemasok);

        $this->assertEquals('supplier_status_changed', $data['type']);
        $this->assertStringContainsString('Aktif', $data['message']);
        $this->assertStringContainsString('Nonaktif', $data['message']);
        $this->assertEquals('Dokumen ditolak.', $data['reason']);
    }

    public function test_supplier_status_changed_notification_sent_when_management_deactivates(): void
    {
        Notification::fake();

        $manager  = User::factory()->create(['role' => 'management']);
        $pemasok  = $this->pemasokUser();
        $supplier = Supplier::factory()->create(['user_id' => $pemasok->id, 'status' => 'active']);
        $lahan    = Lahan::factory()->create(['supplier_id' => $supplier->id]);
        Document::factory()->create([
            'lahan_id' => $lahan->id,
            'status'   => 'approved',
            'expires_at' => now()->addYear(),
        ]);

        $this->actingAs($manager)
            ->patch(route('management.suppliers.status', $supplier), [
                'status' => 'inactive',
                'reason' => 'Pelanggaran kebijakan.',
            ])
            ->assertRedirect();

        Notification::assertSentTo($pemasok, SupplierStatusChanged::class);
    }

    // ── AC5: Halaman notifikasi dapat diakses user yang login ─────────────────

    public function test_authenticated_user_can_view_notifications_page(): void
    {
        $user = $this->pemasokUser();

        $this->actingAs($user)
            ->get(route('notifications.index'))
            ->assertOk()
            ->assertViewIs('notifications.index');
    }

    public function test_guest_cannot_view_notifications_page(): void
    {
        $this->get(route('notifications.index'))
            ->assertRedirect(route('login'));
    }

    // ── AC6: Tandai sebagai dibaca ────────────────────────────────────────────

    public function test_user_can_mark_all_notifications_as_read(): void
    {
        $user = $this->pemasokUser();
        $user->notify(new SupplierStatusChanged('draft', 'active'));
        $user->notify(new SupplierStatusChanged('active', 'inactive', 'Alasan'));

        $this->assertSame(2, $user->unreadNotifications()->count());

        $this->actingAs($user)
            ->post(route('notifications.read-all'))
            ->assertRedirect();

        $this->assertSame(0, $user->fresh()->unreadNotifications()->count());
    }

    public function test_user_can_delete_a_notification(): void
    {
        $user = $this->pemasokUser();
        $user->notify(new SupplierStatusChanged('draft', 'active'));

        $notifId = $user->notifications()->first()->id;

        $this->actingAs($user)
            ->delete(route('notifications.destroy', $notifId))
            ->assertRedirect();

        $this->assertDatabaseMissing('notifications', ['id' => $notifId]);
    }
}
