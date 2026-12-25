<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PendingRegistration extends Model
{
    protected $fillable = [
        'token',
        'name',
        'email',
        'phone',
        'address',
        'password',
        'expires_at',
        'attempts',
        'last_sent_at',
        'ip_address',
    ];

    protected $hidden = [
        'password',
        'token',
    ];

    protected function casts(): array
    {
        return [
            'expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'attempts' => 'integer',
        ];
    }

    public function isExpired(): bool
    {
        return $this->expires_at->isPast();
    }

    public function hasExceededAttempts(int $maxAttempts): bool
    {
        return $this->attempts >= $maxAttempts;
    }

    public function resendCooldownRemaining(int $cooldownSeconds): int
    {
        $availableAt = $this->last_sent_at->copy()->addSeconds($cooldownSeconds);

        if ($availableAt->isPast()) {
            return 0;
        }

        return (int) now()->diffInSeconds($availableAt);
    }
}
