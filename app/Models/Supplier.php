<?php

namespace App\Models;

use App\Services\DocumentEligibilityService;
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

    public function batchIssues(): HasMany
    {
        return $this->hasMany(BatchIssue::class);
    }

    /** @deprecated Gunakan lahans() */
    public function plots(): HasMany
    {
        return $this->hasMany(Plot::class);
    }

    /**
     * All land resources (lahan + plot) owned by this supplier.
     * Unifies the Lahan/Plot silo so consumers don't need to check both.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, Lahan|Plot>
     */
    public function landResources()
    {
        return $this->lahans()->get()->concat($this->plots()->get());
    }

    /**
     * All documents attached to any land resource of this supplier.
     */
    public function landDocuments()
    {
        return Document::query()
            ->where(function ($q) {
                $q->whereHas('lahan', fn ($l) => $l->where('supplier_id', $this->getKey()))
                  ->orWhereHas('plot', fn ($p) => $p->where('supplier_id', $this->getKey()));
            })
            ->get();
    }

    /**
     * Total count of land resources (lahan + plot).
     */
    public function landCount(): int
    {
        return (int) $this->lahans()->count() + (int) $this->plots()->count();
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
        return (new DocumentEligibilityService())->scopeOperable($query);
    }

    /**
     * Dipakai PBI lain (AC5): pemasok nonaktif tidak boleh membuat transaksi baru, misalnya
     * di PBI 12: abort_unless($supplier->isActive(), 403, 'Pemasok nonaktif.');
     */
    public function isActive(): bool
    {
        return (new DocumentEligibilityService())->isSupplierOperable($this);
    }

    public function hasValidCertification(): bool
    {
        return (new DocumentEligibilityService())->hasValidCertification($this);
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

    public function formattedLocation(): string
    {
        return implode(', ', array_filter(
            [(string) $this->address, (string) $this->regency],
            static fn (string $part): bool => trim($part) !== ''
        ));
    }
}
