<?php

namespace Tests\Browser;

use App\Models\Document;
use App\Models\Lahan;
use App\Models\SelfAssessment;
use App\Models\Supplier;
use App\Models\User;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Laravel\Dusk\Browser;
use Spatie\Permission\Models\Role;
use Tests\DuskTestCase;

class SustainabilityDashboardTest extends DuskTestCase
{
    /**
     * Test 1 (Akses & Tampilan Utama):
     * Login sebagai Sustainability Officer, buka halaman dashboard,
     * pastikan heading Dashboard Sustainability Officer, kartu ringkasan KPI,
     * dan tabel data pemasok tampil sesuai data database.
     */
    public function test_officer_can_access_dashboard_and_see_kpi_and_suppliers_table(): void
    {
        $officer = User::factory()->create([
            'email' => 'officer_browser@sawit.test',
            'role' => 'sustainability_officer',
        ]);
        if (class_exists(Role::class)) {
            Role::findOrCreate('sustainability_officer', 'web');
            $officer->assignRole('sustainability_officer');
        }

        $supplier = Supplier::factory()->create([
            'name' => 'PT Sawit Lestari Browser',
            'regency' => 'Siak',
        ]);

        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Siak 1',
            'lokasi' => 'Siak',
            'luas_ha' => 12.5,
            'status_lahan' => 'SHM',
        ]);

        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'ISPO',
            'status' => 'approved',
        ]);

        SelfAssessment::create([
            'supplier_id' => $supplier->id,
            'nama_petani' => 'Pak Browser',
            'nama_kebun' => 'Kebun Siak 1',
            'lokasi' => 'Siak',
            'luas_lahan' => 12.5,
            'answers' => ['tanpa_bakar' => 'ya'],
            'total_score' => 28,
            'max_score' => 30,
            'percentage' => 93.33,
            'level' => 'Tinggi',
        ]);

        $this->browse(function (Browser $browser) use ($officer, $supplier) {
            $browser->loginAs($officer)
                ->visit(route('officer.dashboard'))
                ->assertSee('Dashboard Sustainability Officer')
                ->assertPresent('@kpi-total-suppliers')
                ->assertPresent('@kpi-pending-documents')
                ->assertPresent('@kpi-approved-documents')
                ->assertPresent('@kpi-average-score')
                ->assertSee($supplier->name)
                ->assertSee('Siak')
                ->assertSee('93.3%')
                ->assertSee('Layak / Tersertifikasi');
        });
    }

    /**
     * Test 2 (Filter & Pencarian):
     * Uji filter berdasarkan status dokumen dan pencarian nama pemasok,
     * pastikan hasil tabel terfilter dengan benar.
     */
    public function test_officer_can_filter_by_document_status_and_search_name(): void
    {
        $officer = User::factory()->create([
            'email' => 'officer_filter@sawit.test',
            'role' => 'sustainability_officer',
        ]);
        if (class_exists(Role::class)) {
            Role::findOrCreate('sustainability_officer', 'web');
            $officer->assignRole('sustainability_officer');
        }

        $supplierA = Supplier::factory()->create(['name' => 'Koperasi Maju Sejahtera']);
        $lahanA = Lahan::create([
            'supplier_id' => $supplierA->id,
            'nama_pemasok' => $supplierA->name,
            'nama_kebun' => 'Kebun Sejahtera',
            'lokasi' => 'Kampar',
            'luas_ha' => 5.0,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahanA->id, 'type' => 'SHM', 'status' => 'pending']);

        $supplierB = Supplier::factory()->create(['name' => 'PT Perkebunan Mandiri']);
        $lahanB = Lahan::create([
            'supplier_id' => $supplierB->id,
            'nama_pemasok' => $supplierB->name,
            'nama_kebun' => 'Kebun Mandiri',
            'lokasi' => 'Pelalawan',
            'luas_ha' => 8.0,
            'status_lahan' => 'SHM',
        ]);
        Document::create(['lahan_id' => $lahanB->id, 'type' => 'ISPO', 'status' => 'approved']);

        $this->browse(function (Browser $browser) use ($officer) {
            $browser->loginAs($officer)
                ->visit(route('officer.dashboard'))
                // 1. Pencarian nama
                ->type('@input-search', 'Maju Sejahtera')
                ->click('@btn-filter')
                ->assertSee('Koperasi Maju Sejahtera')
                ->assertDontSee('PT Perkebunan Mandiri')
                // 2. Filter status dokumen
                ->visit(route('officer.dashboard', ['document_status' => 'approved']))
                ->assertSee('PT Perkebunan Mandiri')
                ->assertDontSee('Koperasi Maju Sejahtera');
        });
    }

    /**
     * Test 3 (Proteksi Akses Role):
     * Login sebagai role lain (misalnya Pemasok), akses URL dashboard Sustainability Officer,
     * dan pastikan akses ditolak atau diarahkan keluar.
     */
    public function test_non_officer_role_access_is_forbidden(): void
    {
        $pemasok = User::factory()->create([
            'email' => 'pemasok_forbidden@sawit.test',
            'role' => 'pemasok',
        ]);
        if (class_exists(Role::class)) {
            Role::findOrCreate('pemasok', 'web');
            $pemasok->assignRole('pemasok');
        }

        $this->browse(function (Browser $browser) use ($pemasok) {
            $browser->loginAs($pemasok)
                ->visit(route('officer.dashboard'))
                ->assertSee('403');
        });
    }
}
