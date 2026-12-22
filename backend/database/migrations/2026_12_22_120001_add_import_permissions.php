<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Registers the Machine Imports permissions so a plain `php artisan migrate`
 * on deploy is enough. Mirrors PermissionsSeeder.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'imports.view',   // open import POs, tracking and summaries
        'imports.manage', // create/edit POs, payments, documents, companies
        'imports.delete', // delete POs, payments, documents, companies
    ];

    private const ROLE_GRANTS = [
        'super_admin'    => self::PERMISSIONS,
        'branch_manager' => self::PERMISSIONS,
        'accountant'       => ['imports.view', 'imports.manage'],
        'purchase_officer' => ['imports.view', 'imports.manage'],
    ];

    public function up(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();

        foreach (self::PERMISSIONS as $name) {
            Permission::firstOrCreate(['name' => $name, 'guard_name' => 'web']);
        }

        foreach (self::ROLE_GRANTS as $roleName => $perms) {
            $role = Role::where('name', $roleName)->where('guard_name', 'web')->first();
            if ($role) {
                $role->givePermissionTo($perms);
            }
        }

        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }

    public function down(): void
    {
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
        Permission::whereIn('name', self::PERMISSIONS)->where('guard_name', 'web')->delete();
        app()[PermissionRegistrar::class]->forgetCachedPermissions();
    }
};
