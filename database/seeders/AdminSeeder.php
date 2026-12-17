<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@trustfix.local'],
            [
                'name' => 'TrustFix Administrator',
                'phone' => '+250700000001',
                'password' => Hash::make('Admin@12345'),
                'role' => 'ADMIN',
                'account_status' => 'ACTIVE',
            ]
        );
    }
}
