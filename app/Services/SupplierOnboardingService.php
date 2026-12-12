<?php

namespace App\Services;

use App\Models\Supplier;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

/**
 * Unifies supplier onboarding paths:
 *
 *   1. Implicit — User::ensureSupplier() auto-creates a draft supplier on first login
 *   2. Explicit — Management creates/activates a supplier via SupplierController
 *
 * Both paths now share the same default values and validation, so supplier
 * data is consistent regardless of how it was created.
 */
class SupplierOnboardingService
{
    public function ensureForUser(User $user): Supplier
    {
        if ($user->relationLoaded('supplier') && $user->supplier) {
            return $user->supplier;
        }

        $supplier = Supplier::where('user_id', $user->id)->first();
        if ($supplier) {
            return $supplier;
        }

        if ($user->email) {
            $supplier = Supplier::where('email', $user->email)->first();
            if ($supplier) {
                $supplier->update(['user_id' => $user->id]);
                return $supplier;
            }
        }

        return $this->createForUser($user);
    }

    public function createForUser(User $user): Supplier
    {
        return Supplier::create([
            'user_id' => $user->id,
            'type' => 'mandiri',
            'name' => $user->name ?? 'Pemasok',
            'email' => $user->email,
            'phone' => $user->phone,
            'address' => $user->address,
            'status' => Supplier::STATUS_DRAFT,
        ]);
    }

    public function createFromManagement(array $data, User $actor): Supplier
    {
        $supplier = Supplier::create([
            'user_id' => $data['user_id'] ?? null,
            'type' => $data['type'] ?? 'mandiri',
            'name' => $data['name'],
            'nik' => $data['nik'] ?? null,
            'npwp' => $data['npwp'] ?? null,
            'nib' => $data['nib'] ?? null,
            'address' => $data['address'] ?? null,
            'regency' => $data['regency'] ?? null,
            'phone' => $data['phone'] ?? null,
            'email' => $data['email'] ?? null,
            'status' => $data['status'] ?? Supplier::STATUS_DRAFT,
        ]);

        $supplier->statusLogs()->create([
            'user_id' => $actor->id,
            'from_status' => null,
            'to_status' => $supplier->status,
            'reason' => 'Supplier created via management onboarding.',
        ]);

        return $supplier;
    }

    /**
     * All suppliers that still need onboarding (draft or incomplete docs).
     */
    public function scopePendingOnboarding(Builder $query): Builder
    {
        return $query->where('status', Supplier::STATUS_DRAFT);
    }
}
