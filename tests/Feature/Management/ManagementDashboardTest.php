<?php

namespace Tests\Feature\Management;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\Plot;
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
        $this->get(route('management.dashboard'))
            ->assertRedirect(route('login'));

        $this->actingAs($this->managementUser)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertSee('Dashboard Management');

        $this->actingAs($this->pemasokUser)
            ->get(route('management.dashboard'))
            ->assertForbidden();

        $this->actingAs($this->officerUser)
            ->get(route('management.dashboard'))
            ->assertForbidden();
    }

    /**
     * AC2 & AC6: Keadaan kosong (empty state) tidak menyebabkan pembagian nol atau error.
     */
    public function test_empty_state_renders_cleanly_without_zero_division(): void
    {
        $this->actingAs($this->managementUser)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertSee('0%')
            ->assertSee('Belum ada data pemasok aktif');
    }

    /**
     * AC2 & AC3: Metrik dihitung akurat dari data asli di database sesuai skema main.
     */
    public function test_metrics_calculated_accurately_from_real_records(): void
    {
        $supplierActive = Supplier::factory()->create([
            'name' => 'Koperasi Sawit Makmur',
            'type' => 'plasma',
            'status' => Supplier::STATUS_ACTIVE,
            'regency' => 'Siak',
        ]);

        Supplier::factory()->inactive()->create([
            'name' => 'Petani Mandiri Berkah',
            'type' => 'mandiri',
            'deactivation_reason' => 'Pelanggaran batas kawasan lindung',
            'regency' => 'Pelalawan',
        ]);

        $lahan1 = Lahan::create([
            'supplier_id' => $supplierActive->id,
            'nama_pemasok' => $supplierActive->name,
            'nama_kebun' => 'Kebun Inti 1',
            'lokasi' => 'Kec. Siak',
            'luas_ha' => 25.50,
            'status_lahan' => 'SHM',
            'polygon_coordinates' => [[-0.1, 101.5], [-0.1, 101.6], [-0.2, 101.6]],
        ]);

        Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'STDB',
            'file_path' => 'docs/stdb1.pdf',
            'status' => 'approved',
            'expires_at' => now()->addDays(30),
        ]);

        Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'SHM',
            'file_path' => 'docs/shm1.pdf',
            'status' => 'pending',
        ]);

        SelfAssessment::create([
            'supplier_id' => $supplierActive->id,
            'lahan_id' => $lahan1->id,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 28,
            'max_score' => 30,
            'percentage' => 93.33,
            'level' => 'Tinggi',
        ]);

        $this->actingAs($this->managementUser)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertSee('Koperasi Sawit Makmur')
            ->assertSee('Petani Mandiri Berkah')
            ->assertSee('25.5')
            ->assertSee('100%')
            ->assertSee('93.33%')
            ->assertSee('STDB');
    }

    /**
     * AC5: Filter periode dan tipe pemasok berfungsi dan memengaruhi hasil agregat.
     */
    public function test_filter_type_and_period_applies_correctly(): void
    {
        Supplier::factory()->create(['name' => 'Mandiri A', 'type' => 'mandiri', 'status' => Supplier::STATUS_ACTIVE, 'regency' => 'Siak']);
        Supplier::factory()->create(['name' => 'Mandiri B', 'type' => 'mandiri', 'status' => Supplier::STATUS_ACTIVE, 'regency' => 'Siak']);
        Supplier::factory()->create(['name' => 'PT Sawit Raya', 'type' => 'perusahaan', 'status' => Supplier::STATUS_ACTIVE, 'regency' => 'Kampar']);

        $oldSupplier = Supplier::factory()->create([
            'name' => 'Koperasi Lama',
            'type' => 'perusahaan',
            'status' => Supplier::STATUS_ACTIVE,
            'regency' => 'Rokan Hulu',
        ]);
        $oldSupplier->forceFill(['created_at' => now()->subDays(45)])->saveQuietly();

        $this->actingAs($this->managementUser)
            ->get(route('management.dashboard', ['type' => 'perusahaan', 'period' => '7d']))
            ->assertOk()
            ->assertSee('PT Sawit Raya')
            ->assertDontSee('Mandiri A')
            ->assertDontSee('Mandiri B')
            ->assertDontSee('Koperasi Lama');
    }

    /**
     * Dokumen terkait Plot serta metrik panen & ketertelusuran ikut teragregasi.
     */
    public function test_plot_documents_and_harvest_traceability_metrics_are_aggregated(): void
    {
        $supplier = Supplier::factory()->create([
            'name' => 'Pemasok Plot Terpadu',
            'status' => Supplier::STATUS_ACTIVE,
        ]);

        $plot = Plot::create([
            'supplier_id' => $supplier->id,
            'name' => 'Plot Lama 1',
            'regency' => 'Kampar',
            'area_ha' => 5.0,
            'ownership_status' => 'owned',
        ]);

        Document::create([
            'plot_id' => $plot->id,
            'type' => 'ISPO',
            'file_path' => 'docs/ispo-plot.pdf',
            'status' => 'approved',
            'expires_at' => now()->addDays(15),
        ]);

        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Panen 1',
            'lokasi' => 'Kampar',
            'luas_ha' => 10.0,
            'status_lahan' => 'SHM',
            'polygon_coordinates' => [[-0.2, 101.2], [-0.2, 101.3], [-0.3, 101.3]],
        ]);

        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jumlah_kg' => 2500,
            'tanggal_panen' => today(),
            'blockchain_status' => 'confirmed',
        ]);

        PengirimanTbs::create([
            'kode_batch' => 'TBS-MGMT-001',
            'harvest_id' => $harvest->id,
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => today(),
            'berat_tbs_kg' => 2500,
            'status_pengiriman' => 'terverifikasi',
        ]);

        $this->actingAs($this->managementUser)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertViewHas('kpi', fn (array $kpi): bool => $kpi['total_docs'] === 1
                && $kpi['approved_docs'] === 1
                && $kpi['expiring_soon_docs'] === 1
                && $kpi['total_harvest_ton'] === 2.5
                && $kpi['blockchain_confirmed'] === 1
                && $kpi['verified_batches'] === 1
                && $kpi['total_batches'] === 1)
            ->assertSee('ISPO')
            ->assertSee('2.5 ton')
            ->assertSee('1 dari 1 batch terlacak penuh sampai mill');
    }

    /**
     * Soft-deleted pemasok tidak ikut dihitung di dashboard.
     */
    public function test_soft_deleted_suppliers_excluded(): void
    {
        $supplier = Supplier::factory()->create([
            'name' => 'Pemasok Terhapus',
            'type' => 'mandiri',
            'status' => Supplier::STATUS_ACTIVE,
        ]);

        $supplier->delete();

        $this->actingAs($this->managementUser)
            ->get(route('management.dashboard'))
            ->assertOk()
            ->assertDontSee('Pemasok Terhapus');
    }
}
