<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Daftar pertanyaan self-assessment disimpan di database (sebelumnya di config/assessment.php),
 * sehingga bisa dikelola dan dijadikan relasi oleh jawaban pemasok.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('assessment_questions', function (Blueprint $table) {
            $table->id();
            $table->string('category', 30);                 // traceability | lingkungan | sosial
            $table->string('question_key', 60)->unique();   // kode unik pertanyaan, mis. tanpa_bakar
            $table->string('question', 255);                // teks pertanyaan
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true);
            $table->timestamps();

            $table->index(['category', 'sort_order']);
        });

        // Isi awal: 15 pertanyaan yang sebelumnya ada di config.
        $now = now();
        $order = 0;
        $rows = [];

        foreach ($this->defaults() as $category => $questions) {
            foreach ($questions as $key => $text) {
                $rows[] = [
                    'category'     => $category,
                    'question_key' => $key,
                    'question'     => $text,
                    'sort_order'   => ++$order,
                    'is_active'    => true,
                    'created_at'   => $now,
                    'updated_at'   => $now,
                ];
            }
        }

        DB::table('assessment_questions')->insert($rows);
    }

    public function down(): void
    {
        Schema::dropIfExists('assessment_questions');
    }

    private function defaults(): array
    {
        return [
            'traceability' => [
                'legalitas_lahan' => 'Kebun memiliki legalitas lahan (SHM/STDB/surat kepemilikan yang sah).',
                'koordinat_kebun' => 'Titik koordinat/batas kebun sudah dipetakan dan terdokumentasi.',
                'catatan_panen' => 'Hasil panen TBS dicatat secara rutin (tanggal, jumlah, asal blok).',
                'nota_pengiriman' => 'Setiap pengiriman TBS memiliki nota/dokumen yang dapat dilacak.',
                'asal_bibit' => 'Asal bibit/benih sawit diketahui dan bersertifikat.',
            ],
            'lingkungan' => [
                'tanpa_bakar' => 'Pembukaan/pembersihan lahan dilakukan tanpa pembakaran.',
                'tanpa_deforestasi' => 'Tidak ada pembukaan hutan/lahan gambut baru untuk kebun.',
                'pestisida_aman' => 'Pestisida/herbisida digunakan sesuai anjuran dan tidak memakai bahan terlarang.',
                'pupuk_berimbang' => 'Pemupukan dilakukan secara berimbang sesuai dosis rekomendasi.',
                'sempadan_air' => 'Area sempadan sungai/sumber air dilindungi (tidak ditanami/diracun).',
                'pengelolaan_limbah' => 'Limbah (kemasan pestisida, oli, pelepah) dikelola dengan benar.',
            ],
            'sosial' => [
                'apd_pekerja' => 'Pekerja kebun menggunakan alat pelindung diri (APD).',
                'tanpa_pekerja_anak' => 'Tidak mempekerjakan anak di bawah umur.',
                'anggota_kelompok' => 'Petani tergabung dalam koperasi/kelompok tani.',
                'sertifikasi' => 'Memiliki atau sedang mengikuti sertifikasi (ISPO/RSPO/ISCC).',
            ],
        ];
    }
};
