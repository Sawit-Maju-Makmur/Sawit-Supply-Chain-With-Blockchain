<?php

namespace Tests\Browser;

use App\Models\AccountVerificationCode;
use App\Models\Supplier;
use App\Models\User;
use Facebook\WebDriver\WebDriverKeys;
use Illuminate\Support\Facades\Hash;
use Laravel\Dusk\Browser;
use Spatie\Permission\Models\Role;
use Tests\DuskTestCase;

class AccountVerificationOtpTest extends DuskTestCase
{
    private function createUnverifiedPemasok(string $email, ?string $phone = '081234567890'): User
    {
        Role::findOrCreate('pemasok', 'web');

        $user = User::factory()->unverified()->create([
            'name' => 'Pemasok OTP Dusk',
            'email' => $email,
            'phone' => $phone,
            'role' => 'pemasok',
        ]);
        $user->assignRole('pemasok');
        Supplier::factory()->create(['user_id' => $user->id]);

        return $user;
    }

    public function test_full_registration_phone_demo_typing_six_digits_auto_submits_to_dashboard(): void
    {
        Role::findOrCreate('pemasok', 'web');

        $this->browse(function (Browser $browser): void {
            $browser->visit('/register')
                ->type('@register-name', 'Koperasi Dusk Baru')
                ->type('@register-email', 'dusk.daftar@sawit.test')
                ->type('@register-phone', '081234567890')
                ->type('@register-address', 'Kampar, Riau')
                ->type('@register-password', 'password123')
                ->type('@register-password-confirmation', 'password123')
                ->click('@register-submit')
                ->assertPathIs('/verify-email')
                ->assertSee('Kirim kode ke Nomor HP (Mode Demo)')
                ->click('@otp-channel-phone')
                ->click('@otp-send-submit')
                ->assertPathIs('/verify-email/otp')
                ->assertSee('Masukkan Kode Verifikasi')
                ->assertPresent('@otp-demo-details')
                ->assertScript("document.querySelector('[dusk=\"otp-demo-details\"]')?.open === false", true)
                ->click('@otp-demo-summary')
                ->waitFor('@otp-demo-code', 5);

            // Belum ada user di database sebelum kode OTP diverifikasi
            $this->assertDatabaseMissing('users', ['email' => 'dusk.daftar@sawit.test']);

            $demoCode = trim($browser->text('@otp-demo-code'));
            $this->assertMatchesRegularExpression('/^\d{6}$/', $demoCode);

            // Ketik digit demi digit di 6 kotak -> form otomatis terkirim saat digit ke-6 diisi
            foreach (str_split($demoCode) as $idx => $digit) {
                $browser->keys('@otp-digit-'.($idx + 1), $digit);
            }

            $browser->waitForLocation('/pemasok/dashboard', 10)
                ->assertPathIs('/pemasok/dashboard')
                ->logout();
        });

        $user = User::where('email', 'dusk.daftar@sawit.test')->firstOrFail();
        $this->assertNotNull($user->phone_verified_at);
        $this->assertDatabaseMissing('registration_requests', ['email' => 'dusk.daftar@sawit.test']);
    }

    public function test_otp_six_box_behaviors_letters_backspace_paste_and_resend_disabled(): void
    {
        $user = $this->createUnverifiedPemasok('otp_ux_dusk@sawit.test', '08123456789');

        $this->browse(function (Browser $browser) use ($user): void {
            $browser->loginAs($user)
                ->visit('/verify-email')
                ->click('@otp-channel-phone')
                ->click('@otp-send-submit')
                ->assertPathIs('/verify-email/otp')
                // Tautan Kirim ulang nonaktif selama hitung mundur
                ->assertDisabled('@otp-resend-submit')
                ->assertPresent('@otp-resend-countdown')
                // Huruf tidak bisa diketik ke kotak
                ->click('@otp-digit-1')
                ->keys('@otp-digit-1', 'a', 'b', '!')
                ->assertInputValue('@otp-digit-1', '')
                // Ketik 2 angka lalu Backspace di kotak ke-3 memindahkan fokus ke kotak ke-2 & menghapusnya
                ->keys('@otp-digit-1', '4')
                ->keys('@otp-digit-2', '8')
                ->assertInputValue('@otp-digit-1', '4')
                ->assertInputValue('@otp-digit-2', '8')
                ->keys('@otp-digit-3', WebDriverKeys::BACKSPACE)
                ->assertScript("document.activeElement?.getAttribute('dusk') === 'otp-digit-2'", true)
                ->assertInputValue('@otp-digit-2', '');

            // Set kode uji agar paste 6 digit langsung mengisi semua kotak & memverifikasi akun
            $record = AccountVerificationCode::where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->latest('id')
                ->firstOrFail();
            $record->forceFill(['code_hash' => Hash::make('918273')])->save();

            // Simulasikan tempel (paste) teks mengandung karakter non-angka ke kotak pertama
            $browser->script(<<<'JS'
                const first = document.querySelector('[dusk="otp-digit-1"]');
                const dt = new DataTransfer();
                dt.setData('text/plain', '91-82ab73');
                const evt = new ClipboardEvent('paste', { clipboardData: dt, bubbles: true, cancelable: true });
                first.dispatchEvent(evt);
            JS);

            $browser->waitForLocation('/pemasok/dashboard', 10)
                ->assertPathIs('/pemasok/dashboard')
                ->logout();
        });

        $this->assertNotNull($user->fresh()->phone_verified_at);
    }

    public function test_email_otp_flow_hides_demo_dropdown_and_verifies_existing_unverified_account(): void
    {
        $user = $this->createUnverifiedPemasok('otp_email_dusk@sawit.test', '081299990000');

        $this->browse(function (Browser $browser) use ($user): void {
            $browser->loginAs($user)
                ->visit('/verify-email')
                ->assertSee('Kirim kode ke Email')
                ->click('@otp-channel-email')
                ->click('@otp-send-submit')
                ->assertPathIs('/verify-email/otp')
                ->assertSee('Masukkan Kode Verifikasi')
                ->assertMissing('@otp-demo-details')
                ->assertPresent('@otp-resend-countdown');

            $record = AccountVerificationCode::where('user_id', $user->id)
                ->whereNull('consumed_at')
                ->latest('id')
                ->firstOrFail();

            $record->forceFill(['code_hash' => Hash::make('654321')])->save();

            foreach (str_split('654321') as $idx => $digit) {
                $browser->keys('@otp-digit-'.($idx + 1), $digit);
            }

            $browser->waitForLocation('/pemasok/dashboard', 10)
                ->assertPathIs('/pemasok/dashboard')
                ->logout();
        });

        $this->assertNotNull($user->fresh()->email_verified_at);
    }
}
