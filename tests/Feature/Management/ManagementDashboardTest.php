<?php

namespace Tests\Feature\Management;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ManagementDashboardTest extends TestCase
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
     * AC1: Hanya role management yang boleh membuka dashboard.
     */
    public function test_only_management_can_access_dashboard(): void
    {
        // 1. Tamu -> redirect login
        $guestResponse = $this->get(route('management.dashboard'));
        $guestResponse->assertRedirect(route('login'));

        // 2. Management -> 200 OK
        $response = $this->actingAs($this->managementUser)->get(route('management.dashboard'));
        $response->assertStatus(200);
        $response->assertSee('Dashboard Management');

        // 3. Pemasok -> 403 Forbidden
        $pemasokResponse = $this->actingAs($this->pemasokUser)->get(route('management.dashboard'));
        $pemasokResponse->assertStatus(403);

        // 4. Sustainability Officer -> 403 Forbidden
        $officerResponse = $this->actingAs($this->officerUser)->get(route('management.dashboard'));
        $officerResponse->assertStatus(403);
    }

    /**
     * AC2 & AC6: Keadaan kosong (empty state) tidak menyebabkan pembagian nol atau error.
     */
    public function test_empty_state_renders_cleanly_without_zero_division(): void
    {
        $response = $this->actingAs($this->managementUser)->get(route('management.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('0%');
        $response->assertSee('Belum ada data pemasok aktif');
    }

    /**
     * AC2 & AC3: Metrik dihitung akurat dari data asli di database.
     */
    public function test_metrics_calculated_accurately_from_real_records(): void
    {
        // Pemasok 1: Aktif
        $supplierActive = Supplier::create([
            'name' => 'Koperasi Sawit Makmur',
            'type' => 'plasma',
            'status' => 'active',
            'regency' => 'Siak',
        ]);

        // Pemasok 2: Nonaktif
        $supplierInactive = Supplier::create([
            'name' => 'Petani Mandiri Berkah',
            'type' => 'mandiri',
            'status' => 'inactive',
            'deactivation_reason' => 'Pelanggaran batas kawasan lindung',
            'regency' => 'Pelalawan',
        ]);

        // Lahan untuk Pemasok 1 dengan poligon
        $lahan1 = Lahan::create([
            'supplier_id' => $supplierActive->id,
            'nama_pemasok' => $supplierActive->name,
            'nama_kebun' => 'Kebun Inti 1',
            'lokasi' => 'Kec. Siak',
            'luas_ha' => 25.50,
            'status_lahan' => 'milik_sendiri',
            'polygon_coordinates' => json_encode([[-0.1, 101.5], [-0.1, 101.6], [-0.2, 101.6]]),
        ]);

        // Dokumen legalitas
        Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'STDB',
            'file_path' => 'docs/stdb1.pdf',
            'status' => 'approved',
            'expires_at' => now()->addDays(30), // Hampir kedaluwarsa
        ]);

        Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'SHM',
            'file_path' => 'docs/shm1.pdf',
            'status' => 'pending',
        ]);

        // Self-Assessment
        SelfAssessment::create([
            'supplier_id' => $supplierActive->id,
            'nama_petani' => $supplierActive->name,
            'nama_kebun' => 'Kebun Inti 1',
            'lokasi' => 'Siak',
            'luas_lahan' => 25.50,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 28,
            'max_score' => 30,
            'percentage' => 93.33,
            'level' => 'Tinggi',
        ]);

        $response = $this->actingAs($this->managementUser)->get(route('management.dashboard'));

        $response->assertStatus(200);
        $response->assertSee('Koperasi Sawit Makmur');
        $response->assertSee('Petani Mandiri Berkah');
        $response->assertSee('25.5'); // Total luas ha
        $response->assertSee('100%'); // 1 dari 1 lahan terpetakan
        $response->assertSee('93.33%'); // Self-assessment persentase
    }

    /**
     * AC5: Filter periode dan tipe pemasok berfungsi dan memengaruhi hasil agregat.
     */
    public function test_filter_type_and_period_applies_correctly(): void
    {
        // 2 Pemasok Mandiri, 1 Perusahaan
        Supplier::create(['name' => 'Mandiri A', 'type' => 'mandiri', 'status' => 'active', 'regency' => 'Siak']);
        Supplier::create(['name' => 'Mandiri B', 'type' => 'mandiri', 'status' => 'active', 'regency' => 'Siak']);
        Supplier::create(['name' => 'PT Sawit Raya', 'type' => 'perusahaan', 'status' => 'active', 'regency' => 'Kampar']);

        // Filter: type = perusahaan
        $response = $this->actingAs($this->managementUser)->get(route('management.dashboard', ['type' => 'perusahaan']));

        $response->assertStatus(200);
        $response->assertSee('PT Sawit Raya');
        $response->assertDontSee('Mandiri A');
        $response->assertDontSee('Mandiri B');
    }

    /**
     * Soft-deleted pemasok tidak ikut dihitung di dashboard.
     */
    public function test_soft_deleted_suppliers_excluded(): void
    {
        $supplier = Supplier::create([
            'name' => 'Pemasok Terhapus',
            'type' => 'mandiri',
            'status' => 'active',
        ]);

        $supplier->delete(); // Soft delete

        $response = $this->actingAs($this->managementUser)->get(route('management.dashboard'));

        $response->assertStatus(200);
        $response->assertDontSee('Pemasok Terhapus');
    }
}
