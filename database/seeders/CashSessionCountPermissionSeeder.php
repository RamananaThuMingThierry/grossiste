<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CashSessionCountPermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
        $permissions = collect([PermissionEnum::CashSessionCountsView, PermissionEnum::CashSessionCountsCreate, PermissionEnum::CashSessionCountsVerify])
            ->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));
        Role::findByName(RoleEnum::ADMIN->value, 'web')->givePermissionTo($permissions);
        Role::findByName(RoleEnum::CASHIER->value, 'web')->givePermissionTo([PermissionEnum::CashSessionCountsView->value, PermissionEnum::CashSessionCountsCreate->value]);
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
