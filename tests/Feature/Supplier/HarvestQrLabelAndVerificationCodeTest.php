<?php

namespace Tests\Feature\Supplier;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\BlockchainService;
use App\Services\HarvestQrLabelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\RateLimiter;
use Tests\TestCase;

class HarvestQrLabelAndVerificationCodeTest extends TestCase
{
    use RefreshDatabase;

    private function createSupplierHarvest(array $harvestOverrides = []): array
    {
        $user = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);

        $supplier = Supplier::factory()->create([
            'user_id' => $user->id,
            'name' => 'Koperasi Sawit Sejahtera',
            'status' => Supplier::STATUS_ACTIVE,
            'nik' => '1401011234567890',
            'npwp' => '12.345.678.9-012.000',
            'address' => 'Jl. Rahasia Pemasok No. 99',
        ]);

        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Blok Utara',
            'lokasi' => 'Kampar, Riau',
            'luas_ha' => 12.5,
            'status_lahan' => 'SHM',
        ]);

        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'file_path' => 'legal-documents/shm.pdf',
        ]);

        $harvest = Harvest::create(array_merge([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 11111.00,
            'tanggal_panen' => '2026-12-14',
            'blockchain_status' => 'pending',
        ], $harvestOverrides));

        return [$user, $supplier, $lahan, $harvest];
    }

    public function test_new_harvest_automatically_receives_unique_8_digit_verification_code(): void
    {
        [, , , $first] = $this->createSupplierHarvest();
        [, , , $second] = $this->createSupplierHarvest();

        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $first->kode_verifikasi);
        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $second->kode_verifikasi);
        $this->assertNotSame($first->kode_verifikasi, $second->kode_verifikasi);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{4}$/', $first->formatted_kode_verifikasi);
    }

    public function test_fill_verification_codes_command_fills_missing_preserves_existing_and_is_idempotent(): void
    {
        [, , , $existing] = $this->createSupplierHarvest(['kode_verifikasi' => '01234567']);
        [, , , $missing] = $this->createSupplierHarvest();

        DB::table('harvests')->where('id', $missing->id)->update(['kode_verifikasi' => null]);

        $this->artisan('harvests:fill-verification-codes')
            ->expectsOutputToContain('1 data panen')
            ->assertSuccessful();

        $existing->refresh();
        $missing->refresh();

        $this->assertSame('01234567', $existing->kode_verifikasi);
        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $missing->kode_verifikasi);

        // Idempoten saat dijalankan kedua kali
        $this->artisan('harvests:fill-verification-codes')
            ->expectsOutputToContain('sudah memiliki kode verifikasi')
            ->assertSuccessful();

        $this->assertSame('01234567', $existing->fresh()->kode_verifikasi);
        $this->assertSame($missing->kode_verifikasi, $missing->fresh()->kode_verifikasi);
    }

    public function test_filling_verification_code_keeps_hash_chain_ledger_integrity_matched(): void
    {
        [, , , $harvest] = $this->createSupplierHarvest();
        DB::table('harvests')->where('id', $harvest->id)->update(['kode_verifikasi' => null]);
        $harvest->refresh();

        $blockchain = new BlockchainService;
        $blockchain->recordHarvest($harvest);
        $harvest->refresh();

        $this->assertSame('matched', $blockchain->verifyHarvestIntegrity($harvest)['status']);

        // Isi kode_verifikasi setelah tercatat di hash-chain
        $this->artisan('harvests:fill-verification-codes')->assertSuccessful();

        $harvest->refresh();
        $this->assertMatchesRegularExpression('/^\d{8}$/', (string) $harvest->kode_verifikasi);

        $integrity = $blockchain->verifyHarvestIntegrity($harvest);
        $this->assertSame('matched', $integrity['status']);
        $this->assertSame('Data cocok dengan catatan', $integrity['label']);
    }

    private function countPdfPages(string $pdfBinary): int
    {
        return (int) preg_match_all('/\/Type\s*\/Page\b(?!s)/', $pdfBinary);
    }

    public function test_owner_can_download_a6_and_a4_qr_pdf_single_page_inline_and_attachment(): void
    {
        [$user, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);

        // 1. Unduh PDF A6 (bawaan, attachment) -> tepat 1 halaman
        $a6Response = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-pdf', $harvest));

        $a6Response->assertOk();
        $a6Response->assertHeader('content-type', 'application/pdf');
        $a6Disposition = (string) $a6Response->headers->get('content-disposition');
        $this->assertStringContainsString('attachment', strtolower($a6Disposition));
        $this->assertStringContainsString('QR-'.$harvest->kode_panen.'.pdf', $a6Disposition);
        $this->assertStringStartsWith('%PDF-', $a6Response->getContent());
        $this->assertSame(1, $this->countPdfPages($a6Response->getContent()), 'PDF A6 harus tepat 1 halaman');

        // 2. Mode inline (untuk tombol Cetak di tab baru)
        $inlineResponse = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-pdf', ['harvest' => $harvest, 'inline' => 1, 'paper' => 'a6']));

        $inlineResponse->assertOk();
        $inlineResponse->assertHeader('content-type', 'application/pdf');
        $inlineDisposition = (string) $inlineResponse->headers->get('content-disposition');
        $this->assertStringContainsString('inline', strtolower($inlineDisposition));
        $this->assertStringContainsString('QR-'.$harvest->kode_panen.'.pdf', $inlineDisposition);
        $this->assertSame(1, $this->countPdfPages($inlineResponse->getContent()), 'PDF inline A6 harus tepat 1 halaman');

        // 3. PDF A4 (label A6 + garis potong) -> tepat 1 halaman
        $a4Response = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-pdf', ['harvest' => $harvest, 'paper' => 'a4']));

        $a4Response->assertOk();
        $a4Response->assertHeader('content-type', 'application/pdf');
        $this->assertSame(1, $this->countPdfPages($a4Response->getContent()), 'PDF A4 harus tepat 1 halaman');

        // 4. Verifikasi isi HTML template PDF memuat identitas PT Sawit Maju Makmur & kode verifikasi tanpa bocor data sensitif
        $service = new HarvestQrLabelService;
        $pdfHtml = view('supplier.harvests.qr-label-pdf', [
            'label' => $service->labelData($harvest->load('lahan')),
            'spec' => $service->spec(),
            'paper' => 'a6',
            'qrDataUri' => $service->renderPdfQrDataUri($harvest),
            'logoWhiteDataUri' => $service->logoWhiteDataUri(),
        ])->render();

        $this->assertStringContainsString('SIPS Sawit', $pdfHtml);
        $this->assertStringContainsString('PT Sawit Maju Makmur', $pdfHtml);
        $this->assertStringContainsString('LABEL VERIFIKASI HASIL PANEN', $pdfHtml);
        $this->assertStringContainsString('4827-1093', $pdfHtml);
        $this->assertStringContainsString('11.111,00 kg', $pdfHtml);
        $this->assertStringContainsString('14 Desember 2026', $pdfHtml);
        $this->assertStringContainsString('Kebun Blok Utara', $pdfHtml);
        $this->assertStringContainsString('Dicetak:', $pdfHtml);
        $this->assertStringNotContainsString($harvest->qr_token, $pdfHtml);
        $this->assertStringNotContainsString('1401011234567890', $pdfHtml);
        $this->assertStringNotContainsString('Jl. Rahasia Pemasok No. 99', $pdfHtml);
    }

    public function test_owner_can_download_server_rendered_png_and_jpg_at_300_dpi(): void
    {
        [$user, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);

        $pngResponse = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-png', $harvest));

        $pngResponse->assertOk();
        $pngResponse->assertHeader('content-type', 'image/png');
        $this->assertStringContainsString('QR-'.$harvest->kode_panen.'.png', (string) $pngResponse->headers->get('content-disposition'));
        $pngInfo = getimagesizefromstring($pngResponse->getContent());
        $this->assertIsArray($pngInfo);
        $this->assertSame(1240, $pngInfo[0]);
        $this->assertSame(1748, $pngInfo[1]);

        $jpgResponse = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-jpg', $harvest));

        $jpgResponse->assertOk();
        $jpgResponse->assertHeader('content-type', 'image/jpeg');
        $this->assertStringContainsString('QR-'.$harvest->kode_panen.'.jpg', (string) $jpgResponse->headers->get('content-disposition'));
        $jpgInfo = getimagesizefromstring($jpgResponse->getContent());
        $this->assertIsArray($jpgInfo);
        $this->assertSame(1240, $jpgInfo[0]);
        $this->assertSame(1748, $jpgInfo[1]);
    }

    public function test_other_supplier_and_other_roles_cannot_download_qr_pdf_or_images(): void
    {
        [, , , $harvest] = $this->createSupplierHarvest();

        $otherSupplierUser = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);
        Supplier::factory()->create(['user_id' => $otherSupplierUser->id]);

        $management = User::factory()->create(['role' => 'management', 'email_verified_at' => now()]);
        $officer = User::factory()->create(['role' => 'sustainability_officer', 'email_verified_at' => now()]);
        $exporter = User::factory()->create(['role' => 'eksportir_importir', 'email_verified_at' => now()]);

        foreach (['pemasok.harvests.qr-pdf', 'pemasok.harvests.qr-png', 'pemasok.harvests.qr-jpg'] as $routeName) {
            $url = route($routeName, $harvest);

            $this->get($url)->assertRedirect(route('login'));
        }

        foreach (['pemasok.harvests.qr-pdf', 'pemasok.harvests.qr-png', 'pemasok.harvests.qr-jpg'] as $routeName) {
            $url = route($routeName, $harvest);

            $this->actingAs($otherSupplierUser)->get($url)->assertNotFound();
            $this->actingAs($management)->get($url)->assertForbidden();
            $this->actingAs($officer)->get($url)->assertForbidden();
            $this->actingAs($exporter)->get($url)->assertForbidden();
        }
    }

    public function test_harvest_detail_page_shows_verification_code_dropdown_four_options_no_print_sheet_and_no_cdn(): void
    {
        [$user, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);

        $response = $this->actingAs($user)
            ->get(route('pemasok.harvests.show', $harvest));

        $response->assertOk()
            ->assertSee('4827-1093')
            ->assertSee('Salin kode')
            ->assertSee('Cetak / Unduh QR')
            ->assertSee('Ukuran kertas')
            ->assertSee('Cetak')
            ->assertSee('Buka PDF di tab baru (A6, 1 halaman)')
            ->assertSee('Unduh PDF')
            ->assertSee('Siap cetak, ukuran A6')
            ->assertSee('Unduh PNG')
            ->assertSee('Unduh JPG')
            ->assertSee('Salin URL Verifikasi')
            ->assertSee('14 Desember 2026')
            ->assertSee('catatan digital berantai (hash-chain) SIPS Sawit')
            ->assertSee('inline=1', false)
            ->assertSee('target="_blank"', false)
            ->assertDontSee('qr-print-sheet', false)
            ->assertDontSee('@media print', false)
            ->assertDontSee('cdn.jsdelivr.net', false)
            ->assertDontSee('Token:');
    }

    public function test_exporter_can_open_batch_by_8_digit_code_long_token_and_full_url(): void
    {
        [, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);
        $exporter = User::factory()->create([
            'role' => 'eksportir_importir',
            'email_verified_at' => now(),
        ]);

        // 1. Kode 8 digit dengan tanda hubung
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => '4827-1093']))
            ->assertRedirect(route('eksportir.scan.qr', $harvest->qr_token));

        // 2. Kode 8 digit tanpa tanda hubung
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => '48271093']))
            ->assertRedirect(route('eksportir.scan.qr', $harvest->qr_token));

        // 3. Kode 8 digit dengan spasi
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => '4827 1093']))
            ->assertRedirect(route('eksportir.scan.qr', $harvest->qr_token));

        // 4. Token panjang lama
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => $harvest->qr_token]))
            ->assertRedirect(route('eksportir.scan.qr', $harvest->qr_token));

        // 5. URL verifikasi lengkap dari aplikasi sendiri
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => $harvest->qr_url]))
            ->assertRedirect(route('eksportir.scan.qr', $harvest->qr_token));
    }

    public function test_exporter_unknown_code_or_foreign_url_shows_friendly_error_instead_of_404(): void
    {
        [, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);
        $exporter = User::factory()->create([
            'role' => 'eksportir_importir',
            'email_verified_at' => now(),
        ]);

        $expectedMsg = 'Kode tidak dikenali. Pastikan kode atau QR berasal dari sistem SIPS Sawit ini, lalu periksa kembali.';

        // Kode 8 digit tidak ada di database -> redirect ke form dengan pesan ramah + old input
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => '9999-8888']))
            ->assertRedirect(route('eksportir.scan.form'))
            ->assertSessionHasErrors(['token' => $expectedMsg])
            ->assertSessionHasInput('token', '9999-8888');

        // Akses langsung /eksportir/verifikasi-panen/{tidakada} tidak memunculkan 404
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.qr', 'token-tidak-dikenali-12345'))
            ->assertRedirect(route('eksportir.scan.form'))
            ->assertSessionHasErrors(['token' => $expectedMsg]);

        // URL domain asing ditolak
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => 'https://evil.example/verifikasi-panen/'.$harvest->qr_token]))
            ->assertRedirect(route('eksportir.scan.form'))
            ->assertSessionHasErrors(['token' => $expectedMsg]);

        // Halaman form menampilkan tombol Pindai Ulang saat ada error
        $this->actingAs($exporter)
            ->withSession(['errors' => new \Illuminate\Support\ViewErrorBag])
            ->get(route('eksportir.scan.form'))
            ->assertOk()
            ->assertSee('Atau masukkan kode verifikasi')
            ->assertSee('Contoh: 4827-1093')
            ->assertSee('inputmode="numeric"', false);
    }

    public function test_exporter_8_digit_code_lookup_is_rate_limited(): void
    {
        $exporter = User::factory()->create([
            'role' => 'eksportir_importir',
            'email_verified_at' => now(),
        ]);

        RateLimiter::clear('exporter-qr-code-lookup:'.$exporter->id);

        for ($i = 1; $i <= 10; $i++) {
            $code = str_pad((string) (10000000 + $i), 8, '0', STR_PAD_LEFT);
            $this->actingAs($exporter)
                ->get(route('eksportir.scan.form', ['token' => $code]))
                ->assertRedirect(route('eksportir.scan.form'))
                ->assertSessionHasErrors('token');
        }

        // Percobaan ke-11 dalam 1 menit dibatasi oleh RateLimiter
        $this->actingAs($exporter)
            ->get(route('eksportir.scan.form', ['token' => '9999-0000']))
            ->assertRedirect(route('eksportir.scan.form'))
            ->assertSessionHasErrors('token');

        $this->assertStringContainsString(
            'Terlalu banyak percobaan',
            (string) session('errors')->first('token')
        );
    }

    public function test_when_gd_is_unavailable_detail_uses_browser_mode_server_images_return_503_and_pdf_stays_single_page(): void
    {
        [$user, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '96303025']);

        $otherSupplierUser = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);
        Supplier::factory()->create(['user_id' => $otherSupplierUser->id]);

        $this->partialMock(HarvestQrLabelService::class, function ($mock): void {
            $mock->shouldReceive('isGdAvailable')->andReturn(false);
        });

        // 1. Halaman detail panen otomatis memakai mode browser + memuat spesifikasi label (tanpa pesan teknis)
        $showResponse = $this->actingAs($user)
            ->get(route('pemasok.harvests.show', $harvest));

        $showResponse->assertOk()
            ->assertSee('data-qr-image-mode="browser"', false)
            ->assertSee('data-qr-spec=', false)
            ->assertSee('data-qr-label=', false)
            ->assertSee('9630-3025')
            ->assertSee('Unduh PNG')
            ->assertSee('Unduh JPG')
            ->assertDontSee('ext-gd')
            ->assertDontSee('php.ini');

        // 2. Route PNG dan JPG server tidak menghasilkan 500 -> mengembalikan 503 dengan pesan jelas
        $pngResponse = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-png', $harvest));
        $pngResponse->assertStatus(503);

        $jpgResponse = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-jpg', $harvest));
        $jpgResponse->assertStatus(503);

        // Kepemilikan tetap dicek lebih dulu sebelum 503
        $this->actingAs($otherSupplierUser)
            ->get(route('pemasok.harvests.qr-png', $harvest))
            ->assertNotFound();

        // 3. PDF A6 & A4 tetap application/pdf, tepat 1 halaman, menggunakan SVG QR & JPEG logo (tanpa PNG/GD)
        $a6Pdf = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-pdf', ['harvest' => $harvest, 'paper' => 'a6']));

        $a6Pdf->assertOk();
        $a6Pdf->assertHeader('content-type', 'application/pdf');
        $this->assertStringStartsWith('%PDF-', $a6Pdf->getContent());
        $this->assertSame(1, $this->countPdfPages($a6Pdf->getContent()), 'PDF A6 tanpa GD harus tepat 1 halaman');

        $a4Pdf = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-pdf', ['harvest' => $harvest, 'paper' => 'a4']));

        $a4Pdf->assertOk();
        $a4Pdf->assertHeader('content-type', 'application/pdf');
        $this->assertSame(1, $this->countPdfPages($a4Pdf->getContent()), 'PDF A4 tanpa GD harus tepat 1 halaman');

        // Pastikan HTML PDF tanpa GD memakai SVG data URI untuk QR dan JPEG data URI untuk logo (bukan PNG)
        /** @var HarvestQrLabelService $service */
        $service = app(HarvestQrLabelService::class);
        $qrDataUri = $service->renderPdfQrDataUri($harvest);
        $logoDataUri = $service->logoWhiteDataUri();

        $this->assertStringStartsWith('data:image/svg+xml;base64,', $qrDataUri);
        $this->assertStringStartsWith('data:image/jpeg;base64,', $logoDataUri);
    }
}
