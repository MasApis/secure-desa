<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use InvalidArgumentException;

class ProductionAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (User::where('role', 'administrator')->exists()) {
            return;
        }

        $username = trim((string) env('BOOTSTRAP_ADMIN_USERNAME'));
        $email = trim((string) env('BOOTSTRAP_ADMIN_EMAIL'));
        $password = (string) env('BOOTSTRAP_ADMIN_PASSWORD');

        if ($username === '' || ! filter_var($email, FILTER_VALIDATE_EMAIL) || $password === '') {
            throw new InvalidArgumentException('Initial administrator environment variables are incomplete or invalid.');
        }

        User::create([
            'name' => 'Administrator',
            'username' => $username,
            'email' => $email,
            'password' => $password,
            'role' => 'administrator',
            'status' => 'active',
        ]);
    }
}
