<?php

namespace Tests\Feature;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\SupplierStatusLog;
use App\Models\User;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditReportTest extends TestCase
{
    use RefreshDatabase;

    private function userWithRole(string $role): User
    {
        return User::factory()->create(['role' => $role]);
    }

    public function test_report_routes_require_a_verified_management_or_officer_role(): void
    {
        $this->get(route('management.reports.index'))
            ->assertRedirect(route('login'));

        $this->actingAs(User::factory()->unverified()->create(['role' => 'management']))
            ->get(route('management.reports.index'))
            ->assertRedirect(route('verification.notice'));

        $this->actingAs($this->userWithRole('pemasok'))
            ->get(route('management.reports.index'))
            ->assertForbidden();

        $this->actingAs($this->userWithRole('sustainability_officer'))
            ->get(route('management.reports.index'))
            ->assertOk();
    }

    public function test_reports_use_supplier_assessment_shipment_document_and_status_log_relations(): void
    {
        $manager = User::factory()->create(['role' => 'management', 'name' => 'Manager Audit']);
        $supplier = Supplier::factory()->create([
            'name' => 'Pemasok Audit',
            'type' => 'mandiri',
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Audit',
            'lokasi' => 'Kampar',
            'luas_ha' => 12.5,
            'status_lahan' => 'SHM',
            'no_dokumen' => 'DOC-AUDIT-17',
        ]);

        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'file_path' => 'documents/audit.pdf',
            'status' => 'approved',
            'expires_at' => today()->addDays(30),
        ]);

        SelfAssessment::create([
            'supplier_id' => $supplier->id,
            'user_id' => $manager->id,
            'nama_petani' => 'Petani Audit',
            'nama_kebun' => 'Kebun Audit',
            'lokasi' => 'Kampar',
            'luas_lahan' => 12.5,
            'answers' => [],
            'total_score' => 34,
            'max_score' => 40,
            'percentage' => 85,
            'level' => 'Tinggi',
        ]);

        SupplierStatusLog::create([
            'supplier_id' => $supplier->id,
            'user_id' => $manager->id,
            'from_status' => 'draft',
            'to_status' => 'active',
            'reason' => 'Dokumen lengkap',
        ]);

        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'kode_panen' => 'HRV-AUDIT-17',
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 1200,
            'tanggal_panen' => today(),
            'tx_hash' => '0x-audit-hash',
            'blockchain_status' => 'confirmed',
        ]);

        PengirimanTbs::create([
            'kode_batch' => 'TBS-AUDIT-17',
            'harvest_id' => $harvest->id,
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => today(),
            'berat_tbs_kg' => 1200,
            'status_pengiriman' => 'terverifikasi',
        ]);

        $this->actingAs($manager)
            ->get(route('management.reports.index'))
            ->assertOk()
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics === [
                'total_suppliers' => 1,
                'green_percent' => 100,
                'full_trace' => 1,
                'expiring_documents' => 1,
            ]);

        $this->get(route('management.reports.preview', ['report' => 'suppliers']))
            ->assertOk()
            ->assertSee('Pemasok Audit')
            ->assertSee('Manager Audit');

        $this->get(route('management.reports.preview', ['report' => 'sustainability']))
            ->assertOk()
            ->assertSee('Tinggi')
            ->assertSee('Hijau');

        $this->get(route('management.reports.preview', ['report' => 'traceability']))
            ->assertOk()
            ->assertSee('TBS-AUDIT-17')
            ->assertSee('0x-audit-hash')
            ->assertSee('Valid');

        $this->get(route('management.reports.preview', ['report' => 'expiry']))
            ->assertOk()
            ->assertSee('DOC-AUDIT-17')
            ->assertSee('Segera berakhir');

        $this->get(route('management.reports.print', ['report' => 'suppliers']))
            ->assertOk()
            ->assertSee('Cetak laporan');

        $pdfResponse = $this->get(route('management.reports.pdf', ['report' => 'suppliers']));
        if (class_exists(Pdf::class)) {
            $pdfResponse->assertOk();
        } else {
            $pdfResponse->assertRedirect();
            $this->assertStringContainsString('/management/reports/suppliers/print', $pdfResponse->headers->get('Location'));
        }
    }

    public function test_type_and_date_filters_are_applied_to_model_queries(): void
    {
        $manager = $this->userWithRole('management');
        Supplier::factory()->create([
            'name' => 'Pemasok Mandiri',
            'type' => 'mandiri',
            'created_at' => now()->subDays(3),
        ]);
        Supplier::factory()->create([
            'name' => 'Pemasok Plasma',
            'type' => 'plasma',
            'created_at' => now()->subDays(3),
        ]);

        $this->actingAs($manager)
            ->get(route('management.reports.index', [
                'supplier_type' => 'mandiri',
                'date_from' => today()->subDay()->toDateString(),
            ]))
            ->assertOk()
            ->assertViewHas('reportData', fn (array $data): bool => $data['suppliers'] === []
                && $data['sustainability'] === []
                && $data['traceability'] === []
                && $data['expiry'] === []);
    }

    public function test_expiry_report_excludes_superseded_documents(): void
    {
        $manager = $this->userWithRole('management');
        $supplier = Supplier::factory()->create();
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Dokumen Terbaru',
            'lokasi' => 'Kampar',
            'luas_ha' => 5,
            'status_lahan' => 'SHM',
        ]);

        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'rejected',
            'expires_at' => today()->addDays(30),
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'expires_at' => today()->addDays(180),
        ]);

        $this->actingAs($manager)
            ->get(route('management.reports.preview', ['report' => 'expiry']))
            ->assertOk()
            ->assertViewHas('previewRows', [])
            ->assertViewHas('metrics', fn (array $metrics): bool => $metrics['expiring_documents'] === 0);
    }

    public function test_excel_download_is_utf8_csv_and_escapes_formula_values(): void
    {
        $manager = $this->userWithRole('management');
        Supplier::factory()->create(['name' => '=HYPERLINK("https://example.test")']);

        $response = $this->actingAs($manager)
            ->get(route('management.reports.excel', ['report' => 'suppliers']));

        $response->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
        $this->assertStringContainsString("'=HYPERLINK", $response->streamedContent());
    }
}
