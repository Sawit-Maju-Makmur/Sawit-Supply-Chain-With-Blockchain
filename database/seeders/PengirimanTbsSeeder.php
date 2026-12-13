<?php

namespace Database\Seeders;

use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengirimanTbsSeeder extends Seeder
{
    /**
     * Create demo pengiriman_tbs (TBS shipments) linked to existing lahans.
     *
     * Idempotent: uses updateOrCreate keyed by kode_batch, so re-running
     * will not duplicate shipments.
     *
     * Status progression (mimics real supply chain):
     *   dipanen → dalam_perjalanan → tiba_di_mill → terverifikasi
     */
    public function run(): void
    {
        if (! app()->environment(['local', 'testing'])) {
            throw new \RuntimeException('Demo shipment data may only be seeded in local/testing environments.');
        }

        $lahans = Lahan::query()
            ->whereNotNull('supplier_id')
            ->with('supplier')
            ->get()
            ->filter(fn (Lahan $lahan) => $lahan->supplier !== null)
            ->values();

        if ($lahans->isEmpty()) {
            $this->command?->warn('Pengiriman TBS tidak dibuat karena belum ada lahan yang terhubung ke pemasok. Jalankan SupplierDemoSeeder terlebih dahulu.');

            return;
        }

        $officerId = User::query()->where('role', 'sustainability_officer')->value('id');
        $year = now()->year;

        // Realistic status progression with weighted distribution
        $statuses = [
            'dipanen' => 2,  // 2 fresh harvests
            'dalam_perjalanan' => 2,  // 2 in transit
            'tiba_di_mill' => 1,  // 1 arrived at mill
            'terverifikasi' => 1,  // 1 verified
        ];

        $index = 0;
        foreach ($statuses as $status => $count) {
            for ($i = 0; $i < $count; $i++) {
                $lahan = $lahans[$index % $lahans->count()];
                $harvestedAt = today()->subDays($index + 2);

                $departureAt = $status === 'dipanen' ? null : $harvestedAt->copy()->addHours(8);
                $arrivalAt = in_array($status, ['tiba_di_mill', 'terverifikasi'], true)
                    ? $harvestedAt->copy()->addHours(12)
                    : null;

                $kodeBatch = sprintf('TBS-%d-%03d', $year, $index + 1);

                // Try to link to an existing harvest for traceability
                $harvest = Harvest::query()
                    ->where('lahan_id', $lahan->id)
                    ->where('supplier_id', $lahan->supplier_id)
                    ->whereDate('tanggal_panen', $harvestedAt)
                    ->first();

                $attributes = [
                    'harvest_id' => $harvest?->id,
                    'lahan_id' => $lahan->id,
                    'supplier_id' => $lahan->supplier_id,
                    'tanggal_panen' => $harvestedAt->toDateString(),
                    'berat_tbs_kg' => 1250 + ($index * 175),
                    'status_pengiriman' => $status,
                    'waktu_berangkat' => $departureAt,
                    'waktu_tiba_mill' => $arrivalAt,
                    'nama_mill' => 'Mill Sawit Maju Makmur',
                    'catatan_officer' => $status === 'terverifikasi'
                        ? 'Berat dan dokumen penerimaan telah diperiksa.'
                        : null,
                    'verified_by' => $status === 'terverifikasi' ? $officerId : null,
                ];

                PengirimanTbs::updateOrCreate(
                    ['kode_batch' => $kodeBatch],
                    $attributes
                );

                $index++;
            }
        }

        $this->command?->info("Created {$index} pengiriman TBS records (idempotent).");
    }
}
