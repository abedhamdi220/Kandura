<?php

use App\\Enums\\PermissionsEnum;
use App\\Models\\Customer;
use Illuminate\\Database\\Migrations\\Migration;
use Spatie\\Permission\\Models\\Permission;
use Spatie\\Permission\\Models\\Role;
use Spatie\\Permission\\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Ensure customer API permissions exist even when production deploys run
     * migrations without running the application's database seeders.
     *
     * Existing restricted/VIP customer roles are preserved. Customers who
     * have no customer-guard role receive the default customer role so their
     * account remains usable after registration.
     */
    public function up(): void
    {
        $permissionRegistrar = app(PermissionRegistrar::class);
        $permissionRegistrar->forgetCachedPermissions();

        $permissions = collect(PermissionsEnum::customerPermissions())
            ->map(fn (string $name) => Permission::firstOrCreate([
                'name' => $name,
                'guard_name' => 'customer',
            ]));

        $defaultCustomerRole = Role::firstOrCreate([
            'name' => 'customer',
            'guard_name' => 'customer',
        ]);

        // Match the canonical default-customer permission set maintained by
        // RolesAndPermissionsSeeder, without requiring db:seed in production.
        $defaultCustomerRole->syncPermissions($permissions);

        Customer::query()
            ->whereDoesntHave('roles', fn ($query) => $query->where('guard_name', 'customer'))
            ->orderBy('id')
            ->chunkById(100, function ($customers) use ($defaultCustomerRole): void {
                foreach ($customers as $customer) {
                    $customer->assignRole($defaultCustomerRole);
                }
            });

        $permissionRegistrar->forgetCachedPermissions();
    }

    /**
     * Intentionally retain customer roles and permissions on rollback because
     * they may already be assigned to active customer accounts.
     */
    public function down(): void
    {
        //
    }
};
