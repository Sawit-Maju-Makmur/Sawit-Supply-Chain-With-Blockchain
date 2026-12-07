<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Query\Builder as QueryBuilder;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\DB;

class Document extends Model
{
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

    /**
     * Hanya ambil versi dokumen terbaru untuk setiap pasangan (lahan_id, type)
     * (serta fallback (plot_id, type) jika lahan_id bernilai null),
     * sehingga versi lama yang sudah tergantikan tidak ikut terhitung.
     */
    public function scopeCurrent(Builder $query): Builder
    {
        $table = $this->getTable();

        return $query->whereNotExists(function ($sub) use ($table) {
            $sub->select(DB::raw(1))
                ->from("{$table} as newer_docs")
                ->whereColumn('newer_docs.type', "{$table}.type")
                ->where(function ($owner) use ($table) {
                    $owner->where(function ($byLahan) use ($table) {
                        $byLahan->whereNotNull("{$table}.lahan_id")
                            ->whereColumn('newer_docs.lahan_id', "{$table}.lahan_id");
                    })->orWhere(function ($byPlot) use ($table) {
                        $byPlot->whereNull("{$table}.lahan_id")
                            ->whereNotNull("{$table}.plot_id")
                            ->whereNull('newer_docs.lahan_id')
                            ->whereColumn('newer_docs.plot_id', "{$table}.plot_id");
                    });
                })
                ->where(function ($latest) use ($table) {
                    $latest->whereColumn('newer_docs.created_at', '>', "{$table}.created_at")
                        ->orWhere(function ($tie) use ($table) {
                            $tie->whereColumn('newer_docs.created_at', '=', "{$table}.created_at")
                                ->whereColumn('newer_docs.id', '>', "{$table}.id");
                        })
                        ->orWhere(function ($nullTs) use ($table) {
                            $nullTs->whereNull("{$table}.created_at")
                                ->where(function ($n) use ($table) {
                                    $n->whereNotNull('newer_docs.created_at')
                                        ->orWhereColumn('newer_docs.id', '>', "{$table}.id");
                                });
                        });
                });
        });
    }
}

