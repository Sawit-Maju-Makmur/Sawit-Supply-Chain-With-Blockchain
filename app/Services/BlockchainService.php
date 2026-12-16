<?php

namespace App\Services;

use App\Models\Harvest;
use App\Models\BatchIssue;
use App\Models\PengirimanTbs;
use App\Models\PengirimanTbsScanEvent;

/**
 * Centralised blockchain-recording layer.
 *
 * Currently simulates on-chain recording via deterministic SHA-256 hashes
 * seeded with config('app.key'). In production, replace the private
 * simulate* methods with real Web3/smart-contract calls.
 *
 * Previously only Harvest recorded to blockchain; shipment events were
 * off-chain. This service unifies both.
 */
class BlockchainService
{
    public function recordBatchIssue(BatchIssue $issue): void
    {
        $payload = implode('|', [
            $issue->id,
            $issue->pengirimanTbs->kode_batch,
            $issue->category,
            $issue->severity,
            $issue->created_at?->toDateTimeString(),
        ]);

        $issue->update([
            'blockchain_tx' => '0x'.hash('sha256', $payload.config('app.key')),
            'blockchain_status' => 'confirmed',
            'blockchain_confirmed_at' => now(),
        ]);
    }

    public function recordHarvest(Harvest $harvest): void
    {
        $payload = implode('|', [
            $harvest->kode_panen,
            $harvest->supplier_id,
            $harvest->lahan_id,
            $harvest->jenis_komoditas,
            $harvest->jumlah_kg,
            $harvest->tanggal_panen?->toDateString(),
        ]);

        $harvest->update([
            'tx_hash' => '0x'.hash('sha256', $payload.config('app.key')),
            'block_number' => random_int(18_000_000, 20_000_000),
            'blockchain_status' => 'confirmed',
            'blockchain_confirmed_at' => now(),
        ]);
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
            'blockchain_tx' => '0x'.hash('sha256', $payload.config('app.key')),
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
            'blockchain_tx' => '0x'.hash('sha256', $payload.config('app.key')),
        ]);
    }

    public function simulateHarvest(array $data): array
    {
        $payload = implode('|', $data);

        return [
            'tx_hash' => '0x'.hash('sha256', $payload.config('app.key')),
            'block_number' => random_int(18_000_000, 20_000_000),
            'blockchain_status' => 'confirmed',
            'blockchain_confirmed_at' => now(),
        ];
    }
}
