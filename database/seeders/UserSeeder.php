<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminEmail ??= 'ramananathumingthierry@gmail.com';
        $adminPassword ??= 'password';

        $administrator = User::query()->firstOrCreate(
            ['matricule' => 'USR-0001'],
            [
                'name' => 'Administrateur principal',
                'email' => $adminEmail,
                'status' => 'ACTIVE',
                'email_verified_at' => now(),
                'password' => Hash::make($adminPassword),
            ],
        );

        $administrator->assignRole(RoleEnum::ADMIN->value);
    }
}
