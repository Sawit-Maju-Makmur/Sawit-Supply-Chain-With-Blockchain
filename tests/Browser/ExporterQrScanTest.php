<?php

namespace Tests\Browser;

use App\Models\Document;
use App\Models\Harvest;
use App\Models\Lahan;
use App\Models\Supplier;
use App\Models\User;
use Laravel\Dusk\Browser;
use Spatie\Permission\Models\Role;
use Tests\DuskTestCase;

/**
 * Pengujian Dusk untuk halaman Pindai QR Panen (/eksportir/scan-qr).
 *
 * Untuk menjalankan tes kamera pada Chrome headless/CI, tambahkan argumen
 * Chrome di DuskTestCase::driver():
 *   --use-fake-ui-for-media-stream
 *   --use-fake-device-for-media-stream
 */
class ExporterQrScanTest extends DuskTestCase
{
    private function createUserWithRole(string $role, string $emailPrefix): User
    {
        $user = User::factory()->create([
            'email' => $emailPrefix.'_'.uniqid().'@sawit.test',
            'role' => $role,
            'email_verified_at' => now(),
        ]);

        if (class_exists(Role::class)) {
            Role::findOrCreate($role, 'web');
            $user->assignRole($role);
        }

        return $user;
    }

    private function createHarvestBatch(): Harvest
    {
        $supplier = Supplier::factory()->create(['status' => Supplier::STATUS_ACTIVE]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Dusk QR',
            'lokasi' => 'Kampar',
            'luas_ha' => 4.5,
            'status_lahan' => 'SHM',
        ]);
        Document::create([
            'lahan_id' => $lahan->id,
            'type' => 'SHM',
            'status' => 'approved',
            'file_path' => 'legal-documents/dusk-shm.pdf',
        ]);

        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 750,
            'tanggal_panen' => today(),
        ]);

        $harvest->pengirimanTbs()->create([
            'kode_batch' => 'TBS-DUSK-'.substr($harvest->qr_token, 0, 6),
            'lahan_id' => $lahan->id,
            'supplier_id' => $supplier->id,
            'tanggal_panen' => $harvest->tanggal_panen,
            'berat_tbs_kg' => $harvest->jumlah_kg,
            'status_pengiriman' => 'dalam_perjalanan',
        ]);

        return $harvest;
    }

    public function test_scan_page_is_accessible_for_exporter_and_forbidden_for_other_roles(): void
    {
        $exporter = $this->createUserWithRole('eksportir_importir', 'dusk_exporter');
        $pemasok = $this->createUserWithRole('pemasok', 'dusk_pemasok');

        $this->browse(function (Browser $browser) use ($exporter, $pemasok): void {
            $browser->loginAs($exporter)
                ->visit('/eksportir/scan-qr')
                ->assertSee('Pindai QR Panen')
                ->assertPresent('@qr-start-camera')
                ->assertPresent('@qr-photo-input')
                ->assertPresent('@qr-token-input')
                ->logout();

            $browser->loginAs($pemasok)
                ->visit('/eksportir/scan-qr')
                ->assertSee('403')
                ->logout();
        });
    }

    public function test_manual_token_opens_batch_detail_and_invalid_token_shows_error(): void
    {
        $exporter = $this->createUserWithRole('eksportir_importir', 'dusk_exporter_token');
        $harvest = $this->createHarvestBatch();

        $this->browse(function (Browser $browser) use ($exporter, $harvest): void {
            $browser->loginAs($exporter)
                ->visit('/eksportir/scan-qr')
                ->type('@qr-token-input', 'token tidak valid!')
                ->click('@qr-token-submit')
                ->assertPathIs('/eksportir/scan-qr')
                ->assertPresent('@qr-validation-error')
                ->clear('@qr-token-input')
                ->type('@qr-token-input', $harvest->qr_token)
                ->click('@qr-token-submit')
                ->assertPathIs('/eksportir/verifikasi-panen/'.$harvest->qr_token)
                ->assertSee($harvest->kode_panen)
                ->logout();
        });
    }

    public function test_opening_camera_starts_video_element_with_fake_media_stream(): void
    {
        $exporter = $this->createUserWithRole('eksportir_importir', 'dusk_exporter_cam');

        $this->browse(function (Browser $browser) use ($exporter): void {
            $browser->loginAs($exporter)
                ->visit('/eksportir/scan-qr')
                ->click('@qr-start-camera')
                ->waitFor('@qr-stop-camera', 10)
                ->assertVisible('@qr-camera-video')
                ->assertScript("Boolean(document.getElementById('qr-camera')?.srcObject)", true)
                ->assertScript("document.getElementById('camera-status')?.dataset.tone !== 'danger'", true)
                ->click('@qr-stop-camera')
                ->waitUntilMissing('@qr-stop-camera', 5)
                ->assertScript("document.getElementById('qr-camera')?.srcObject === null", true)
                ->logout();
        });
    }

    public function test_exporter_can_open_batch_by_entering_8_digit_verification_code(): void
    {
        $exporter = $this->createUserWithRole('eksportir_importir', 'dusk_exporter_8digit');
        $harvest = $this->createHarvestBatch();

        $this->browse(function (Browser $browser) use ($exporter, $harvest): void {
            $browser->loginAs($exporter)
                ->visit('/eksportir/scan-qr')
                ->type('@qr-token-input', $harvest->formatted_kode_verifikasi)
                ->click('@qr-token-submit')
                ->assertPathIs('/eksportir/verifikasi-panen/'.$harvest->qr_token)
                ->assertSee($harvest->kode_panen)
                ->logout();
        });
    }

    public function test_supplier_qr_dropdown_shows_four_options_and_png_download_has_no_console_errors(): void
    {
        $pemasok = $this->createUserWithRole('pemasok', 'dusk_pemasok_qr');
        $supplier = Supplier::factory()->create([
            'user_id' => $pemasok->id,
            'status' => Supplier::STATUS_ACTIVE,
        ]);
        $lahan = Lahan::create([
            'supplier_id' => $supplier->id,
            'nama_pemasok' => $supplier->name,
            'nama_kebun' => 'Kebun Dusk Label QR',
            'lokasi' => 'Kampar',
            'luas_ha' => 6.0,
            'status_lahan' => 'SHM',
        ]);
        $harvest = Harvest::create([
            'supplier_id' => $supplier->id,
            'lahan_id' => $lahan->id,
            'jenis_komoditas' => 'Tandan Buah Segar (TBS)',
            'jumlah_kg' => 1250,
            'tanggal_panen' => today(),
        ]);

        $this->browse(function (Browser $browser) use ($pemasok, $harvest): void {
            $browser->loginAs($pemasok)
                ->visit('/pemasok/panen/'.$harvest->id)
                ->assertSee($harvest->formatted_kode_verifikasi)
                ->assertPresent('@qr-actions-toggle')
                ->click('@qr-actions-toggle')
                ->waitFor('@qr-actions-menu', 5)
                ->assertVisible('@qr-paper-a6')
                ->assertVisible('@qr-paper-a4')
                ->assertVisible('@qr-action-print')
                ->assertVisible('@qr-action-pdf')
                ->assertVisible('@qr-action-png')
                ->assertVisible('@qr-action-jpg')
                ->click('@qr-paper-a4')
                ->assertAttributeContains('@qr-action-print', 'href', 'paper=a4')
                ->assertAttributeContains('@qr-action-print', 'href', 'inline=1')
                ->assertAttributeContains('@qr-action-pdf', 'href', 'paper=a4')
                ->click('@qr-paper-a6')
                ->assertAttributeContains('@qr-action-print', 'href', 'paper=a6')
                ->click('@qr-action-print')
                ->pause(900);

            $handles = $browser->driver->getWindowHandles();
            $this->assertGreaterThanOrEqual(2, count($handles), 'Klik Cetak harus membuka tab baru berisi PDF');
            $browser->driver->switchTo()->window(end($handles));
            $this->assertStringContainsString('/qr.pdf', $browser->driver->getCurrentURL());
            $this->assertStringContainsString('inline=1', $browser->driver->getCurrentURL());
            $browser->driver->close();
            $browser->driver->switchTo()->window($handles[0]);

            $logs = $browser->driver->manage()->getLog('browser');
            $severeErrors = array_filter($logs, fn (array $entry): bool => ($entry['level'] ?? '') === 'SEVERE');
            $this->assertCount(0, $severeErrors, 'Ditemukan console error SEVERE: '.json_encode($severeErrors));

            $browser->logout();
        });
    }
}
