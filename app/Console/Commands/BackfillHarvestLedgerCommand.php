<?php

namespace App\Console\Commands;

use App\Services\BlockchainService;
use Illuminate\Console\Command;

class BackfillHarvestLedgerCommand extends Command
{
    protected $signature = 'ledger:backfill-harvests';

    protected $description = 'Rangkai data panen lama yang belum memiliki previous_hash ke dalam catatan hash-chain.';

    public function handle(BlockchainService $blockchain): int
    {
        $count = $blockchain->backfillLegacyHarvests();

        if ($count === 0) {
            $this->info('Tidak ada data panen lama yang perlu dirangkai. Semua panen sudah tercatat.');

            return self::SUCCESS;
        }

        $this->info("Berhasil merangkai {$count} data panen lama ke catatan digital berantai.");

        return self::SUCCESS;
    }
}
