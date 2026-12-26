<?php

namespace App\Notifications;

use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class AccountVerificationOtpNotification extends Notification
{
    public function __construct(
        public readonly string $code,
        public readonly int $expiresMinutes,
        public readonly ?string $recipientName = null,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $rawName = $this->recipientName ?? ($notifiable->name ?? null);
        $name = trim((string) ($rawName ?? 'Pengguna'));
        if ($name === '') {
            $name = 'Pengguna';
        }

        return (new MailMessage)
            ->subject('Kode Verifikasi Akun SIPS Sawit')
            ->theme('sips')
            ->markdown('mail.account-verification-otp', [
                'name' => $name,
                'code' => $this->code,
                'expiresMinutes' => $this->expiresMinutes,
            ]);
    }
}
