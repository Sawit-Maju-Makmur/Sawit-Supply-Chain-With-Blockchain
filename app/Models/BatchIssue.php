<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\SoftDeletes;

class BatchIssue extends Model
{
    use HasFactory, SoftDeletes;

    public const CATEGORIES = [
        'kualitas_buah' => 'Kualitas buah',
        'berat_tidak_sesuai' => 'Berat tidak sesuai',
        'kerusakan_kemasan' => 'Kerusakan kemasan',
        'keterlambatan' => 'Keterlambatan',
        'dokumen_tidak_sesuai' => 'Dokumen tidak sesuai',
        'lainnya' => 'Lainnya',
    ];

    public const SEVERITIES = [
        'rendah' => 'Rendah',
        'sedang' => 'Sedang',
        'tinggi' => 'Tinggi',
    ];

    public const STATUSES = [
        'open' => 'Terbuka',
        'diakui' => 'Diakui',
        'ditindaklanjuti' => 'Ditindaklanjuti',
    ];

    protected $fillable = [
        'pengiriman_tbs_id',
        'supplier_id',
        'reported_by',
        'category',
        'severity',
        'title',
        'description',
        'status',
        'supplier_response',
        'responded_at',
        'blockchain_tx',
        'blockchain_status',
        'blockchain_confirmed_at',
    ];

    protected function casts(): array
    {
        return [
            'responded_at' => 'datetime',
            'blockchain_confirmed_at' => 'datetime',
        ];
    }

    public function pengirimanTbs(): BelongsTo
    {
        return $this->belongsTo(PengirimanTbs::class);
    }

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function reporter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reported_by');
    }

    public function getCategoryLabelAttribute(): string
    {
        return self::CATEGORIES[$this->category] ?? ucfirst((string) $this->category);
    }

    public function getSeverityLabelAttribute(): string
    {
        return self::SEVERITIES[$this->severity] ?? ucfirst((string) $this->severity);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }
}
