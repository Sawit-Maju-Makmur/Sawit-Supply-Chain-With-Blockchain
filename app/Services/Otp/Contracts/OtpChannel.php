<?php

namespace App\Services\Otp\Contracts;

use App\Models\PendingRegistration;
use App\Services\Otp\OtpResult;

interface OtpChannel
{
    /**
     * Kirim (atau siapkan) kode OTP untuk pendaftaran tertunda.
     */
    public function send(PendingRegistration $pending): OtpResult;

    /**
     * Verifikasi kode OTP yang dimasukkan pengguna.
     */
    public function verify(PendingRegistration $pending, string $code): OtpResult;

    /**
     * Tandai apakah driver ini adalah mode demo.
     */
    public function isDemo(): bool;
}
