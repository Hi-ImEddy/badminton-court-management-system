<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;
use Spatie\Permission\Models\Permission;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        // Reset cached roles and permissions
        app()[\Spatie\Permission\PermissionRegistrar::class]->forgetCachedPermissions();

        // Define permissions
        $permissions = [
            'calendar.view',
            'bookings.create',
            'bookings.update',
            'bookings.move_resize',
            'bookings.cancel',
            'bookings.checkin_start_complete',
            'invoices.view',
            'invoices.checkout',
            'payments.create',
            'customers.view',
            'customers.create_update',
            'discounts.apply',
            
            // Manager only
            'bookings.override_price',
            'courts.manage',
            'pricing.manage',
            'items.manage',
            'discounts.manage',
            'cashflow.manage',
            'reports.view_export',
            'system.users_roles.manage',
            'audit.view',
            'customers.debt.adjust',
        ];

        foreach ($permissions as $permission) {
            Permission::create(['name' => $permission]);
        }

        // Create Roles and Assign Permissions
        $operatorRole = Role::create(['name' => 'operator']);
        $operatorRole->givePermissionTo([
            'calendar.view',
            'bookings.create',
            'bookings.update',
            'bookings.move_resize',
            'bookings.cancel',
            'bookings.checkin_start_complete',
            'invoices.view',
            'invoices.checkout',
            'payments.create',
            'customers.view',
            'customers.create_update',
            'discounts.apply',
        ]);

        $managerRole = Role::create(['name' => 'manager']);
        $managerRole->givePermissionTo(Permission::all());
    }
}
