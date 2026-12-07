<?php

namespace Tests\Feature\Officer;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SustainabilityDashboardTest extends TestCase
{
    use RefreshDatabase;

    private function officerUser(): User
    {
        Role::findOrCreate('sustainability_officer', 'web');
        $user = User::factory()->create(['role' => 'sustainability_officer', 'name' => 'Officer Sawit']);
        $user->assignRole('sustainability_officer');

        return $user;
    }

    private function pemasokUser(): User
    {
        Role::findOrCreate('pemasok', 'web');
        $user = User::factory()->create(['role' => 'pemasok', 'name' => 'Pemasok Sawit']);
        $user->assignRole('pemasok');

        return $user;
    }

    /**
     * Test 1 (Akses & Tampilan Utama):
     * Login sebagai Sustainability Officer, buka halaman dashboard,
     * pastikan heading, kartu ringkasan KPI, dan tabel data pemasok tampil sesuai database.
     */
    public function test_officer_can_view_dashboard_with_kpi_cards_and_monitoring_table(): void
    {
        $officer = $this->officerUser();

        $supplier = Supplier::factory()->create(['name' => 'Koperasi Sawit Makmur Indah', 'regency' => 'Siak']);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Inti Siak',
            'lokasi' => 'Siak',
            'luas_ha' => 15.5,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'ISPO',
            'status' => 'pending',
        ]);
        SelfAssessment::create([
            'supplier_id' => $supplier->id,
            'nama_petani' => 'Pak Sutrisno',
            'nama_kebun' => 'Kebun Inti Siak',
            'lokasi' => 'Siak',
            'luas_lahan' => 15.5,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 27,
            'max_score' => 30,
            'percentage' => 90.0,
            'level' => 'Tinggi',
        ]);

        $response = $this->actingAs($officer)->get(route('officer.dashboard'));

        $response->assertOk()
            ->assertSee('Dashboard Sustainability Officer')
            ->assertSee('Total Pemasok')
            ->assertSee('Menunggu Review')
            ->assertSee('Dokumen Disetujui')
            ->assertSee('Rata-rata Skor')
            ->assertSee('Koperasi Sawit Makmur Indah')
            ->assertSee('Siak')
            ->assertSee('90.0%')
            ->assertSee('Layak / Tersertifikasi');

        // Uji juga akses via URL alternatif /sustainability/dashboard
        $this->actingAs($officer)
            ->get('/sustainability/dashboard')
            ->assertOk()
            ->assertSee('Dashboard Sustainability Officer');
    }

    /**
     * Test 2 (Filter & Pencarian):
     * Uji filter berdasarkan status dokumen dan pencarian nama pemasok,
     * pastikan hasil tabel terfilter dengan benar.
     */
    public function test_officer_can_filter_by_document_status_and_search_supplier_name(): void
    {
        $officer = $this->officerUser();

        // Pemasok A: Nama 'Pemasok Alpha', dokumen pending
        $supplierA = Supplier::factory()->create(['name' => 'Pemasok Alpha Mandiri']);
        $lahanA = Lahan::create([
            'supplier_id' => $supplierA->id,
            'nama_pemasok' => $supplierA->name,
            'nama_kebun' => 'Kebun Alpha',
            'lokasi' => 'Kampar',
            'luas_ha' => 10.0,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahanA->id, 'type' => 'SHM', 'status' => 'pending']);

        // Pemasok B: Nama 'Pemasok Beta', dokumen approved
        $supplierB = Supplier::factory()->create(['name' => 'Pemasok Beta Lestari']);
        $lahanB = Lahan::create([
            'supplier_id' => $supplierB->id,
            'nama_pemasok' => $supplierB->name,
            'nama_kebun' => 'Kebun Beta',
            'lokasi' => 'Pelalawan',
            'luas_ha' => 20.0,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahanB->id, 'type' => 'ISPO', 'status' => 'approved']);

        // 1. Uji Filter Pencarian Nama
        $searchResponse = $this->actingAs($officer)
            ->get(route('officer.dashboard', ['search' => 'Alpha']));

        $searchResponse->assertOk()
            ->assertSee('Pemasok Alpha Mandiri')
            ->assertDontSee('Pemasok Beta Lestari');

        // 2. Uji Filter Status Dokumen Approved
        $docFilterResponse = $this->actingAs($officer)
            ->get(route('officer.dashboard', ['document_status' => 'approved']));

        $docFilterResponse->assertOk()
            ->assertSee('Pemasok Beta Lestari')
            ->assertDontSee('Pemasok Alpha Mandiri');

        // 3. Uji Filter Status Dokumen Pending
        $pendingFilterResponse = $this->actingAs($officer)
            ->get(route('officer.dashboard', ['document_status' => 'pending']));

        $pendingFilterResponse->assertOk()
            ->assertSee('Pemasok Alpha Mandiri')
            ->assertDontSee('Pemasok Beta Lestari');
    }

    /**
     * Test filter berdasarkan kategori skor sustainability.
     */
    public function test_officer_can_filter_by_sustainability_score_category(): void
    {
        $officer = $this->officerUser();

        // Pemasok Layak (Skor 85%)
        $supplierHigh = Supplier::factory()->create(['name' => 'Kebun Hijau Tinggi']);
        SelfAssessment::create([
            'supplier_id' => $supplierHigh->id,
            'nama_petani' => 'Pak Budi',
            'nama_kebun' => 'Kebun Hijau',
            'lokasi' => 'Riau',
            'luas_lahan' => 10,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 25,
            'max_score' => 30,
            'percentage' => 85.0,
            'level' => 'Tinggi',
        ]);

        // Pemasok Perlu Perbaikan (Skor 65%)
        $supplierMed = Supplier::factory()->create(['name' => 'Kebun Sedang Usaha']);
        SelfAssessment::create([
            'supplier_id' => $supplierMed->id,
            'nama_petani' => 'Pak Joko',
            'nama_kebun' => 'Kebun Sedang',
            'lokasi' => 'Riau',
            'luas_lahan' => 8,
            'answers' => ['tanpa_bakar' => 'sebagian'],
            'total_score' => 19,
            'max_score' => 30,
            'percentage' => 65.0,
            'level' => 'Sedang',
        ]);

        // Filter kategori 'layak' (>=80%)
        $this->actingAs($officer)
            ->get(route('officer.dashboard', ['score_category' => 'layak']))
            ->assertOk()
            ->assertSee('Kebun Hijau Tinggi')
            ->assertDontSee('Kebun Sedang Usaha');

        // Filter kategori 'perlu_perbaikan' (60-79%)
        $this->actingAs($officer)
            ->get(route('officer.dashboard', ['score_category' => 'perlu_perbaikan']))
            ->assertOk()
            ->assertSee('Kebun Sedang Usaha')
            ->assertDontSee('Kebun Hijau Tinggi');
    }

    /**
     * Test 3 (Proteksi Akses Role):
     * Login sebagai role lain (misal Pemasok), akses URL dashboard Sustainability Officer,
     * pastikan akses ditolak (403).
     */
    public function test_other_roles_cannot_access_sustainability_officer_dashboard(): void
    {
        $pemasok = $this->pemasokUser();

        $this->actingAs($pemasok)
            ->get(route('officer.dashboard'))
            ->assertForbidden();

        $this->actingAs($pemasok)
            ->get('/sustainability/dashboard')
            ->assertForbidden();
    }

    /**
     * Tamu (unauthenticated) diarahkan ke login.
     */
    public function test_guest_is_redirected_to_login(): void
    {
        $this->get(route('officer.dashboard'))
            ->assertRedirect(route('login'));

        $this->get('/sustainability/dashboard')
            ->assertRedirect(route('login'));
    }

    /**
     * Defensive coding: dashboard tetap berjalan mulus tanpa error saat database kosong.
     */
    public function test_dashboard_handles_empty_data_gracefully(): void
    {
        $officer = $this->officerUser();

        $this->actingAs($officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Sustainability Officer')
            ->assertSee('0%')
            ->assertSee('Tidak ada pemasok yang cocok dengan kriteria filter.');
    }
}
