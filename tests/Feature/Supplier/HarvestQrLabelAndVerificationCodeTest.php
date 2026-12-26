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

    public function test_owner_can_download_a6_qr_pdf_with_expected_filename_and_label_content(): void
    {
        [$user, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);

        $response = $this->actingAs($user)
            ->get(route('pemasok.harvests.qr-pdf', $harvest));

        $response->assertOk();
        $response->assertHeader('content-type', 'application/pdf');
        $disposition = (string) $response->headers->get('content-disposition');
        $this->assertStringContainsString('QR-'.$harvest->kode_panen.'.pdf', $disposition);
        $this->assertStringStartsWith('%PDF-', $response->getContent());

        // Verifikasi isi HTML template PDF memuat kode verifikasi & tidak membocorkan data sensitif/token
        $service = new HarvestQrLabelService;
        $pdfHtml = view('supplier.harvests.qr-label-pdf', [
            'label' => $service->labelData($harvest->load('lahan')),
            'qrSvgDataUri' => $service->renderSvgDataUri($harvest),
        ])->render();

        $this->assertStringContainsString('SIPS Sawit · Sawit Maju Makmur', $pdfHtml);
        $this->assertStringContainsString('4827-1093', $pdfHtml);
        $this->assertStringContainsString('11.111,00 kg', $pdfHtml);
        $this->assertStringContainsString('14 Desember 2026', $pdfHtml);
        $this->assertStringContainsString('Kebun Blok Utara', $pdfHtml);
        $this->assertStringNotContainsString($harvest->qr_token, $pdfHtml);
        $this->assertStringNotContainsString('1401011234567890', $pdfHtml);
        $this->assertStringNotContainsString('Jl. Rahasia Pemasok No. 99', $pdfHtml);
    }

    public function test_other_supplier_and_other_roles_cannot_download_qr_pdf(): void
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

        $this->get(route('pemasok.harvests.qr-pdf', $harvest))
            ->assertRedirect(route('login'));

        $this->actingAs($otherSupplierUser)
            ->get(route('pemasok.harvests.qr-pdf', $harvest))
            ->assertNotFound();

        $this->actingAs($management)
            ->get(route('pemasok.harvests.qr-pdf', $harvest))
            ->assertForbidden();

        $this->actingAs($officer)
            ->get(route('pemasok.harvests.qr-pdf', $harvest))
            ->assertForbidden();

        $this->actingAs($exporter)
            ->get(route('pemasok.harvests.qr-pdf', $harvest))
            ->assertForbidden();
    }

    public function test_harvest_detail_page_shows_verification_code_dropdown_four_options_and_no_cdn(): void
    {
        [$user, , , $harvest] = $this->createSupplierHarvest(['kode_verifikasi' => '48271093']);

        $response = $this->actingAs($user)
            ->get(route('pemasok.harvests.show', $harvest));

        $response->assertOk()
            ->assertSee('4827-1093')
            ->assertSee('Salin kode')
            ->assertSee('Cetak / Unduh QR')
            ->assertSee('Cetak')
            ->assertSee('Langsung ke printer')
            ->assertSee('Unduh PDF')
            ->assertSee('Siap cetak, ukuran A6')
            ->assertSee('Unduh PNG')
            ->assertSee('Gambar resolusi tinggi')
            ->assertSee('Unduh JPG')
            ->assertSee('Gambar ukuran lebih kecil')
            ->assertSee('Salin URL Verifikasi')
            ->assertSee('14 Desember 2026')
            ->assertSee('catatan digital berantai (hash-chain) SIPS Sawit')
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
}
