<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ReportLog extends Model
{
    protected $fillable = [
        'report_number',
        'report_type',
        'format',
        'filters',
        'user_id',
        'file_name',
        'record_count',
    ];

    protected $casts = [
        'filters' => 'array',
        'record_count' => 'integer',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
