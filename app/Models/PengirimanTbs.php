<?php

namespace App\Models;

use App\Services\AssessmentService;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class PengirimanTbs extends Model
{
    use HasFactory;

    public const STATUSES = [
        'dipanen' => 'Dipanen',
        'dalam_perjalanan' => 'Dalam Perjalanan',
        'tiba_di_mill' => 'Tiba di Mill',
        'terverifikasi' => 'Terverifikasi',
    ];

    protected $table = 'pengiriman_tbs';

    protected $fillable = [
        'kode_batch',
        'harvest_id',
        'lahan_id',
        'supplier_id',
        'tanggal_panen',
        'berat_tbs_kg',
        'status_pengiriman',
        'waktu_berangkat',
        'waktu_tiba_mill',
        'nama_mill',
        'catatan_officer',
        'verified_by',
        'blockchain_tx',
        'blockchain_status',
        'blockchain_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_panen' => 'date',
            'berat_tbs_kg' => 'decimal:2',
            'waktu_berangkat' => 'datetime',
            'waktu_tiba_mill' => 'datetime',
        ];
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class);
    }

    public function harvest(): BelongsTo
    {
        return $this->belongsTo(Harvest::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function scanEvents(): HasMany
    {
        return $this->hasMany(PengirimanTbsScanEvent::class)->latest('scanned_at');
    }

    public function issues(): HasMany
    {
        return $this->hasMany(BatchIssue::class);
    }

    /**
     * Calculate weighted traceability progress from the shipment's current stage.
     *
     * @param  Collection<int, AssessmentCriterion>  $criteria
     * @return array{progress:int, score:?float, status:string, criteria:Collection<int, array{criterion:AssessmentCriterion, score:float}>}
     */
    public function traceabilityEvaluation(Collection $criteria, bool $supplierOperable): array
    {
        $progressByStatus = [
            'dipanen' => 25,
            'dalam_perjalanan' => 50,
            'tiba_di_mill' => 75,
            'terverifikasi' => 100,
        ];
        $progress = $progressByStatus[$this->status_pengiriman] ?? 0;

        // Delegate weighted calculation to AssessmentService, then adapt
        // the return shape for backward-compatible view consumption.
        $dbResult = AssessmentService::calculateFromCriteria($criteria, (float) $progress);
        $totalWeight = (float) $criteria->sum('weight');

        $weightedCriteria = $criteria->map(fn (AssessmentCriterion $criterion): array => [
            'criterion' => $criterion,
            'score' => round((float) $criterion->weight * $progress / 100, 2),
        ]);

        return [
            'progress' => $progress,
            'score' => $supplierOperable && $totalWeight > 0
                ? $dbResult['score']
                : null,
            'status' => ! $supplierOperable
                ? 'Diblokir: legalitas pemasok belum memenuhi syarat'
                : ($totalWeight <= 0
                    ? 'Belum ada kriteria traceability aktif'
                    : ($progress === 100 ? 'Terverifikasi' : 'Progres '.$progress.'%')),
            'criteria' => $weightedCriteria,
        ];
    }

    /**
     * Record this shipment to the blockchain layer.
     */
    public function recordToBlockchain(): void
    {
        (new BlockchainService())->recordShipmentStart($this);
    }

    public function getBlockchainStatusLabelAttribute(): string
    {
        return match ($this->blockchain_status) {
            'confirmed' => 'Dikonfirmasi',
            'pending' => 'Menunggu',
            'failed' => 'Gagal',
            default => ucfirst((string) $this->blockchain_status),
        };
    }
}
