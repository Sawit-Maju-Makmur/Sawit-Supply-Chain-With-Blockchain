<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Document extends Model
{
    use HasFactory;
    public const TYPES = [
        'SHM' => 'SHM',
        'STDB' => 'STDB',
        'HGU' => 'HGU',
        'ISPO' => 'ISPO',
        'RSPO' => 'RSPO',
        'ISCC' => 'ISCC',
        'SKT' => 'SKT',
    ];
    public const STATUSES = ['approved' => 'Disetujui', 'pending' => 'Menunggu', 'rejected' => 'Ditolak'];

    protected $fillable = [
        'lahan_id',
        'plot_id',
        'type',
        'file_path',
        'original_filename',
        'status',
        'expires_at',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'date',
            'reviewed_at' => 'datetime',
        ];
    }

    public function scopeCurrent(Builder $query): Builder
    {
        return $query->whereNotExists(function (QueryBuilder $newer): void {
            $newer->selectRaw('1')
                ->from('documents as newer_documents')
                ->whereColumn('newer_documents.type', 'documents.type')
                ->whereColumn('newer_documents.id', '>', 'documents.id')
                ->where(function (QueryBuilder $owner): void {
                    $owner->where(function (QueryBuilder $lahan): void {
                        $lahan->whereNotNull('documents.lahan_id')
                            ->whereColumn('newer_documents.lahan_id', 'documents.lahan_id');
                    })->orWhere(function (QueryBuilder $plot): void {
                        $plot->whereNull('documents.lahan_id')
                            ->whereNotNull('documents.plot_id')
                            ->whereNull('newer_documents.lahan_id')
                            ->whereColumn('newer_documents.plot_id', 'documents.plot_id');
                    });
                });
        });
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class);
    }

    /** @deprecated Gunakan lahan() */
    public function plot(): BelongsTo
    {
        return $this->belongsTo(Plot::class);
    }

    public function reviewedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }

}

