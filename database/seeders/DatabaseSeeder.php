<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            BidangSeeder::class,
            AdminSeeder::class,
        ]);

        // Data contoh hanya diisi di lingkungan pengembangan lokal, bukan produksi.
        if (app()->environment('local')) {
            $this->call([
                DemoPengajuanSeeder::class,
            ]);
        }
    }
}
