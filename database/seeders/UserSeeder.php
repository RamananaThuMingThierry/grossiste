<?php

namespace Database\Seeders;

use App\Enums\RoleEnum;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class UserSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Le UserSeeder contient des comptes de démonstration et ne peut pas être exécuté en production.');
        }

        $adminEmail = env('SEED_ADMIN_EMAIL', 'ramananathumingthierry@gmail.com');
        $adminPassword = env('SEED_DEFAULT_PASSWORD', 'password');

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

        $demonstrationUsers = [
            ['matricule' => 'USR-0002', 'name' => 'Super administrateur de démonstration', 'role' => RoleEnum::SUPER_ADMIN],
            ['matricule' => 'USR-0003', 'name' => 'Responsable dépôt de démonstration', 'role' => RoleEnum::DEPOT_MANAGER],
            ['matricule' => 'USR-0004', 'name' => 'Caissier de démonstration', 'role' => RoleEnum::CASHIER],
            ['matricule' => 'USR-0005', 'name' => 'Gestionnaire de stock de démonstration', 'role' => RoleEnum::STOCK_MANAGER],
            ['matricule' => 'USR-0006', 'name' => 'Agent de dépôt de démonstration', 'role' => RoleEnum::WAREHOUSE_AGENT],
            ['matricule' => 'USR-0007', 'name' => 'Agent de livraison de démonstration', 'role' => RoleEnum::DELIVERY_AGENT],
            ['matricule' => 'USR-0008', 'name' => 'Comptable de démonstration', 'role' => RoleEnum::ACCOUNTANT],
            ['matricule' => 'USR-0009', 'name' => 'Auditeur de démonstration', 'role' => RoleEnum::AUDITOR],
        ];

        foreach ($demonstrationUsers as $demonstrationUser) {
            $user = User::query()->firstOrCreate(
                ['matricule' => $demonstrationUser['matricule']],
                [
                    'name' => $demonstrationUser['name'],
                    'email' => strtolower($demonstrationUser['matricule']).'@example.test',
                    'status' => 'ACTIVE',
                    'email_verified_at' => now(),
                    'password' => Hash::make($adminPassword),
                ],
            );

            $user->assignRole($demonstrationUser['role']->value);
        }
    }
}
