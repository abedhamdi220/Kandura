<?php

namespace Database\\Seeders;

use App\\Enums\\PermissionsEnum;
use App\\Models\\Admin;
use Illuminate\\Database\\Seeder;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Validator;
use ReflectionClass;
use RuntimeException;
use Spatie\\Permission\\Models\\Permission;
use Spatie\\Permission\\Models\\Role;
use Spatie\\Permission\\PermissionRegistrar;

class ProductionSuperAdminSeeder extends Seeder
{
    public function run(): void
    {
        if (! filter_var(env('INITIAL_ADMIN_PROVISIONING_ENABLED', false), FILTER_VALIDATE_BOOLEAN)) {
            throw new RuntimeException(
                'Super Admin provisioning is disabled. Enable INITIAL_ADMIN_PROVISIONING_ENABLED for this one-time operation.'
            );
        }

        $email = mb_strtolower(trim((string) env('INITIAL_ADMIN_EMAIL', '')));
        $password = (string) env('INITIAL_ADMIN_PASSWORD', '');
        $name = trim((string) env('INITIAL_ADMIN_NAME', 'Super Admin'));

        $validator = Validator::make(
            ['email' => $email, 'password' => $password, 'name' => $name],
            [
                'email' => ['required', 'email:rfc', 'max:255'],
                'password' => ['required', 'string', 'min:16'],
                'name' => ['required', 'string', 'max:255'],
            ]
        );

        if ($validator->fails()) {
            throw new RuntimeException(
                'Invalid initial Super Admin settings: '.$validator->errors()->first()
            );
        }

        DB::transaction(function () use ($email, $password, $name): void {
            $admin = Admin::query()
                ->where('email', $email)
                ->lockForUpdate()
                ->first();

            if ($admin && ! $admin->is_super_admin) {
                throw new RuntimeException(
                    'The configured email belongs to an existing non-super-admin account. No account was changed.'
                );
            }

            if (! $admin) {
                // The Admin model's hashed cast hashes this plain-text value.
                $admin = Admin::query()->create([
                    'email' => $email,
                    'password' => $password,
                    'is_super_admin' => true,
                ]);
            }

            $admin->profile()->firstOrCreate([], [
                'name' => ['en' => $name, 'ar' => $name],
                'is_active' => true,
            ]);

            $adminPermissionNames = collect(
                (new ReflectionClass(PermissionsEnum::class))->getConstants()
            )
                ->filter(
                    fn ($permission, $constant): bool =>
                        is_string($permission) && ! str_starts_with($constant, 'CUST_')
                )
                ->unique()
                ->values();

            $permissions = $adminPermissionNames->map(
                fn (string $permissionName): Permission => Permission::query()->firstOrCreate([
                    'name' => $permissionName,
                    'guard_name' => 'admin',
                ])
            );

            $superAdminRole = Role::query()->firstOrCreate([
                'name' => 'super_admin',
                'guard_name' => 'admin',
            ]);

            // Only the super_admin role is synchronized; other roles remain untouched.
            $superAdminRole->syncPermissions($permissions);
            $admin->assignRole($superAdminRole);

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        });

        $this->command?->info('Production Super Admin is ready. Passwords were not displayed or changed for existing accounts.');
    }
}
