<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\DesignOptionType;
use App\Events\DesignCreated;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Design;
use App\Models\DesignOption;
use App\Models\Size;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FrontendApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_public_city_endpoint_returns_cities_for_address_selectors(): void
    {
        $countryId = DB::table('countries')->insertGetId([
            'name' => json_encode(['ar' => 'الإمارات', 'en' => 'United Arab Emirates']),
            'code' => 'AE',
            'is_default' => true,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $cityId = DB::table('cities')->insertGetId([
            'name' => json_encode(['ar' => 'دبي', 'en' => 'Dubai']),
            'country_id' => $countryId,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        $this->getJson('/api/v1/general/cities')
            ->assertOk()
            ->assertJsonPath('data.0.id', $cityId)
            ->assertJsonPath('data.0.name.en', 'Dubai')
            ->assertJsonPath('data.0.country_id', $countryId);
    }

    public function test_design_options_endpoint_returns_active_options_with_frontend_image_field(): void
    {
        $customer = $this->makeCustomer('design-options');
        $this->grantPermissions($customer, ['designs.view']);
        Passport::actingAs($customer, [], 'customer');

        $active = DesignOption::create([
            'type' => DesignOptionType::FABRIC,
            'name' => ['ar' => 'قطن', 'en' => 'Cotton'],
            'price_adjustment' => 12.50,
            'is_active' => true,
        ]);

        $inactive = DesignOption::create([
            'type' => DesignOptionType::FABRIC,
            'name' => ['ar' => 'غير متاح', 'en' => 'Unavailable'],
            'price_adjustment' => 0,
            'is_active' => false,
        ]);

        $response = $this->getJson('/api/v1/shop/design-options')->assertOk();

        $response->assertJsonFragment([
            'id' => $active->id,
            'type' => DesignOptionType::FABRIC->value,
            'price_adjustment' => 12.5,
        ]);
        $response->assertJsonMissing(['id' => $inactive->id]);
        $response->assertJsonStructure(['data' => [['id', 'name', 'type', 'price_adjustment', 'image_url']]]);
    }

    public function test_public_showcase_excludes_private_and_inactive_designs(): void
    {
        $owner = $this->makeCustomer('showcase-owner');
        $public = $this->makeDesign($owner, true, true);
        $private = $this->makeDesign($owner, true, false);
        $inactive = $this->makeDesign($owner, false, true);

        $response = $this->getJson('/api/v1/shop/showcase-designs')->assertOk();

        $response->assertJsonFragment([
            'id' => $public->id,
            'total_price' => 125.0,
            'is_public' => true,
        ]);
        $response->assertJsonMissing(['id' => $private->id]);
        $response->assertJsonMissing(['id' => $inactive->id]);
        $response->assertJsonStructure(['data' => [['id', 'total_price', 'average_rating', 'is_public']]]);
    }

    public function test_customer_can_clone_a_public_design_into_a_private_owned_design(): void
    {
        Event::fake([DesignCreated::class]);

        $owner = $this->makeCustomer('clone-source-owner');
        $customer = $this->makeCustomer('clone-recipient');
        $sourceSize = $this->makeSize('SRC');
        $targetSize = $this->makeSize('DST');
        $source = $this->makeDesign($owner, true, true, $sourceSize);

        $this->grantPermissions($customer, ['designs.create']);
        Passport::actingAs($customer, [], 'customer');

        $response = $this->postJson("/api/v1/shop/designs/{$source->id}/clone", [
            'name' => 'My copied Kandura',
            'size_id' => $targetSize->id,
        ])->assertCreated();

        $cloneId = $response->json('data.id');

        $this->assertDatabaseHas('designs', [
            'id' => $cloneId,
            'customer_id' => $customer->id,
            'size_id' => $targetSize->id,
            'is_active' => true,
            'is_public' => false,
            'total_price' => '125.00',
        ]);

        $this->assertDatabaseHas('designs', [
            'id' => $source->id,
            'customer_id' => $owner->id,
            'is_public' => true,
        ]);
        Event::assertDispatched(DesignCreated::class);
    }

    public function test_customer_design_list_contains_only_the_authenticated_customers_designs(): void
    {
        $owner = $this->makeCustomer('my-designs-owner');
        $otherCustomer = $this->makeCustomer('other-designs-owner');
        $ownPrivateDesign = $this->makeDesign($owner, true, false);
        $otherPublicDesign = $this->makeDesign($otherCustomer, true, true);

        $this->grantPermissions($owner, ['designs.view']);
        Passport::actingAs($owner, [], 'customer');

        $response = $this->getJson('/api/v1/shop/designs')->assertOk();

        $response->assertJsonFragment(['id' => $ownPrivateDesign->id]);
        $response->assertJsonMissing(['id' => $otherPublicDesign->id]);
    }

    public function test_custom_measurements_design_can_be_created_without_a_standard_size(): void
    {
        Event::fake([DesignCreated::class]);

        $customer = $this->makeCustomer('custom-measurement-design');
        $this->grantPermissions($customer, ['designs.create']);
        Passport::actingAs($customer, [], 'customer');

        $response = $this->postJson('/api/v1/shop/designs', [
            'name' => ['ar' => 'كندورة مخصصة', 'en' => 'Custom Kandura'],
            'description' => ['ar' => 'وصف', 'en' => 'Description'],
            'measurements' => [
                'length' => 150,
                'chest' => 110,
                'shoulder' => 48,
                'sleeve' => 60,
                'neck' => 42,
            ],
            'total_price' => 150,
            'is_public' => true,
            'options' => [],
        ])->assertCreated();

        $designId = $response->json('data.id');

        $this->assertDatabaseHas('designs', [
            'id' => $designId,
            'customer_id' => $customer->id,
            'size_id' => null,
            'is_public' => true,
            'total_price' => '150.00',
        ]);

        $this->assertSame(
            110,
            (int) DB::table('designs')->where('id', $designId)->value('measurements->chest')
        );
    }

    public function test_customer_can_validate_coupon_and_receive_discount_amount(): void
    {
        $customer = $this->makeCustomer('coupon-validation');
        Passport::actingAs($customer, [], 'customer');

        $coupon = Coupon::create([
            'code' => 'TEST' . Str::upper(Str::random(8)),
            'type' => CouponType::PERCENTAGE,
            'value' => 10,
            'limit' => 10,
            'quantity' => 0,
            'max_usage_per_user' => 1,
            'min_purchase' => 50,
            'expires_at' => now()->addDays(2),
            'is_enabled' => true,
        ]);

        $this->postJson('/api/v1/shop/coupons/validate', [
            'coupon_code' => $coupon->code,
            'total_amount' => 100,
        ])
            ->assertOk()
            ->assertJsonPath('data.discount_amount', 10);
    }

    private function makeCustomer(string $suffix): Customer
    {
        return Customer::create([
            'phone' => '09' . substr(hash('sha256', $suffix . Str::uuid()->toString()), 0, 20),
            'password' => 'test-password',
        ]);
    }

    private function makeSize(string $suffix): Size
    {
        return Size::create([
            'name' => ['ar' => 'مقاس ' . $suffix, 'en' => 'Size ' . $suffix],
            'code' => $suffix . '-' . Str::upper(Str::random(6)),
        ]);
    }

    private function makeDesign(
        Customer $customer,
        bool $active,
        bool $public,
        ?Size $size = null
    ): Design {
        $size ??= $this->makeSize('DESIGN');

        return Design::create([
            'customer_id' => $customer->id,
            'size_id' => $size->id,
            'name' => ['ar' => 'تصميم', 'en' => 'Design'],
            'description' => ['ar' => 'وصف', 'en' => 'Description'],
            'total_price' => 125,
            'is_active' => $active,
            'is_public' => $public,
        ]);
    }

    private function grantPermissions(Customer $customer, array $names): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach ($names as $name) {
            $customer->givePermissionTo(Permission::findOrCreate($name, 'customer'));
        }

        $registrar->forgetCachedPermissions();
    }
}
