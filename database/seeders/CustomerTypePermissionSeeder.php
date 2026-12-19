<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class CustomerTypePermissionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            PermissionEnum::CustomerTypesView,
            PermissionEnum::CustomerTypesCreate,
            PermissionEnum::CustomerTypesUpdate,
            PermissionEnum::CustomerTypesDelete,
            PermissionEnum::CustomerTypesRestore,
        ])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));

        foreach ([RoleEnum::SUPER_ADMIN, RoleEnum::ADMIN] as $roleEnum) {
            Role::findByName($roleEnum->value, 'web')->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
