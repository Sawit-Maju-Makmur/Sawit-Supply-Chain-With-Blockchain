<?php

namespace Tests\Feature\Ui;

use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use App\Services\HarvestQrLabelService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AppLoaderTest extends TestCase
{
    use RefreshDatabase;

    public function test_splash_is_disabled_automatically_in_testing_environment_while_progress_bar_is_present(): void
    {
        $this->assertFalse((bool) config('ui.splash'));

        $this->get('/')
            ->assertOk()
            ->assertSee('id="sips-nav-progress"', false)
            ->assertDontSee('id="sips-splash"', false);

        $this->get('/login')
            ->assertOk()
            ->assertSee('id="sips-nav-progress"', false)
            ->assertDontSee('id="sips-splash"', false);
    }

    public function test_main_layouts_render_splash_with_accessibility_and_noscript_when_config_enabled(): void
    {
        config(['ui.splash' => true]);

        // 1. Landing page
        $this->get('/')
            ->assertOk()
            ->assertSee('id="sips-splash"', false)
            ->assertSee('role="status"', false)
            ->assertSee('aria-label="Memuat SIPS Sawit"', false)
            ->assertSee('<noscript><style>#sips-splash{display:none!important;}</style></noscript>', false)
            ->assertSee('rel="preload" as="image"', false)
            ->assertSee('images/brand/logo-white.png', false)
            ->assertSee('Sistem Evaluasi Pemasok Kelapa Sawit Berkelanjutan')
            ->assertSee('id="sips-nav-progress"', false);

        // 2. Halaman autentikasi (login & registrasi)
        $this->get('/login')
            ->assertOk()
            ->assertSee('id="sips-splash"', false)
            ->assertSee('id="sips-nav-progress"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('id="sips-splash"', false)
            ->assertSee('id="sips-nav-progress"', false);

        // 3. Layout aplikasi setelah login
        $user = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);
        Supplier::factory()->create(['user_id' => $user->id]);

        $this->actingAs($user)
            ->get(route('pemasok.dashboard'))
            ->assertOk()
            ->assertSee('id="sips-splash"', false)
            ->assertSee('id="sips-nav-progress"', false);
    }

    public function test_splash_is_not_rendered_when_config_ui_splash_is_false(): void
    {
        config(['ui.splash' => false]);

        $this->get('/')
            ->assertOk()
            ->assertDontSee('id="sips-splash"', false)
            ->assertSee('id="sips-nav-progress"', false);
    }

    public function test_error_500_and_pdf_image_downloads_never_include_splash(): void
    {
        config(['ui.splash' => true]);

        // 1. Halaman error 500 tidak boleh memuat splash
        $error500Html = view('errors.500')->render();
        $this->assertStringNotContainsString('id="sips-splash"', $error500Html);
        $this->assertStringNotContainsString('sips_splash_seen', $error500Html);

        // 2. Unduhan PDF & gambar label QR + template PDF cetak tidak memuat splash
        $user = User::factory()->create([
            'role' => 'pemasok',
            'email_verified_at' => now(),
        ]);
        $supplier = Supplier::factory()->create(['user_id' => $user->id]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Loader Uji',
            'lokasi' => 'Kampar',
            'luas_ha' => 5.0,
            'status_lahan' => 'SHM',
        ]);
        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 1000,
            'tanggal_panen' => '2026-12-14',
        ]);

        $service = app(HarvestQrLabelService::class);
        $pdfHtml = view('supplier.harvests.qr-label-pdf', [
            'label' => $service->labelData($harvest->load('lahan')),
            'spec' => $service->spec(),
            'paper' => 'a6',
            'qrDataUri' => $service->renderPdfQrDataUri($harvest),
            'logoWhiteDataUri' => $service->logoWhiteDataUri(),
        ])->render();
        $this->assertStringNotContainsString('id="sips-splash"', $pdfHtml);
        $this->assertStringNotContainsString('id="sips-nav-progress"', $pdfHtml);

        $pdfResponse = $this->actingAs($user)->get(route('pemasok.harvests.qr-pdf', $harvest));
        $pdfResponse->assertOk();
        $pdfResponse->assertHeader('content-type', 'application/pdf');
        $this->assertStringNotContainsString('sips-splash', $pdfResponse->getContent());

        if ($service->isGdAvailable()) {
            $pngResponse = $this->actingAs($user)->get(route('pemasok.harvests.qr-png', $harvest));
            $pngResponse->assertOk();
            $pngResponse->assertHeader('content-type', 'image/png');
        }
    }
}
