<?php

namespace Database\Seeders;

use App\Enums\PermissionEnum;
use App\Enums\RoleEnum;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class DeliveryNotePermissionSeeder extends Seeder
{
    public function run(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $permissions = collect([
            PermissionEnum::DeliveryNotesView,
            PermissionEnum::DeliveryNotesCreate,
            PermissionEnum::DeliveryNotesUpdate,
            PermissionEnum::DeliveryNotesValidate,
            PermissionEnum::DeliveryNotesCancel,
        ])->map(fn (PermissionEnum $permission): Permission => Permission::findOrCreate($permission->value, 'web'));

        foreach ([RoleEnum::SUPER_ADMIN, RoleEnum::ADMIN] as $roleEnum) {
            Role::findByName($roleEnum->value, 'web')->givePermissionTo($permissions);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
