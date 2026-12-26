<?php

namespace App\Console\Commands;

use App\Models\Harvest;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class FillHarvestVerificationCodesCommand extends Command
{
    protected $signature = 'harvests:fill-verification-codes';

    protected $description = 'Isi kode verifikasi 8 digit unik untuk data panen lama yang belum memilikinya (idempoten).';

    public function handle(): int
    {
        $missingIds = Harvest::query()
            ->where(function ($query): void {
                $query->whereNull('kode_verifikasi')
                    ->orWhere('kode_verifikasi', '');
            })
            ->orderBy('id')
            ->pluck('id');

        if ($missingIds->isEmpty()) {
            $this->info('Seluruh data panen sudah memiliki kode verifikasi.');

            return self::SUCCESS;
        }

        $filled = 0;

        foreach ($missingIds as $id) {
            $code = Harvest::generateKodeVerifikasi();

            $updated = DB::table('harvests')
                ->where('id', $id)
                ->where(function ($query): void {
                    $query->whereNull('kode_verifikasi')
                        ->orWhere('kode_verifikasi', '');
                })
                ->update(['kode_verifikasi' => $code]);

            if ($updated === 1) {
                $filled++;
            }
        }

        $this->info("Berhasil mengisi kode verifikasi untuk {$filled} data panen.");

        return self::SUCCESS;
    }
}
