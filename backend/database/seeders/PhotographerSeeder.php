<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class PhotographerSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Create a test photographer account
        User::firstOrCreate(
            ['email' => 'photographer@example.com'],
            [
                'name' => 'Test Photographer',
                'password' => Hash::make('Password123!'),
                'role' => 'photographer',
                'email_verified_at' => now(),
            ]
        );

        $this->command->info('Test photographer created:');
        $this->command->info('Email: photographer@example.com');
        $this->command->info('Password: Password123!');
    }
}
