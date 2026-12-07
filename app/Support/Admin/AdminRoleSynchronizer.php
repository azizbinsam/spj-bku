<?php

namespace App\Support\Admin;

use App\Enums\AdminPermission;
use App\Enums\AdminRole;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class AdminRoleSynchronizer
{
    /**
     * Samakan tabel peran/izin di database dengan definisi di kode.
     * Aman dijalankan berulang kali (idempoten): tidak membuat data ganda.
     */
    public static function sync(): void
    {
        foreach (AdminPermission::cases() as $permission) {
            Permission::findOrCreate($permission->value, 'web');
        }

        foreach (AdminRole::cases() as $adminRole) {
            $role = Role::findOrCreate($adminRole->value, 'web');

            $role->syncPermissions(
                array_map(
                    fn (AdminPermission $permission) => $permission->value,
                    $adminRole->permissions()
                )
            );
        }

        // Spatie menyimpan izin di cache; kosongkan agar perubahan langsung berlaku.
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}