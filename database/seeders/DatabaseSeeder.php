<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use RuntimeException;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        if (app()->environment('production')) {
            throw new RuntimeException('Le DatabaseSeeder contient des donnees de demonstration et ne peut pas etre execute en production.');
        }

        $this->call([
            PermissionSeeder::class,
            RoleSeeder::class,
            CompanySettingsSeeder::class,
            UserSeeder::class,
            WarehouseSeeder::class,
            WarehouseUserSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            UnitSeeder::class,
            PackagingTypeSeeder::class,
            PackagingSeeder::class,
            AuditLogSeeder::class,
        ]);
    }
}
