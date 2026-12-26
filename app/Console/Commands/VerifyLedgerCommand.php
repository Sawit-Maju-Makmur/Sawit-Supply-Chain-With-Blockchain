<?php

namespace App\Console\Commands;

use App\Services\BlockchainService;
use Illuminate\Console\Command;

class VerifyLedgerCommand extends Command
{
    protected $signature = 'ledger:verify';

    protected $description = 'Periksa integritas rantai catatan digital (hash-chain) pada seluruh data panen.';

    public function handle(BlockchainService $blockchain): int
    {
        $result = $blockchain->verifyChain();

        $this->line('Pemeriksaan Integritas Catatan Digital Berantai (Hash-Chain) SIPS Sawit');
        $this->line('------------------------------------------------------------------------');
        $this->line('Total data panen           : '.$result['total']);
        $this->line('Cocok dengan catatan       : '.$result['matched']);
        $this->line('Berubah / rantai rusak     : '.$result['tampered']);
        $this->line('Belum tercatat dalam rantai: '.$result['unrecorded']);

        if (! empty($result['issues'])) {
            $this->newLine();
            $this->error('Ditemukan ketidaksesuaian pada catatan berikut:');
            foreach ($result['issues'] as $issue) {
                $this->line(sprintf(
                    '- [%s] Blok #%s: %s',
                    $issue['kode_panen'],
                    $issue['block_number'] ?? '-',
                    $issue['reason']
                ));
            }

            return self::FAILURE;
        }

        $this->newLine();
        $this->info('Seluruh catatan yang terangkai dinyatakan cocok dan berurutan.');

        return self::SUCCESS;
    }
}
