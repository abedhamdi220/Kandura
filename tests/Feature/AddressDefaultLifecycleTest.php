<?php

namespace Tests\Feature;

use App\Models\Address;
use App\Models\Customer;
use App\Services\AddressService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AddressDefaultLifecycleTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_the_default_address_promotes_another_active_address(): void
    {
        [$customer, $cityId, $countryId] = $this->makeAddressContext();

        $default = $this->makeAddress($customer, $cityId, $countryId, 'Default', true);
        $replacement = $this->makeAddress($customer, $cityId, $countryId, 'Replacement', false);

        $deleted = app(AddressService::class)->deleteAddress($default);

        $this->assertTrue($deleted);
        $this->assertSoftDeleted('addresses', ['id' => $default->id]);
        $this->assertTrue($replacement->fresh()->is_default);
        $this->assertSame(1, $this->defaultAddressCount($customer));
    }

    public function test_deleting_the_only_address_leaves_no_active_default_address(): void
    {
        [$customer, $cityId, $countryId] = $this->makeAddressContext();
        $address = $this->makeAddress($customer, $cityId, $countryId, 'Only address', true);

        app(AddressService::class)->deleteAddress($address);

        $this->assertSoftDeleted('addresses', ['id' => $address->id]);
        $this->assertSame(0, $customer->addresses()->count());
        $this->assertSame(0, $this->defaultAddressCount($customer));
    }

    public function test_customer_cannot_unset_the_last_default_without_a_replacement(): void
    {
        [$customer, $cityId, $countryId] = $this->makeAddressContext();
        $default = $this->makeAddress($customer, $cityId, $countryId, 'Default', true);

        $updated = app(AddressService::class)->updateAddress(
            ['is_default' => false],
            $default
        );

        $this->assertTrue($updated->is_default);
        $this->assertSame(1, $this->defaultAddressCount($customer));
    }

    public function test_unsetting_one_default_promotes_another_active_address(): void
    {
        [$customer, $cityId, $countryId] = $this->makeAddressContext();

        $first = $this->makeAddress($customer, $cityId, $countryId, 'First', true);
        $second = $this->makeAddress($customer, $cityId, $countryId, 'Second', false);

        app(AddressService::class)->updateAddress(
            ['is_default' => false],
            $first
        );

        $this->assertTrue($second->fresh()->is_default);
        $this->assertFalse($first->fresh()->is_default);
        $this->assertSame(1, $this->defaultAddressCount($customer));
    }

    private function makeAddressContext(): array
    {
        $customer = Customer::create([
            'phone' => (string) random_int(1000000000, 9999999999),
            'password' => 'TestPassword123!',
        ]);

        $countryId = DB::table('countries')->insertGetId([
            'name' => json_encode(['en' => 'Test Country'], JSON_THROW_ON_ERROR),
            'code' => 'AD',
            'is_default' => false,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cityId = DB::table('cities')->insertGetId([
            'name' => json_encode(['en' => 'Test City'], JSON_THROW_ON_ERROR),
            'country_id' => $countryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return [$customer, $cityId, $countryId];
    }

    private function makeAddress(
        Customer $customer,
        int $cityId,
        int $countryId,
        string $label,
        bool $isDefault
    ): Address {
        return $customer->addresses()->create([
            'city_id' => $cityId,
            'country_id' => $countryId,
            'street' => ['en' => $label . ' Street'],
            'details' => ['en' => $label . ' address'],
            'is_default' => $isDefault,
        ]);
    }

    private function defaultAddressCount(Customer $customer): int
    {
        return Address::query()
            ->where('customer_id', $customer->id)
            ->where('is_default', true)
            ->count();
    }
}
