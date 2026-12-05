<?php

namespace Tests\Feature\Supplier;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HarvestOperationalGateTest extends TestCase
{
    use RefreshDatabase;

    public function test_supplier_with_pending_legal_documents_can_record_harvest_but_cannot_dispatch(): void
    {
        $user = User::factory()->create(['role' => 'pemasok']);
        $supplier = $user->ensureSupplier();
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun pending',
            'lokasi' => 'Kampar',
            'luas_ha' => 2,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'status' => 'pending',
        ]);

        $this->actingAs($user)
            ->get(route('pemasok.harvests.create'))
            ->assertOk()
            ->assertSee('Panen dan QR tetap dapat dicatat');

        $this->actingAs($user)
            ->post(route('pemasok.harvests.store'), [
                'lahan_id' => $lahan->id,
                'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
                'jumlah_kg' => 500,
                'tanggal_panen' => today()->toDateString(),
            ])
            ->assertRedirect();

        $harvest = Harvest::query()->firstOrFail();
        $this->assertNotEmpty($harvest->qr_token);
        $this->assertSame('dipanen', $harvest->pengirimanTbs->status_pengiriman);

        $this->actingAs($user)
            ->patch(route('harvest.dispatch', $harvest->qr_token))
            ->assertRedirect(route('harvest.verify', $harvest->qr_token))
            ->assertSessionHas('error');

        $this->assertSame('dipanen', $harvest->pengirimanTbs->fresh()->status_pengiriman);
    }
}
