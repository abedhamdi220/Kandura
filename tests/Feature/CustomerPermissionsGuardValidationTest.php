<?php

namespace Tests\Feature;

use App\Http\Requests\Administration\UpdatePermissionsRequest;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Validator;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerPermissionsGuardValidationTest extends TestCase
{
    use RefreshDatabase;

    public function test_customer_permission_assignment_accepts_only_customer_guard_roles_and_permissions(): void
    {
        $customerRole = Role::create([
            'name' => 'customer_limited_' . substr(md5((string) microtime(true)), 0, 8),
            'guard_name' => 'customer',
        ]);
        $adminRole = Role::create([
            'name' => 'admin_limited_' . substr(md5((string) microtime(true)), 0, 8),
            'guard_name' => 'admin',
        ]);
        $customerPermission = Permission::create([
            'name' => 'customer.permission.' . substr(md5((string) microtime(true)), 0, 8),
            'guard_name' => 'customer',
        ]);
        $adminPermission = Permission::create([
            'name' => 'admin.permission.' . substr(md5((string) microtime(true)), 0, 8),
            'guard_name' => 'admin',
        ]);

        $rules = (new UpdatePermissionsRequest())->rules();

        $valid = Validator::make([
            'roles' => [$customerRole->name],
            'permissions' => [$customerPermission->name],
        ], $rules);

        $this->assertTrue($valid->passes(), json_encode($valid->errors()->all()));

        $invalid = Validator::make([
            'roles' => [$adminRole->name],
            'permissions' => [$adminPermission->name],
        ], $rules);

        $this->assertFalse($invalid->passes());
        $this->assertArrayHasKey('roles.0', $invalid->errors()->toArray());
        $this->assertArrayHasKey('permissions.0', $invalid->errors()->toArray());
    }

    public function test_customer_permission_assignment_accepts_omitted_optional_arrays(): void
    {
        $validator = Validator::make([], (new UpdatePermissionsRequest())->rules());

        $this->assertTrue($validator->passes(), json_encode($validator->errors()->all()));
    }
}
