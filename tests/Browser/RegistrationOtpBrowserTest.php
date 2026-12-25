<?php

namespace Tests\Browser;

use Laravel\Dusk\Browser;
use Tests\DuskTestCase;

class RegistrationOtpBrowserTest extends DuskTestCase
{
    public function test_user_can_register_verify_otp_and_reach_dashboard(): void
    {
        $email = 'dusk_otp_'.uniqid().'@sawit.test';
        $phone = '0812'.rand(10000000, 99999999);
        $demoCode = (string) config('otp.demo_code', '123456');

        $this->browse(function (Browser $browser) use ($email, $phone, $demoCode): void {
            $browser->visit('/register')
                ->assertSee('Bergabung sebagai pemasok sawit berkelanjutan')
                ->type('@register-name', 'Pemasok Dusk OTP')
                ->type('@register-email', $email)
                ->type('@register-phone', $phone)
                ->type('@register-address', 'Jl. Sawit Uji No. 1')
                ->type('@register-password', 'password123')
                ->type('@register-password-confirmation', 'password123')
                ->click('@register-submit')
                ->assertPathIs('/register/verify')
                ->assertSee('Verifikasi kode')
                ->type('@otp-digit-1', $demoCode)
                ->click('@otp-submit')
                ->assertPathIs('/pemasok/dashboard');
        });
    }

    public function test_wrong_otp_shows_error_and_password_toggle_works(): void
    {
        $email = 'dusk_err_'.uniqid().'@sawit.test';
        $phone = '0813'.rand(10000000, 99999999);

        $this->browse(function (Browser $browser) use ($email, $phone): void {
            $browser->visit('/register')
                ->type('@register-password', 'rahasia123')
                ->assertAttribute('@register-password', 'type', 'password')
                ->click('@toggle-password')
                ->assertAttribute('@register-password', 'type', 'text')
                ->click('@toggle-password')
                ->assertAttribute('@register-password', 'type', 'password')
                ->type('@register-name', 'Pemasok Error')
                ->type('@register-email', $email)
                ->type('@register-phone', $phone)
                ->type('@register-password-confirmation', 'rahasia123')
                ->click('@register-submit')
                ->assertPathIs('/register/verify')
                ->type('@otp-digit-1', '000000')
                ->click('@otp-submit')
                ->assertVisible('@otp-error');
        });
    }

    public function test_register_mobile_360px_has_no_horizontal_scroll(): void
    {
        $this->browse(function (Browser $browser): void {
            $browser->resize(360, 800)
                ->visit('/register')
                ->assertSee('Daftar');

            $overflow = $browser->script('return document.documentElement.scrollWidth > document.documentElement.clientWidth;');
            $this->assertFalse($overflow[0] ?? true, 'Halaman registrasi tidak boleh memiliki scroll horizontal pada lebar 360px.');
        });
    }
}
