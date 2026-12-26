<?php

namespace App\Services;

use App\Models\Harvest;
use App\Models\PengirimanTbs;
use App\Models\PengirimanTbsScanEvent;
use Illuminate\Support\Facades\DB;

/**
 * Layanan catatan digital berantai (hash-chain privat) milik sistem SIPS Sawit.
 *
 * Setiap panen dirangkai ke panen sebelumnya lewat kolom `previous_hash` dan
 * nomor urut `block_number` (1, 2, 3, ...), serta ditandatangani dengan
 * HMAC-SHA256 menggunakan APP_KEY agar perubahan data langsung terdeteksi.
 */
class BlockchainService
{
    public const GENESIS_HASH = '0x0000000000000000000000000000000000000000000000000000000000000000';

    public function buildHarvestPayload(Harvest $harvest, string $previousHash): string
    {
        $canonical = [
            'id' => (int) $harvest->id,
            'jenis_komoditas' => (string) $harvest->jenis_komoditas,
            'jumlah_kg' => number_format((float) $harvest->jumlah_kg, 2, '.', ''),
            'kode_panen' => (string) $harvest->kode_panen,
            'lahan_id' => (int) $harvest->lahan_id,
            'qr_token' => (string) $harvest->qr_token,
            'supplier_id' => (int) $harvest->supplier_id,
            'tanggal_panen' => $harvest->tanggal_panen?->toDateString() ?? '',
        ];

        ksort($canonical);

        return json_encode($canonical, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).'|'.$previousHash;
    }

    public function computeHarvestHash(Harvest $harvest, string $previousHash): string
    {
        $payload = $this->buildHarvestPayload($harvest, $previousHash);

        return '0x'.hash_hmac('sha256', $payload, (string) config('app.key'));
    }

    public function recordHarvest(Harvest $harvest): void
    {
        DB::transaction(function () use ($harvest): void {
            $previous = Harvest::query()
                ->whereNotNull('previous_hash')
                ->whereNotNull('tx_hash')
                ->where('id', '!=', $harvest->id)
                ->orderByRaw('LENGTH(block_number) DESC')
                ->orderByDesc('block_number')
                ->orderByDesc('id')
                ->lockForUpdate()
                ->first();

            $previousHash = $previous?->tx_hash ?? self::GENESIS_HASH;
            $nextBlockNumber = ($previous && is_numeric($previous->block_number))
                ? ((int) $previous->block_number + 1)
                : 1;

            $txHash = $this->computeHarvestHash($harvest, $previousHash);

            $harvest->update([
                'tx_hash' => $txHash,
                'previous_hash' => $previousHash,
                'block_number' => (string) $nextBlockNumber,
                'blockchain_status' => 'confirmed',
                'blockchain_confirmed_at' => now(),
            ]);
        });
    }

    /**
     * Verifikasi integritas satu data panen terhadap catatan hash-chain.
     *
     * @return array{
     *     status: 'matched'|'tampered'|'unrecorded',
     *     valid: bool,
     *     tone: 'success'|'danger'|'neutral',
     *     label: string,
     *     description: string,
     *     hash_matches: bool,
     *     link_matches: bool,
     *     expected_hash: ?string,
     *     actual_hash: ?string
     * }
     */
    public function verifyHarvestIntegrity(Harvest $harvest): array
    {
        if (empty($harvest->tx_hash) || empty($harvest->previous_hash)) {
            return [
                'status' => 'unrecorded',
                'valid' => false,
                'tone' => 'neutral',
                'label' => 'Belum tercatat dalam rantai',
                'description' => 'Data panen ini dicatat sebelum pencatatan berantai aktif atau belum dirangkai ke rantai.',
                'hash_matches' => false,
                'link_matches' => false,
                'expected_hash' => null,
                'actual_hash' => $harvest->tx_hash,
            ];
        }

        $expectedHash = $this->computeHarvestHash($harvest, (string) $harvest->previous_hash);
        $hashMatches = hash_equals($expectedHash, (string) $harvest->tx_hash);

        $linkMatches = false;
        if (is_numeric($harvest->block_number)) {
            $blockNumber = (int) $harvest->block_number;
            if ($blockNumber === 1) {
                $linkMatches = hash_equals(self::GENESIS_HASH, (string) $harvest->previous_hash);
            } elseif ($blockNumber > 1) {
                $prevBlock = Harvest::query()
                    ->whereNotNull('previous_hash')
                    ->whereNotNull('tx_hash')
                    ->where('block_number', (string) ($blockNumber - 1))
                    ->first();

                $linkMatches = $prevBlock !== null
                    && hash_equals((string) $prevBlock->tx_hash, (string) $harvest->previous_hash);
            }
        }

        if ($hashMatches && $linkMatches) {
            return [
                'status' => 'matched',
                'valid' => true,
                'tone' => 'success',
                'label' => 'Data cocok dengan catatan',
                'description' => 'Isi data panen dan tautan rantai cocok dengan catatan digital berantai (hash-chain) milik sistem SIPS Sawit.',
                'hash_matches' => true,
                'link_matches' => true,
                'expected_hash' => $expectedHash,
                'actual_hash' => (string) $harvest->tx_hash,
            ];
        }

        return [
            'status' => 'tampered',
            'valid' => false,
            'tone' => 'danger',
            'label' => 'Data berubah setelah dicatat',
            'description' => 'Hash data panen atau tautan ke blok sebelumnya tidak cocok dengan catatan asli sistem.',
            'hash_matches' => $hashMatches,
            'link_matches' => $linkMatches,
            'expected_hash' => $expectedHash,
            'actual_hash' => (string) $harvest->tx_hash,
        ];
    }

    /**
     * Periksa seluruh rantai catatan panen.
     *
     * @return array{
     *     total: int,
     *     matched: int,
     *     tampered: int,
     *     unrecorded: int,
     *     broken_links: int,
     *     issues: list<array{id: int, kode_panen: string, block_number: ?string, reason: string}>
     * }
     */
    public function verifyChain(): array
    {
        $all = Harvest::query()->orderBy('id')->get();
        $total = $all->count();
        $unrecorded = 0;
        $chained = [];

        foreach ($all as $harvest) {
            if (empty($harvest->tx_hash) || empty($harvest->previous_hash)) {
                $unrecorded++;
            } else {
                $chained[] = $harvest;
            }
        }

        usort($chained, static function (Harvest $a, Harvest $b): int {
            $blockA = is_numeric($a->block_number) ? (int) $a->block_number : PHP_INT_MAX;
            $blockB = is_numeric($b->block_number) ? (int) $b->block_number : PHP_INT_MAX;

            return $blockA !== $blockB ? ($blockA <=> $blockB) : ($a->id <=> $b->id);
        });

        $matched = 0;
        $tampered = 0;
        $brokenLinks = 0;
        $issues = [];
        $expectedPrevHash = self::GENESIS_HASH;
        $expectedBlock = 1;

        foreach ($chained as $harvest) {
            $expectedHash = $this->computeHarvestHash($harvest, (string) $harvest->previous_hash);
            $hashMatches = hash_equals($expectedHash, (string) $harvest->tx_hash);
            $blockMatches = is_numeric($harvest->block_number) && (int) $harvest->block_number === $expectedBlock;
            $linkMatches = hash_equals($expectedPrevHash, (string) $harvest->previous_hash) && $blockMatches;

            if ($hashMatches && $linkMatches) {
                $matched++;
            } else {
                $tampered++;
                if (! $linkMatches) {
                    $brokenLinks++;
                }

                $reasons = [];
                if (! $hashMatches) {
                    $reasons[] = 'hash data tidak cocok';
                }
                if (! $blockMatches) {
                    $reasons[] = 'nomor blok tidak berurutan (harapan #'.$expectedBlock.')';
                }
                if (! hash_equals($expectedPrevHash, (string) $harvest->previous_hash)) {
                    $reasons[] = 'previous_hash tidak cocok dengan blok sebelumnya';
                }

                $issues[] = [
                    'id' => (int) $harvest->id,
                    'kode_panen' => (string) $harvest->kode_panen,
                    'block_number' => $harvest->block_number,
                    'reason' => implode('; ', $reasons),
                ];
            }

            $expectedPrevHash = (string) $harvest->tx_hash;
            $expectedBlock++;
        }

        return [
            'total' => $total,
            'matched' => $matched,
            'tampered' => $tampered,
            'unrecorded' => $unrecorded,
            'broken_links' => $brokenLinks,
            'issues' => $issues,
        ];
    }

    /**
     * Rangkai data panen lama yang belum memiliki previous_hash ke ujung rantai.
     * Idempoten: data yang sudah memiliki previous_hash tidak disentuh.
     */
    public function backfillLegacyHarvests(): int
    {
        $legacy = Harvest::query()
            ->where(function ($query): void {
                $query->whereNull('previous_hash')
                    ->orWhere('previous_hash', '');
            })
            ->orderBy('id')
            ->get();

        $count = 0;
        foreach ($legacy as $harvest) {
            $this->recordHarvest($harvest);
            $count++;
        }

        return $count;
    }

    public function recordShipmentStart(PengirimanTbs $shipment): void
    {
        $payload = implode('|', [
            $shipment->kode_batch,
            $shipment->harvest_id,
            $shipment->supplier_id,
            $shipment->status_pengiriman,
            $shipment->waktu_berangkat?->toDateTimeString(),
        ]);

        $shipment->update([
            'blockchain_tx' => '0x'.hash_hmac('sha256', $payload, (string) config('app.key')),
            'blockchain_status' => 'confirmed',
            'blockchain_confirmed_at' => now(),
        ]);
    }

    public function recordScanEvent(PengirimanTbsScanEvent $scan): void
    {
        if ($scan->latitude === null || $scan->longitude === null) {
            return;
        }

        $payload = implode('|', [
            $scan->pengiriman_tbs_id,
            $scan->user_id,
            $scan->latitude,
            $scan->longitude,
            $scan->scanned_at?->toDateTimeString(),
        ]);

        $scan->update([
            'blockchain_tx' => '0x'.hash_hmac('sha256', $payload, (string) config('app.key')),
        ]);
    }

    public function simulateHarvest(array $data): array
    {
        $payload = implode('|', $data);

        return [
            'tx_hash' => '0x'.hash_hmac('sha256', $payload, (string) config('app.key')),
            'block_number' => (string) (Harvest::whereNotNull('previous_hash')->count() + 1),
            'blockchain_status' => 'confirmed',
            'blockchain_confirmed_at' => now(),
        ];
    }
}
