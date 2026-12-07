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

class SustainabilityDashboardExtrasTest extends TestCase
{
    use RefreshDatabase;

    private function createUserWithRole(string $role): User
    {
        Role::findOrCreate($role, 'web');
        $user = User::factory()->create(['role' => $role]);
        $user->assignRole($role);

        return $user;
    }

    public function test_officer_dashboard_displays_average_score_and_sustainability_level_distribution(): void
    {
        $officer = $this->createUserWithRole('sustainability_officer');

        $supplierTinggi = Supplier::factory()->create(['name' => 'Pemasok Level Tinggi']);
        SelfAssessment::create([
            'supplier_id' => $supplierTinggi->id,
            'nama_petani' => 'Petani A',
            'nama_kebun' => 'Kebun A',
            'lokasi' => 'Siak',
            'luas_lahan' => 10,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 27,
            'max_score' => 30,
            'percentage' => 90.00,
            'level' => 'Tinggi',
        ]);

        $supplierSedang = Supplier::factory()->create(['name' => 'Pemasok Level Sedang']);
        SelfAssessment::create([
            'supplier_id' => $supplierSedang->id,
            'nama_petani' => 'Petani B',
            'nama_kebun' => 'Kebun B',
            'lokasi' => 'Kampar',
            'luas_lahan' => 8,
            'answers' => ['tanpa_bakar' => 'sebagian'],
            'total_score' => 21,
            'max_score' => 30,
            'percentage' => 70.00,
            'level' => 'Sedang',
        ]);

        $supplierRendah = Supplier::factory()->create(['name' => 'Pemasok Level Rendah']);
        SelfAssessment::create([
            'supplier_id' => $supplierRendah->id,
            'nama_petani' => 'Petani C',
            'nama_kebun' => 'Kebun C',
            'lokasi' => 'Pelalawan',
            'luas_lahan' => 5,
            'answers' => ['tanpa_bakar' => 'tidak'],
            'total_score' => 12,
            'max_score' => 30,
            'percentage' => 40.00,
            'level' => 'Rendah',
        ]);

        Supplier::factory()->create(['name' => 'Pemasok Belum Mengisi']);

        // Rata-rata: (90 + 70 + 40) / 3 = 66.7%
        $response = $this->actingAs($officer)->get(route('officer.dashboard'));

        $response->assertOk()
            ->assertViewHas('metrics', function (array $metrics) {
                $cats = $metrics['sustainability']['categories'];

                return (float) $metrics['sustainability']['average_score'] === 66.7
                    && $cats['layak']['count'] === 1
                    && $cats['perlu_perbaikan']['count'] === 1
                    && $cats['belum_memenuhi']['count'] === 1
                    && $cats['belum_dinilai']['count'] === 1;
            })
            ->assertSee('66.7%')
            ->assertSee('Distribusi Kelayakan Pemasok')
            ->assertSee('Tinggi')
            ->assertSee('Sedang')
            ->assertSee('Rendah')
            ->assertSee('Belum Dinilai');
    }

    public function test_current_document_counts_ignore_superseded_versions_for_same_lahan_and_type(): void
    {
        $officer = $this->createUserWithRole('sustainability_officer');

        $supplier = Supplier::factory()->create(['status' => Supplier::STATUS_ACTIVE]);
        $lahan1 = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Utama',
            'lokasi' => 'Siak',
            'luas_ha' => 12.0,
            'status_lahan' => 'SHM',
        ]);
        $lahan2 = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Kedua',
            'lokasi' => 'Kampar',
            'luas_ha' => 6.0,
            'status_lahan' => 'SKT',
        ]);

        // Lahan 1, SHM: versi lama rejected -> diganti versi baru approved
        $oldShm = Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'SHM',
            'file_path' => 'docs/old-shm.pdf',
            'status' => 'rejected',
        ]);
        $oldShm->forceFill(['created_at' => now()->subDays(2), 'updated_at' => now()->subDays(2)])->save();

        Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'SHM',
            'file_path' => 'docs/new-shm.pdf',
            'status' => 'approved',
        ]);

        // Lahan 1, ISPO: hanya 1 versi pending
        Document::create([
            'lahan_id' => $lahan1->id,
            'type' => 'ISPO',
            'file_path' => 'docs/ispo.pdf',
            'status' => 'pending',
        ]);

        // Lahan 2, SHM: versi lama rejected -> diganti versi baru pending (timestamp sama, dibedakan id)
        Document::create([
            'lahan_id' => $lahan2->id,
            'type' => 'SHM',
            'file_path' => 'docs/lahan2-old.pdf',
            'status' => 'rejected',
        ]);
        Document::create([
            'lahan_id' => $lahan2->id,
            'type' => 'SHM',
            'file_path' => 'docs/lahan2-new.pdf',
            'status' => 'pending',
        ]);

        $this->assertSame(5, Document::query()->count());
        $this->assertSame(3, Document::current()->count());

        $response = $this->actingAs($officer)->get(route('officer.dashboard'));

        $response->assertOk()
            ->assertViewHas('officerExtras', function (array $extras) {
                return $extras['documents']['total'] === 3
                    && $extras['documents']['approved'] === 1
                    && $extras['documents']['pending'] === 2
                    && $extras['documents']['rejected'] === 0;
            })
            ->assertSee('Status Dokumen Terkini (Versi Terbaru)')
            ->assertSee('Total Terkini: 3');
    }

    public function test_officer_dashboard_distinguishes_active_status_and_operable_suppliers(): void
    {
        $officer = $this->createUserWithRole('sustainability_officer');

        // 1. Aktif & Beroperasi (status active + semua dokumen approved & berlaku)
        $operableSupplier = Supplier::factory()->create([
            'name' => 'Pemasok Beroperasi Valid',
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahanValid = Lahan::create([
            'supplier_id' => $operableSupplier->id,
            'nama_pemasok' => $operableSupplier->name,
            'nama_kebun' => 'Kebun Valid',
            'lokasi' => 'Siak',
            'luas_ha' => 10,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahanValid->id,
            'type' => 'SHM',
            'file_path' => 'docs/valid.pdf',
            'status' => 'approved',
        ]);

        // 2. Aktif tetapi belum beroperasi (dokumen masih pending)
        $activeNotOperable = Supplier::factory()->create([
            'name' => 'Pemasok Aktif Belum Beroperasi',
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahanPending = Lahan::create([
            'supplier_id' => $activeNotOperable->id,
            'nama_pemasok' => $activeNotOperable->name,
            'nama_kebun' => 'Kebun Pending',
            'lokasi' => 'Kampar',
            'luas_ha' => 7,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahanPending->id,
            'type' => 'SHM',
            'file_path' => 'docs/pending.pdf',
            'status' => 'pending',
        ]);

        // 3. Nonaktif
        Supplier::factory()->inactive()->create(['name' => 'Pemasok Nonaktif']);

        $response = $this->actingAs($officer)->get(route('officer.dashboard'));

        $response->assertOk()
            ->assertViewHas('officerExtras', function (array $extras) {
                return $extras['suppliers']['total'] === 3
                    && $extras['suppliers']['active_status'] === 2
                    && $extras['suppliers']['operable'] === 1;
            })
            ->assertSee('Status Operasional Pemasok')
            ->assertSee('Pemasok Aktif')
            ->assertSee('Pemasok Beroperasi');
    }

    public function test_officer_dashboard_extras_handles_empty_database_gracefully(): void
    {
        $officer = $this->createUserWithRole('sustainability_officer');

        $this->actingAs($officer)
            ->get(route('officer.dashboard'))
            ->assertOk()
            ->assertSee('Belum ada data pemasok terdaftar.')
            ->assertSee('Belum ada dokumen legalitas yang diunggah.');
    }

    public function test_non_officer_roles_receive_403_on_officer_dashboard(): void
    {
        foreach (['pemasok', 'management', 'eksportir_importir'] as $role) {
            $user = $this->createUserWithRole($role);

            $this->actingAs($user)
                ->get(route('officer.dashboard'))
                ->assertForbidden();

            $this->actingAs($user)
                ->get(route('sustainability.dashboard'))
                ->assertForbidden();
        }
    }
}
