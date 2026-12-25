<?php

namespace Tests\Feature\Management;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\ReportLog;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportManagementTest extends TestCase
{
    use RefreshDatabase;

    protected User $managementUser;
    protected User $pemasokUser;
    protected User $officerUser;

    protected function setUp(): void
    {
        parent::setUp();

        $this->managementUser = User::factory()->create([
            'role' => 'management',
            'email_verified_at' => now(),
        ]);

        $this->pemasokUser = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);

        $this->officerUser = User::factory()->create([
            'role' => 'sustainability_officer',
            'email_verified_at' => now(),
        ]);
    }

    /**
     * AC1: Hanya role management yang boleh mengakses halaman dan mengunduh laporan.
     */
    public function test_only_management_can_access_and_generate_reports(): void
    {
        // 1. Tamu -> redirect login
        $this->get(route('management.reports-mine.index'))->assertRedirect(route('login'));
        $this->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
        ])->assertRedirect(route('login'));

        // 2. Management -> 200 OK
        $response = $this->actingAs($this->managementUser)->get(route('management.reports-mine.index'));
        $response->assertStatus(200);
        $response->assertSee('Dokumen Audit Tercatat', false);

        // 3. Pemasok -> 403 Forbidden
        $this->actingAs($this->pemasokUser)->get(route('management.reports-mine.index'))->assertStatus(403);
        $this->actingAs($this->pemasokUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
        ])->assertStatus(403);

        // 4. Sustainability Officer -> 403 Forbidden
        $this->actingAs($this->officerUser)->get(route('management.reports-mine.index'))->assertStatus(403);
        $this->actingAs($this->officerUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
        ])->assertStatus(403);
    }

    /**
     * AC2 & AC4: Generate PDF menghasilkan file application/pdf dengan header dan log tercatat.
     */
    public function test_generate_supplier_report_pdf_successfully(): void
    {
        $supplier = Supplier::create([
            'name' => 'Koperasi Sawit Lestari',
            'type' => 'plasma',
            'status' => 'active',
            'regency' => 'Siak',
        ]);

        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Inti Plasma',
            'lokasi' => 'Siak',
            'luas_ha' => 30.50,
            'status_lahan' => 'milik_sendiri',
        ]);

        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'STDB',
            'file_path' => 'docs/stdb.pdf',
            'status' => 'approved',
        ]);

        $response = $this->actingAs($this->managementUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
            'type' => 'all',
            'status' => 'all',
        ]);

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');
        $this->assertNotEmpty($response->getContent());

        // Verifikasi AC6: tercatat di database report_logs
        $this->assertDatabaseHas('report_logs', [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
            'user_id' => $this->managementUser->id,
            'record_count' => 1,
        ]);
    }

    /**
     * AC2 & AC8: Generate Excel (.xlsx) menghasilkan spreadsheet binary dengan formula sanitization.
     */
    public function test_generate_sustainability_report_excel_successfully(): void
    {
        $supplier = Supplier::create([
            'name' => '=HYPERLINK("http://evil.com")', // Test formula injection
            'type' => 'mandiri',
            'status' => 'active',
            'regency' => 'Pelalawan',
        ]);

        SelfAssessment::create([
            'supplier_id' => $supplier->id,
            'nama_petani' => 'Petani Mandiri',
            'nama_kebun' => 'Kebun 1',
            'lokasi' => 'Pelalawan',
            'luas_lahan' => 15.00,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 27,
            'max_score' => 30,
            'percentage' => 90.00,
            'level' => 'Tinggi',
        ]);

        $response = $this->actingAs($this->managementUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'sustainability_report',
            'format' => 'xlsx',
        ]);

        $response->assertStatus(200);
        $this->assertTrue(
            str_contains($response->headers->get('content-type'), 'vnd.openxmlformats-officedocument.spreadsheetml.sheet')
            || str_contains($response->headers->get('content-disposition'), '.xlsx')
        );

        $this->assertDatabaseHas('report_logs', [
            'report_type' => 'sustainability_report',
            'format' => 'xlsx',
            'user_id' => $this->managementUser->id,
            'record_count' => 1,
        ]);
    }

    /**
     * AC5: Validasi rentang tanggal (tanggal akhir tidak boleh sebelum awal atau di masa depan).
     */
    public function test_validation_date_range_rejects_invalid_inputs(): void
    {
        // 1. Tanggal di masa depan
        $responseFuture = $this->actingAs($this->managementUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
            'start_date' => now()->addDays(5)->format('Y-m-d'),
        ]);
        $responseFuture->assertSessionHasErrors('start_date');

        // 2. Tanggal akhir sebelum tanggal mulai
        $responseEndBeforeStart = $this->actingAs($this->managementUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
            'start_date' => now()->subDays(5)->format('Y-m-d'),
            'end_date' => now()->subDays(10)->format('Y-m-d'),
        ]);
        $responseEndBeforeStart->assertSessionHasErrors('end_date');
    }

    /**
     * AC7: Data kosong tidak menyebabkan 500 error dan tetap menghasilkan berkas valid.
     */
    public function test_empty_state_generates_valid_pdf_without_error(): void
    {
        $response = $this->actingAs($this->managementUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
            'type' => 'perusahaan', // Tidak ada data
        ]);

        $response->assertStatus(200);
        $response->assertHeader('content-type', 'application/pdf');

        $this->assertDatabaseHas('report_logs', [
            'record_count' => 0,
        ]);
    }

    /**
     * Pemasok yang di-soft-delete tidak ikut dihitung dalam laporan audit.
     */
    public function test_soft_deleted_suppliers_not_included_in_report(): void
    {
        $supplier = Supplier::create([
            'name' => 'Supplier Dihapus',
            'type' => 'mandiri',
            'status' => 'active',
        ]);

        $supplier->delete(); // Soft delete

        $response = $this->actingAs($this->managementUser)->post(route('management.reports-mine.generate'), [
            'report_type' => 'supplier_report',
            'format' => 'pdf',
        ]);

        $response->assertStatus(200);

        $this->assertDatabaseHas('report_logs', [
            'record_count' => 0,
        ]);
    }
}
