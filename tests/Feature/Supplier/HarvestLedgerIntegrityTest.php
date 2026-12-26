<?php

namespace Tests\Feature\Supplier;

use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BlockchainService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class HarvestLedgerIntegrityTest extends TestCase
{
    use RefreshDatabase;

    private function createSupplierAndLahan(): array
    {
        $user = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);

        $supplier = Supplier::create([
            'user_id' => $user->id,
            'name' => 'Koperasi Sawit Jaya',
            'type' => 'mandiri',
            'status' => 'active',
            'regency' => 'Kampar',
        ]);

        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Blok A',
            'lokasi' => 'Kampar, Riau',
            'luas_ha' => 5.5,
            'status_lahan' => 'milik_sendiri',
        ]);

        return [$user, $supplier, $lahan];
    }

    public function test_unmodified_harvest_verifies_as_matched_and_chains_sequentially(): void
    {
        [, $supplier, $lahan] = $this->createSupplierAndLahan();
        $blockchain = new BlockchainService();

        $first = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 1500.00,
            'tanggal_panen' => '2026-12-20',
            'blockchain_status' => 'pending',
        ]);
        $blockchain->recordHarvest($first);
        $first->refresh();

        $second = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 2250.50,
            'tanggal_panen' => '2026-12-21',
            'blockchain_status' => 'pending',
        ]);
        $blockchain->recordHarvest($second);
        $second->refresh();

        $this->assertSame('1', $first->block_number);
        $this->assertSame(BlockchainService::GENESIS_HASH, $first->previous_hash);
        $this->assertSame('2', $second->block_number);
        $this->assertSame($first->tx_hash, $second->previous_hash);

        $firstResult = $blockchain->verifyHarvestIntegrity($first);
        $secondResult = $blockchain->verifyHarvestIntegrity($second);

        $this->assertSame('matched', $firstResult['status']);
        $this->assertSame('Data cocok dengan catatan', $firstResult['label']);
        $this->assertSame('matched', $secondResult['status']);

        $this->get(route('harvest.verify', $first->qr_token))
            ->assertOk()
            ->assertSee('Data cocok dengan catatan')
            ->assertSee('Catatan digital berantai (hash-chain) milik sistem SIPS Sawit');

        $this->artisan('ledger:verify')
            ->expectsOutputToContain('Cocok dengan catatan       : 2')
            ->assertSuccessful();
    }

    public function test_tampering_jumlah_kg_directly_in_database_is_detected(): void
    {
        [, $supplier, $lahan] = $this->createSupplierAndLahan();
        $blockchain = new BlockchainService();

        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 1000.00,
            'tanggal_panen' => '2026-12-22',
            'blockchain_status' => 'pending',
        ]);
        $blockchain->recordHarvest($harvest);

        // Simulasi perubahan data langsung di database tanpa melalui sistem
        DB::table('harvests')->where('id', $harvest->id)->update([
            'jumlah_kg' => 9999.00,
        ]);

        $harvest->refresh();
        $result = $blockchain->verifyHarvestIntegrity($harvest);

        $this->assertSame('tampered', $result['status']);
        $this->assertSame('Data berubah setelah dicatat', $result['label']);

        $this->get(route('harvest.verify', $harvest->qr_token))
            ->assertOk()
            ->assertSee('Data berubah setelah dicatat');

        $exporter = User::factory()->create([
            'role' => 'eksportir_importir',
            'email_verified_at' => now(),
        ]);

        $this->actingAs($exporter)
            ->get(route('eksportir.scan.qr', $harvest->qr_token))
            ->assertOk()
            ->assertSee('Data berubah setelah dicatat');

        $this->artisan('ledger:verify')
            ->expectsOutputToContain('Berubah / rantai rusak     : 1')
            ->assertFailed();
    }

    public function test_legacy_harvest_without_previous_hash_is_unrecorded_until_backfilled(): void
    {
        [, $supplier, $lahan] = $this->createSupplierAndLahan();
        $blockchain = new BlockchainService();

        $legacy = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 800.00,
            'tanggal_panen' => '2026-12-10',
            'tx_hash' => '0x'.str_repeat('a', 64),
            'previous_hash' => null,
            'block_number' => '19500123',
            'blockchain_status' => 'confirmed',
            'blockchain_confirmed_at' => now(),
        ]);

        $before = $blockchain->verifyHarvestIntegrity($legacy);
        $this->assertSame('unrecorded', $before['status']);
        $this->assertSame('Belum tercatat dalam rantai', $before['label']);

        $this->get(route('harvest.verify', $legacy->qr_token))
            ->assertOk()
            ->assertSee('Belum tercatat dalam rantai');

        $this->artisan('ledger:backfill-harvests')->assertSuccessful();

        $legacy->refresh();
        $after = $blockchain->verifyHarvestIntegrity($legacy);
        $this->assertSame('matched', $after['status']);
        $this->assertSame('1', $legacy->block_number);

        // Idempoten: pemanggilan kedua tidak menyentuh catatan yang sudah terangkai
        $this->artisan('ledger:backfill-harvests')
            ->expectsOutputToContain('Tidak ada data panen lama')
            ->assertSuccessful();
    }
}
