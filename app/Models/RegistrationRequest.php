<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RegistrationRequest extends Model
{
    protected $fillable = [
        'token_hash',
        'name',
        'email',
        'phone',
        'payload',
        'password_hash',
        'channel',
        'code_hash',
        'code_expires_at',
        'attempts',
        'last_sent_at',
        'sends_count',
        'expires_at',
    ];

    protected $hidden = [
        'password_hash',
        'code_hash',
        'token_hash',
    ];

    protected function casts(): array
    {
        return [
            'payload' => 'array',
            'code_expires_at' => 'datetime',
            'last_sent_at' => 'datetime',
            'expires_at' => 'datetime',
            'attempts' => 'integer',
            'sends_count' => 'integer',
        ];
    }

    public static function hashToken(string $plainToken): string
    {
        return hash('sha256', $plainToken);
    }

    public static function findByPlainToken(?string $plainToken): ?self
    {
        if (! is_string($plainToken) || strlen($plainToken) < 40) {
            return null;
        }

        return static::query()
            ->where('token_hash', static::hashToken($plainToken))
            ->first();
    }

    public function isExpired(): bool
    {
        return $this->expires_at === null || $this->expires_at->isPast();
    }

    public function isCodeExpired(): bool
    {
        return $this->code_expires_at === null || $this->code_expires_at->isPast();
    }

    public function hasActiveCode(): bool
    {
        return ! empty($this->code_hash) && ! $this->isCodeExpired();
    }

    public function verificationPhone(): ?string
    {
        $phone = trim((string) ($this->phone ?? ''));

        return $phone !== '' ? $phone : null;
    }

    public function address(): ?string
    {
        $address = $this->payload['address'] ?? null;
        if (! is_string($address)) {
            return null;
        }

        $trimmed = trim($address);

        return $trimmed !== '' ? $trimmed : null;
    }
}
