<?php

namespace Database\Seeders;

use App\Models\Lahan;
use App\Models\PengirimanTbs;
use App\Models\User;
use Illuminate\Database\Seeder;

class PengirimanTbsSeeder extends Seeder
{
    public function run(): void
    {
        $lahans = Lahan::query()
            ->whereNotNull('supplier_id')
            ->with('supplier')
            ->get()
            ->filter(fn (Lahan $lahan) => $lahan->supplier !== null)
            ->values();

        if ($lahans->isEmpty()) {
            $this->command?->warn('Pengiriman TBS tidak dibuat karena belum ada lahan yang terhubung ke pemasok.');

            return;
        }

        $officerId = User::query()->where('role', 'sustainability_officer')->value('id');
        $year = now()->year;
        $statuses = [
            'dipanen',
            'dipanen',
            'dalam_perjalanan',
            'dalam_perjalanan',
            'tiba_di_mill',
            'terverifikasi',
        ];

        foreach ($statuses as $index => $status) {
            $lahan = $lahans[$index % $lahans->count()];
            $harvestedAt = today()->subDays($index + 2);
            $departureAt = $status === 'dipanen' ? null : $harvestedAt->copy()->addHours(8);
            $arrivalAt = in_array($status, ['tiba_di_mill', 'terverifikasi'], true)
                ? $harvestedAt->copy()->addHours(12)
                : null;

            PengirimanTbs::updateOrCreate(
                ['kode_batch' => sprintf('TBS-%d-%03d', $year, $index + 1)],
                [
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
                ]
            );
        }
    }
}
