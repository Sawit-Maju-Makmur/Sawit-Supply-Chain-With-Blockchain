<?php

namespace App\Console\Commands;

use App\Models\RegistrationRequest;
use Illuminate\Console\Command;

class PruneRegistrationRequestsCommand extends Command
{
    protected $signature = 'registrations:prune';

    protected $description = 'Hapus permintaan pendaftaran sementara yang sudah kedaluwarsa tanpa menyentuh tabel users.';

    public function handle(): int
    {
        $deleted = RegistrationRequest::query()
            ->where('expires_at', '<', now())
            ->delete();

        $this->info("Berhasil menghapus {$deleted} permintaan pendaftaran kedaluwarsa.");

        return self::SUCCESS;
    }
}
