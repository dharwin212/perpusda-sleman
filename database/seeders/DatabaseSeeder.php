<?php

namespace Database\Seeders;

use App\Models\Genre;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. User (akun login default + pengguna tambahan)
        $this->call(UserSeeder::class);

        // 2. Genre (6 data master genre realistis)
        $genres = Genre::factory()->count(6)->create();

        // 3. Buku (30 buku menggunakan recycle($genres), termasuk state tanpaCover())
        BukuSeeder::seedForGenres($genres);
    }
}
