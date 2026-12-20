<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['username' => 'user1'],
            [
                'name' => 'admin',
                'bio' => 'Halo, saya pengguna Glow-in.',
                'location' => 'Bandung, Indonesia',
                'password' => Hash::make('password'),
            ]
        );
    }
}
