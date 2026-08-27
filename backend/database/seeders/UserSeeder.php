<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@smartenergy.test'],
            [
                'name' => 'Platform Admin',
                'password' => 'password',
                'role' => 'admin',
            ],
        );

        User::updateOrCreate(
            ['email' => 'demo@smartenergy.test'],
            [
                'name' => 'Demo User',
                'password' => 'password',
                'role' => 'user',
            ],
        );
    }
}
