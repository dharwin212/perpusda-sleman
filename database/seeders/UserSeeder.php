<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (! User::query()->where('email', 'rdhwn@gmail.com')->exists()) {
            User::factory()->petugas()->create();
        }

        User::factory()->count(2)->create();
        User::factory()->unverified()->create();
    }
}
