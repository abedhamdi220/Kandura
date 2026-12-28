<?php

namespace Tests\Feature;

use App\Enums\PermissionsEnum;
use App\Exceptions\ApiHandlerException;
use App\Models\Customer;
use App\Services\AuthService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Spatie\Permission\Exceptions\UnauthorizedException as SpatieUnauthorizedException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CustomerDefaultPermissionsProductionTest extends TestCase
{
    use RefreshDatabase;

    public function test_default_customer_permissions_are_created_and_existing_unassigned_customers_receive_the_role(): void
    {
        $customer = $this->makeCustomer();

        $migration = require database_path(
            'migrations/2026_12_28_160002_ensure_customer_default_permissions.php'
        );
        $migration->up();

        $customer->refresh();

        $this->assertTrue($customer->hasRole('customer', 'customer'));
        $this->assertTrue($customer->hasPermissionTo(
            PermissionsEnum::CUST_PROFILE_VIEW,
            'customer'
        ));
    }

    public function test_existing_restricted_customer_role_is_not_replaced_by_default_role(): void
    {
        $customer = $this->makeCustomer();

        $permission = Permission::firstOrCreate([
            'name' => PermissionsEnum::CUST_PROFILE_VIEW,
            'guard_name' => 'customer',
        ]);
        $restrictedRole = Role::firstOrCreate([
            'name' => 'restricted_customer',
            'guard_name' => 'customer',
        ]);
        $restrictedRole->givePermissionTo($permission);
        $customer->assignRole($restrictedRole);

        $migration = require database_path(
            'migrations/2026_12_28_160002_ensure_customer_default_permissions.php'
        );
        $migration->up();

        $customer->refresh();

        $this->assertTrue($customer->hasRole('restricted_customer', 'customer'));
        $this->assertFalse($customer->hasRole('customer', 'customer'));
        $this->assertTrue($customer->hasPermissionTo(
            PermissionsEnum::CUST_PROFILE_VIEW,
            'customer'
        ));
    }

    public function test_new_registration_receives_the_default_customer_role_and_profile_permission(): void
    {
        Event::fake();

        $customer = app(AuthService::class)->register([
            'name' => [
                'en' => 'Permission Test Customer',
                'ar' => 'عميل اختبار الصلاحيات',
            ],
            'phone' => '09' . substr(hash('sha256', (string) Str::uuid()), 0, 18),
            'password' => 'StrongPass123!',
        ]);

        $accessToken = $customer->access_token;
        $customer->refresh();

        $this->assertTrue($customer->hasRole('customer', 'customer'));
        $this->assertTrue($customer->hasPermissionTo(
            PermissionsEnum::CUST_PROFILE_VIEW,
            'customer'
        ));
        $this->assertNotEmpty($accessToken);
    }

    public function test_spatie_permission_denial_is_returned_as_forbidden_not_server_error(): void
    {
        $request = Request::create('/api/v1/account/profile', 'GET', [], [], [], [
            'HTTP_ACCEPT' => 'application/json',
        ]);

        $exception = SpatieUnauthorizedException::forPermissions([
            PermissionsEnum::CUST_PROFILE_VIEW,
        ]);

        $response = (new ApiHandlerException())($exception, $request);

        $this->assertNotNull($response);
        $this->assertSame(403, $response->getStatusCode());
    }

    private function makeCustomer(): Customer
    {
        return Customer::create([
            'phone' => '09' . substr(hash('sha256', (string) Str::uuid()), 0, 18),
            'password' => 'StrongPass123!',
        ]);
    }
}
