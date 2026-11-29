<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class PengirimanTbsScanEvent extends Model
{
    protected $fillable = [
        'user_id',
        'latitude',
        'longitude',
        'accuracy_m',
        'scanned_at',
    ];

    protected function casts(): array
    {
        return [
            'latitude' => 'decimal:7',
            'longitude' => 'decimal:7',
            'accuracy_m' => 'decimal:2',
            'scanned_at' => 'datetime',
        ];
    }

    public function pengirimanTbs(): BelongsTo
    {
        return $this->belongsTo(PengirimanTbs::class);
    }

    public function scanner(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }
}
