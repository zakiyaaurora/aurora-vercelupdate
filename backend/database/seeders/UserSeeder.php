<?php

namespace Database\Seeders;

use App\Models\Profile;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        $users = [
            ['email' => 'zakiyazkr8@gmail.com', 'name' => 'Owner Aurora', 'role' => 'OWNER'],
            ['email' => 'admin@aurora.com', 'name' => 'Admin Aurora', 'role' => 'ADMIN'],
            ['email' => 'kasir@aurora.com', 'name' => 'Kasir Aurora', 'role' => 'KASIR'],
            ['email' => 'staff@aurora.com', 'name' => 'Staff Aurora', 'role' => 'STAFF'],
        ];

        foreach ($users as $item) {
            $user = User::firstOrCreate(
                ['email' => $item['email']],
                [
                    'name' => $item['name'],
                    'password' => Hash::make('aurora123'),
                    'email_verified_at' => now(),
                ]
            );

            Profile::firstOrCreate(
                ['id' => $user->id],
                [
                    'name' => $item['name'],
                    'email' => $item['email'],
                    'role' => $item['role'],
                    'status' => 'ACTIVE',
                ]
            );
        }
    }
}
