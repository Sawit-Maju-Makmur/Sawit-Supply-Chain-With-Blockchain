<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     *
     * Creates Spatie roles and demo users. Idempotent: uses firstOrCreate so
     * re-running will not duplicate users or roles.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        // ── Roles ─────────────────────────────────────────────────────────
        $roles = [
            'sustainability_officer' => 'Sustainability Officer',
            'pemasok'                => 'Pemasok',
            'management'             => 'Management',
            'eksportir_importir'     => 'Eksportir / Impor',
        ];

        foreach ($roles as $name => $label) {
            Role::firstOrCreate(['name' => $name]);
        }

        // ── Demo users ────────────────────────────────────────────────────
        $demoUsers = [
            [
                'name'     => 'Officer Demo',
                'email'    => 'officer@sawit.test',
                'role'     => 'sustainability_officer',
                'password' => 'password123',
            ],
            [
                'name'     => 'Management Demo',
                'email'    => 'management@sawit.test',
                'role'     => 'management',
                'password' => 'password123',
            ],
            [
                'name'     => 'Eksportir Demo',
                'email'    => 'eksportir@sawit.test',
                'role'     => 'eksportir_importir',
                'password' => 'password123',
            ],
            [
                'name'     => 'Pemasok Demo',
                'email'    => 'pemasok@sawit.test',
                'role'     => 'pemasok',
                'password' => 'password123',
            ],
        ];

        foreach ($demoUsers as $data) {
            $user = User::firstOrCreate(
                ['email' => $data['email']],
                [
                    'name'            => $data['name'],
                    'role'            => $data['role'],
                    'password'        => Hash::make($data['password']),
                    'email_verified_at' => now(),
                ]
            );

            // Ensure role column and Spatie role stay in sync
            $user->role = $data['role'];
            $user->save();
            $user->syncRoles($data['role']);

            $this->command?->info("Demo user created: {$user->email} (role: {$data['role']})");
        }
    }
}
