<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;
use App\Models\Wallet;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $admin = User::firstOrCreate(
            ['email' => 'admin@bitchest.com'],
            [
                'first_name' => 'Admin',
                'last_name'  => 'BitChest',
                'password'   => Hash::make('Admin123!'),
                'role'       => 'admin',
            ]
        );

        Wallet::firstOrCreate(
            ['user_id' => $admin->id],
            ['balance' => 500.00, 'currency' => 'EUR']
        );

        $user = User::firstOrCreate(
            ['email' => 'user@bitchest.com'],
            [
                'first_name' => 'User',
                'last_name'  => 'Demo',
                'password'   => Hash::make('User123!'),
                'role'       => 'user',
            ]
        );

        Wallet::firstOrCreate(
            ['user_id' => $user->id],
            ['balance' => 500.00, 'currency' => 'EUR']
        );
    }
}