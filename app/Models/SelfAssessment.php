<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class SelfAssessment extends Model
{
    protected $fillable = [
        'supplier_id',
        'user_id',
        'lahan_id',
        'assessment_version_id',
        'tahun_tanam',
        'total_score',
        'max_score',
        'percentage',
        'level',
        'catatan',
    ];

    protected $casts = [
        'answers' => 'array',
        'percentage' => 'decimal:2',
    ];

    public function supplier(): BelongsTo
    {
        return $this->belongsTo(Supplier::class);
    }

    public function lahan(): BelongsTo
    {
        return $this->belongsTo(Lahan::class);
    }

    public function assessmentVersion(): BelongsTo
    {
        return $this->belongsTo(AssessmentVersion::class);
    }

    public function answerRows(): HasMany
    {
        return $this->hasMany(SelfAssessmentAnswer::class);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Hitung skor, persentase, dan level kepatuhan dari jawaban.
     * Bila pertanyaan sudah dipetakan ke kriteria sustainability aktif,
     * persentase memakai bobot kriteria: sum((poin_diperoleh / poin_maks_kriteria) * bobot).
     * Bila belum dipetakan atau tidak ada bobot aktif, memakai perhitungan setara (kompatibel lama).
     *
     * @param  array<string,string>  $answers  contoh: ['tanpa_bakar' => 'ya']
     * @return array{total_score:int,max_score:int,percentage:float,level:string}
     */
    public static function calculate(array $answers): array
    {
        $options = config('assessment.options');
        $maxOptionScore = max(array_column($options, 'score'));
        $questions = AssessmentQuestion::active()->get(['question_key', 'assessment_criterion_id']);

        $total = 0;
        foreach ($questions as $question) {
            $total += $options[$answers[$question->question_key] ?? 'tidak']['score'] ?? 0;
        }

        $max = $questions->count() * $maxOptionScore;
        $percentage = $max > 0 ? round($total / $max * 100, 2) : 0.0;

        $activeCriteria = AssessmentCriterion::query()
            ->where('category', AssessmentCriterion::CATEGORY_SUSTAINABILITY)
            ->where('is_active', true)
            ->get(['id', 'weight'])
            ->keyBy('id');

        if ($activeCriteria->isNotEmpty() && $maxOptionScore > 0) {
            $grouped = $questions
                ->filter(fn ($q) => $q->assessment_criterion_id !== null && $activeCriteria->has($q->assessment_criterion_id))
                ->groupBy('assessment_criterion_id');

            if ($grouped->isNotEmpty()) {
                $weightedTotal = 0.0;
                foreach ($grouped as $criterionId => $criterionQuestions) {
                    $criterionMax = $criterionQuestions->count() * $maxOptionScore;
                    if ($criterionMax <= 0) {
                        continue;
                    }
                    $criterionEarned = 0;
                    foreach ($criterionQuestions as $q) {
                        $criterionEarned += $options[$answers[$q->question_key] ?? 'tidak']['score'] ?? 0;
                    }
                    $weight = (float) $activeCriteria[$criterionId]->weight;
                    $weightedTotal += ($criterionEarned / $criterionMax) * $weight;
                }
                $percentage = round(min(100.0, max(0.0, $weightedTotal)), 2);
            }
        }

        return [
            'total_score' => $total,
            'max_score'   => $max,
            'percentage'  => $percentage,
            'level'       => self::levelFor($percentage)['label'],
        ];
    }

    /**
     * Simpan satu pengisian formulir: baris self_assessments + satu baris
     * self_assessment_answers untuk setiap pertanyaan aktif.
     *
     * @param  array<string,mixed>   $attributes  supplier_id, lahan_id, user_id, tahun_tanam, catatan
     * @param  array<string,string>  $answers     ['question_key' => 'ya|sebagian|tidak']
     */
    public static function submit(array $attributes, array $answers): self
    {
        return DB::transaction(function () use ($attributes, $answers) {
            if (! array_key_exists('assessment_version_id', $attributes)) {
                $attributes['assessment_version_id'] = AssessmentVersion::query()
                    ->where('is_active', true)
                    ->value('id');
            }

            $assessment = self::create($attributes + self::calculate($answers));

            $options = config('assessment.options');
            $now = now();

            $rows = AssessmentQuestion::active()->ordered()->get()->map(function ($question) use ($assessment, $answers, $options, $now) {
                $answer = $answers[$question->question_key] ?? 'tidak';

                return [
                    'self_assessment_id'     => $assessment->id,
                    'assessment_question_id' => $question->id,
                    'answer'                 => $answer,
                    'score'                  => $options[$answer]['score'] ?? 0,
                    'created_at'             => $now,
                    'updated_at'             => $now,
                ];
            })->all();

            SelfAssessmentAnswer::insert($rows);

            return $assessment;
        });
    }

    /**
     * Jawaban dikelompokkan per kategori, urut sesuai config & nomor urut pertanyaan.
     * Memakai jawaban yang tersimpan, jadi tetap benar walau pertanyaan diubah belakangan.
     *
     * @return Collection<string, Collection<int, SelfAssessmentAnswer>>
     */
    public function answersByCategory(): Collection
    {
        $order = array_keys(config('assessment.categories'));

        return $this->answerRows()
            ->with('question')
            ->get()
            ->sortBy(function ($row) use ($order) {
                $position = array_search($row->question->category, $order, true);

                return ($position === false ? 99 : $position) * 100000 + $row->question->sort_order;
            })
            ->groupBy(fn ($row) => $row->question->category);
    }

    /** Ambil konfigurasi level (label, class, note) berdasarkan persentase. */
    public static function levelFor(float $percentage): array
    {
        $levels = config('assessment.levels');

        foreach ($levels as $level) {
            if ($percentage >= $level['min']) {
                return $level;
            }
        }

        return end($levels);
    }

    public function getLevelInfoAttribute(): array
    {
        return self::levelFor((float) $this->percentage);
    }

    /**
     * Nama petani diambil dari relasi supplier (kolom nama_petani telah dihapus dari tabel).
     */
    public function getNamaPetaniAttribute(): string
    {
        return $this->supplier?->name ?? '';
    }

    /**
     * Nama kebun diambil dari relasi lahan (kolom nama_kebun telah dihapus dari tabel).
     */
    public function getNamaKebunAttribute(): string
    {
        return $this->lahan?->nama_kebun ?? '';
    }

    /**
     * Lokasi diambil dari relasi lahan (kolom lokasi telah dihapus dari tabel).
     */
    public function getLokasiAttribute(): string
    {
        return $this->lahan?->lokasi ?? '';
    }

    /**
     * Luas lahan diambil dari relasi lahan (kolom luas_lahan telah dihapus dari tabel).
     */
    public function getLuasLahanAttribute(): float
    {
        return (float) ($this->lahan?->luas_ha ?? 0);
    }
}
