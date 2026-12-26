<?php

namespace App\Models;

use App\Services\BlockchainService;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Str;

class Harvest extends Model
{
    public const BLOCKCHAIN_STATUSES = [
        'pending' => 'Menunggu',
        'confirmed' => 'Dikonfirmasi',
        'failed' => 'Gagal',
    ];

    public const JENIS_KOMODITAS = [
        'Tandan Buah Segar (TBS)' => 'Tandan Buah Segar (TBS)',
        'Minyak Sawit Mentah (CPO)' => 'Minyak Sawit Mentah (CPO)',
        'Palm Kernel' => 'Palm Kernel',
        'Lainnya' => 'Lainnya',
    ];

    protected $fillable = [
        'supplier_id',
        'lahan_id',
        'kode_panen',
        'jenis_komoditas',
        'jumlah_kg',
        'tanggal_panen',
        'keterangan',
        'tx_hash',
        'previous_hash',
        'block_number',
        'blockchain_status',
        'blockchain_confirmed_at',
        'qr_token',
        'kode_verifikasi',
    ];

    protected function casts(): array
    {
        return [
            'tanggal_panen' => 'date',
            'blockchain_confirmed_at' => 'datetime',
            'jumlah_kg' => 'float',
        ];
    }

    // ─── Relationships ───────────────────────────────────────────────────────

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class);
    }

    public function pengirimanTbs(): HasOne
    {
        return $this->hasOne(PengirimanTbs::class);
    }

    // ─── Boot: auto-generate kode_panen & qr_token ───────────────────────────

    protected static function booted(): void
    {
        static::creating(function (Harvest $harvest) {
            if (empty($harvest->kode_panen)) {
                $harvest->kode_panen = static::generateKodePanen();
            }
            if (empty($harvest->qr_token)) {
                $harvest->qr_token = Str::random(48);
            }
            if (empty($harvest->kode_verifikasi)) {
                $harvest->kode_verifikasi = static::generateKodeVerifikasi();
            }
        });
    }

    public static function generateKodeVerifikasi(): string
    {
        for ($attempt = 0; $attempt < 50; $attempt++) {
            $candidate = str_pad((string) random_int(0, 99_999_999), 8, '0', STR_PAD_LEFT);
            if (! static::query()->where('kode_verifikasi', $candidate)->exists()) {
                return $candidate;
            }
        }

        throw new \RuntimeException('Gagal membuat kode verifikasi panen yang unik.');
    }

    public static function normalizeKodeVerifikasi(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $compact = preg_replace('/[\s-]+/', '', trim($raw)) ?? '';

        return preg_match('/^\d{8}$/', $compact) === 1 ? $compact : null;
    }

    public static function formatKodeVerifikasi(?string $code): ?string
    {
        $normalized = static::normalizeKodeVerifikasi($code);
        if ($normalized === null) {
            return null;
        }

        return substr($normalized, 0, 4).'-'.substr($normalized, 4, 4);
    }

    private static function generateKodePanen(): string
    {
        $year = now()->format('Y');
        $count = static::whereYear('created_at', $year)->count() + 1;

        return sprintf('HRV-%s-%04d', $year, $count);
    }

    // ─── Blockchain simulation ────────────────────────────────────────────────

    /**
     * Simulasikan pencatatan ke blockchain (hash deterministik dari data panen).
     * Pada produksi, ganti dengan panggilan ke smart contract / Web3 library.
     */
    public function recordToBlockchain(): void
    {
        (new BlockchainService())->recordHarvest($this);
    }

    // ─── Accessors ────────────────────────────────────────────────────────────

    public function getBlockchainStatusLabelAttribute(): string
    {
        return self::BLOCKCHAIN_STATUSES[$this->blockchain_status] ?? ucfirst((string) $this->blockchain_status);
    }

    public function getQrUrlAttribute(): string
    {
        return route('harvest.verify', ['token' => $this->qr_token]);
    }

    public function getFormattedKodeVerifikasiAttribute(): string
    {
        return static::formatKodeVerifikasi($this->kode_verifikasi) ?? '-';
    }
}
