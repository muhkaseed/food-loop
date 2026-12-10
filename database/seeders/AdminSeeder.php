<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminSeeder extends Seeder
{
    /**
     * Membuat akun Admin. Email dan password diambil dari file .env
     * (ADMIN_NAME, ADMIN_EMAIL, ADMIN_PASSWORD) agar tidak tertulis di source code.
     */
    public function run(): void
    {
        $email = env('ADMIN_EMAIL');
        $password = env('ADMIN_PASSWORD');

        if (! $email || ! $password) {
            $this->command?->error('ADMIN_EMAIL dan ADMIN_PASSWORD belum diisi di file .env');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => env('ADMIN_NAME', 'Admin FOOD LOOP'),
                'password' => $password, // di-hash otomatis oleh cast 'hashed'
                'role' => User::ROLE_ADMIN,
                'account_status' => User::STATUS_ACTIVE,
                'email_verified_at' => now(),
            ]
        );
    }
}
