<?php

use Illuminate\Database\Migrations\Migration;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

/**
 * Registers the CRM permissions so a plain `php artisan migrate` on deploy is
 * enough — no separate seeder run needed. Mirrors PermissionsSeeder.
 */
return new class extends Migration
{
    private const PERMISSIONS = [
        'crm.view',            // open the CRM, see own leads
        'crm.view_all',        // see every sales person's leads, not just own
        'crm.manage',          // create/edit leads, follow-ups, quotations
        'crm.delete',          // delete leads / quotations
        'crm.settings.manage', // lookups, quotation templates, brochures, WhatsApp messages
    ];

    private const ROLE_GRANTS = [
        'super_admin'    => self::PERMISSIONS,
        'branch_manager' => ['crm.view', 'crm.view_all', 'crm.manage', 'crm.delete', 'crm.settings.manage'],
        'sales_person'   => ['crm.view', 'crm.manage'],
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
