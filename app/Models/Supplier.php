<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Model Supplier untuk PBI 9 (Kelola Data Pemasok).
 */
class Supplier extends Model
{
    use HasFactory, SoftDeletes;

    public const STATUS_DRAFT = 'draft';

    public const STATUS_ACTIVE = 'active';

    public const STATUS_INACTIVE = 'inactive';

    public const TYPES = ['mandiri' => 'Mandiri', 'plasma' => 'Plasma', 'perusahaan' => 'Perusahaan'];

    public const STATUSES = ['draft' => 'Draft', 'active' => 'Aktif', 'inactive' => 'Nonaktif'];
    public const REQUIRED_PROFILE_FIELDS = [
        'name' => 'Nama usaha',
        'type' => 'Tipe pemasok',
        'address' => 'Alamat',
        'regency' => 'Kabupaten',
    ];

    protected $fillable = [
        'user_id', 'type', 'name', 'nik', 'npwp', 'nib', 'address', 'regency', 'phone', 'email',
        'status', 'deactivation_reason', 'deactivated_at',
    ];

    protected function casts(): array
    {
        return ['deactivated_at' => 'datetime'];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function lahans(): HasMany
    {
        return $this->hasMany(Lahan::class);
    }

    public function pengirimanTbs(): HasMany
    {
        return $this->hasMany(PengirimanTbs::class);
    }

    /** @deprecated Gunakan lahans() */
    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }

    public function selfAssessments(): HasMany
    {
        return $this->hasMany(SelfAssessment::class);
    }

    public function harvests(): HasMany
    {
        return $this->hasMany(Harvest::class);
    }

    public function latestSelfAssessment(): HasOne
    {
        return $this->hasOne(SelfAssessment::class)->latestOfMany();
    }

    public function statusLogs(): HasMany
    {
        return $this->hasMany(SupplierStatusLog::class)->latest('id');
    }

    public function scopeSearch(Builder $q, ?string $term): Builder
    {
        return $q->when($term, fn ($q) => $q->where('name', 'like', '%'.$term.'%'));
    }

    public function scopeOfType(Builder $q, ?string $type): Builder
    {
        return $q->when($type, fn ($q) => $q->where('type', $type));
    }

    public function scopeOfStatus(Builder $q, ?string $status): Builder
    {
        return $q->when($status, fn ($q) => $q->where('status', $status));
    }

    public function scopeActive(Builder $q): Builder
    {
        return $q->where('status', self::STATUS_ACTIVE);
    }

    public function scopeOperable(Builder $query): Builder
    {
        $currentDocument = function (Builder $documents, string $ownerColumn): void {
            $documents->whereNotExists(function ($newer) use ($ownerColumn) {
                $newer->selectRaw('1')
                    ->from('documents as newer_documents')
                    ->whereColumn('newer_documents.type', 'documents.type')
                    ->whereColumn('newer_documents.'.$ownerColumn, 'documents.'.$ownerColumn)
                    ->whereColumn('newer_documents.id', '>', 'documents.id');
            });
        };

        return $query
            ->where('status', self::STATUS_ACTIVE)
            ->where(function (Builder $q) use ($currentDocument) {
                $q->whereHas('lahans.documents', function (Builder $documents) use ($currentDocument) {
                    $currentDocument($documents, 'lahan_id');
                    $documents->where('status', 'approved')
                        ->whereNotNull('file_path')
                        ->where(function (Builder $expiry) {
                            $expiry->whereNull('expires_at')
                                ->orWhereDate('expires_at', '>=', today());
                        });
                })->orWhereHas('plots.documents', function (Builder $documents) use ($currentDocument) {
                    $documents->whereNull('documents.lahan_id');
                    $currentDocument($documents, 'plot_id');
                    $documents->where('status', 'approved')
                        ->whereNotNull('file_path')
                        ->where(function (Builder $expiry) {
                            $expiry->whereNull('expires_at')
                                ->orWhereDate('expires_at', '>=', today());
                        });
                });
            })
            ->whereDoesntHave('lahans.documents', function (Builder $documents) use ($currentDocument) {
                $currentDocument($documents, 'lahan_id');
                $documents->where(function (Builder $invalid) {
                    $invalid->where('status', '!=', 'approved')
                        ->orWhereNull('file_path')
                        ->orWhereDate('expires_at', '<', today());
                });
            })
            ->whereDoesntHave('plots.documents', function (Builder $documents) use ($currentDocument) {
                $documents->whereNull('documents.lahan_id');
                $currentDocument($documents, 'plot_id');
                $documents->where(function (Builder $invalid) {
                    $invalid->where('status', '!=', 'approved')
                        ->orWhereNull('file_path')
                        ->orWhereDate('expires_at', '<', today());
                });
            });
    }

    /**
     * Dipakai PBI lain (AC5): pemasok nonaktif tidak boleh membuat transaksi baru, misalnya
     * di PBI 12: abort_unless($supplier->isActive(), 403, 'Pemasok nonaktif.');
     */
    public function isActive(): bool
    {
        return $this->status === self::STATUS_ACTIVE && $this->hasValidCertification();
    }

    public function hasValidCertification(): bool
    {
        $documents = Document::query()
            ->where(function (Builder $query) {
                $query->whereHas('lahan', fn (Builder $lahans) => $lahans->where('supplier_id', $this->getKey()))
                    ->orWhereHas('plot', fn (Builder $plots) => $plots->where('supplier_id', $this->getKey()));
            })
            ->orderByDesc('documents.id')
            ->get()
            ->unique(function (Document $document): string {
                $owner = $document->lahan_id !== null
                    ? 'lahan:'.$document->lahan_id
                    : 'plot:'.$document->plot_id;

                return $owner.':'.$document->type;
            })
            ->values();

        return $documents->isNotEmpty()
            && $documents->every(fn (Document $document): bool => $document->status === 'approved'
                && filled($document->file_path)
                && ($document->expires_at === null || ! $document->expires_at->lt(today())));
    }

    /**
     * @return list<string>
     */
    public function missingProfileFields(): array
    {
        $missing = [];

        foreach (self::REQUIRED_PROFILE_FIELDS as $attribute => $label) {
            if (blank($this->{$attribute})) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function isProfileComplete(): bool
    {
        return $this->missingProfileFields() === [];
    }

    public function getTypeLabelAttribute(): string
    {
        return self::TYPES[$this->type] ?? ucfirst((string) $this->type);
    }

    public function getStatusLabelAttribute(): string
    {
        return self::STATUSES[$this->status] ?? ucfirst((string) $this->status);
    }

    /**
     * Daftar label field Profil Usaha wajib yang masih kosong.
     *
     * @return list<string>
     */
    public function missingProfileFields(): array
    {
        $missing = [];

        foreach (self::REQUIRED_PROFILE_FIELDS as $attribute => $label) {
            if (blank($this->{$attribute})) {
                $missing[] = $label;
            }
        }

        return $missing;
    }

    public function isProfileComplete(): bool
    {
        return $this->missingProfileFields() === [];
    }

    public function formattedLocation(): string
    {
        return implode(', ', array_filter(
            [(string) $this->address, (string) $this->regency],
            static fn (string $part): bool => trim($part) !== ''
        ));
    }
}
