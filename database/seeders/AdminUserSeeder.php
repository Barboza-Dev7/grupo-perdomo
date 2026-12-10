<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class AdminUserSeeder extends Seeder
{
    public function run(): void
    {
        DB::transaction(function (): void {
            $email = 'raul.barboza.dev@gmail.com';
            $admin = User::firstWhere('email', $email);

            if ($admin === null) {
                $password = config('auth.admin_initial_password');

                if (! is_string($password) || $password === '') {
                    throw new RuntimeException('Set ADMIN_INITIAL_PASSWORD before seeding the administrator.');
                }

                $admin = User::firstOrCreate(
                    ['email' => $email],
                    [
                        'name' => 'Administrador',
                        'password' => Hash::make($password),
                        'email_verified_at' => now(),
                    ],
                );
            }

            $admin->assignRole('admin');
        });
    }
}
