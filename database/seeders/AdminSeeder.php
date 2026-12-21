<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        $admin = config('simawas.admin');

        if (empty($admin['email']) || empty($admin['password'])) {
            throw new RuntimeException('ADMIN_EMAIL dan ADMIN_PASSWORD wajib diisi di .env sebelum seeding.');
        }

        User::firstOrCreate(
            ['username' => $admin['username']],
            ['email' => $admin['email'], 'password' => $admin['password']],
        );
    }
}
