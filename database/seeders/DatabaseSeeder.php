<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     *
     * Call order matters: roles → users → suppliers → lahans → documents → harvests → pengiriman_tbs.
     * All seeders are idempotent (safe to run multiple times).
     */
    public function run(): void
    {
        $this->call([
            RoleSeeder::class,
            AssessmentCriteriaSeeder::class,
            SupplierDemoSeeder::class,
            PengirimanTbsSeeder::class,
        ]);

        $this->command?->info('Database seeding completed successfully.');
    }
}
