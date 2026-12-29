<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        $email = config('app.admin_seed.email');
        $password = config('app.admin_seed.password');

        if (app()->environment('production') && blank($password)) {
            $this->command?->warn('Skipping admin account seed: set ADMIN_PASSWORD as a production secret.');

            return;
        }

        User::updateOrCreate(
            ['email' => $email],
            [
                'name' => 'Administrator',
                'password' => $password ?? 'admin123',
                'is_admin' => true,
            ]
        );
    }
}
