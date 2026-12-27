<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\DesignOptionType;
use App\Enums\PaymentMethod;
use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use App\Events\DesignCreated;
use App\Http\Resources\InvoiceResource;
use App\Http\Requests\Access\Api\RegisterRequest;
use App\Http\Requests\Review\StoreReviewRequest;
use App\Http\Requests\Profile\UpdateCustomerProfileRequest;
use App\Models\Address;
use App\Models\City;
use App\Models\Coupon;
use App\Models\Country;
use App\Models\Customer;
use App\Models\Design;
use App\Models\DesignOption;
use App\Models\Invoice;
use App\Models\Item;
use App\Models\Size;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Services\WalletService;
use App\Services\DesignService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Laravel\Passport\Passport;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class FrontendApiContractTest extends TestCase
{
    use RefreshDatabase;

    public function test_login_does_not_disclose_whether_a_customer_phone_is_registered(): void
    {
        $customer = $this->makeCustomer('login-enumeration');
        $payload = ['password' => 'WrongPassword123!'];

        $knownPhoneResponse = $this->postJson('/api/v1/auth/login', [
            ...$payload,
            'phone' => $customer->phone,
        ])->assertUnprocessable();

        $unknownPhoneResponse = $this->postJson('/api/v1/auth/login', [
            ...$payload,
            'phone' => '09000000000000000000',
        ])->assertUnprocessable();

        $this->assertSame(
            $knownPhoneResponse->json('errors'),
            $unknownPhoneResponse->json('errors')
        );
        $this->assertSame(
            'These credentials do not match our records.',
            $knownPhoneResponse->json('errors.0.error')
        );
    }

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

    public function test_wallet_transactions_endpoint_returns_paginated_customer_owned_entries(): void
    {
        $customer = $this->makeCustomer('wallet-transactions-owner');
        $otherCustomer = $this->makeCustomer('wallet-transactions-other');
        $this->grantPermissions($customer, ['wallet.view_transactions']);
        Passport::actingAs($customer, [], 'customer');

        $walletService = app(WalletService::class);
        $wallet = $walletService->getWalletBalance($customer);
        $wallet->update(['balance' => 50]);
        $otherWallet = $walletService->getWalletBalance($otherCustomer);
        $otherWallet->update(['balance' => 25]);

        for ($index = 1; $index <= 17; $index++) {
            WalletTransaction::create([
                'wallet_id' => $wallet->id,
                'type' => WalletTransactionType::DEPOSIT,
                'amount' => 1,
                'method' => PaymentMethod::WALLET,
                'status' => WalletTransactionStatus::CONFIRMED,
                'reference_id' => 'OWN-' . $index,
                'meta' => ['description' => 'Customer transaction ' . $index],
            ]);
        }

        $this->assertSame(17, $wallet->transactions()->count());

        $serviceWallet = app(WalletService::class)->getWalletBalance($customer);
        $this->assertSame($wallet->id, $serviceWallet->id);
        $servicePaginator = app(WalletService::class)->getTransactions($customer);
        $this->assertSame(17, $servicePaginator->total());
        $this->assertSame(15, $servicePaginator->perPage());

        WalletTransaction::create([
            'wallet_id' => $otherWallet->id,
            'type' => WalletTransactionType::DEPOSIT,
            'amount' => 999,
            'method' => PaymentMethod::WALLET,
            'status' => WalletTransactionStatus::CONFIRMED,
            'reference_id' => 'FOREIGN-PRIVATE-TRANSACTION',
            'meta' => ['description' => 'Must not be exposed'],
        ]);

        $this->getJson('/api/v1/account/wallet/transactions')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('meta.total', 17)
            ->assertJsonCount(15, 'data')
            ->assertJsonMissing(['reference_id' => 'FOREIGN-PRIVATE-TRANSACTION']);

        $this->getJson('/api/v1/account/wallet/transactions?per_page=5&page=2')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 5)
            ->assertJsonPath('meta.total', 17)
            ->assertJsonPath('meta.current_page', 2)
            ->assertJsonCount(5, 'data')
            ->assertJsonMissing(['reference_id' => 'FOREIGN-PRIVATE-TRANSACTION']);
    }

    public function test_customer_profile_avatar_upload_allows_raster_images_but_not_svg(): void
    {
        $rules = (new UpdateCustomerProfileRequest())->rules();
        $imageRules = $rules['profile_image'];

        $this->assertContains('image', $imageRules);
        $mimeRule = collect($imageRules)->first(
            fn ($rule) => is_string($rule) && str_starts_with($rule, 'mimes:')
        );

        $this->assertNotNull($mimeRule);
        $this->assertSame('mimes:jpeg,png,jpg,gif,webp', $mimeRule);
        $this->assertStringNotContainsString('svg', strtolower($mimeRule));
    }

    public function test_customer_registration_avatar_upload_rejects_svg_files(): void
    {
        $rules = (new RegisterRequest())->rules();
        $imageRules = $rules['profile_image'];

        $this->assertContains('image', $imageRules);
        $mimeRule = collect($imageRules)->first(
            fn ($rule) => is_string($rule) && str_starts_with($rule, 'mimes:')
        );

        $this->assertNotNull($mimeRule);
        $this->assertSame('mimes:jpeg,png,jpg,gif,webp', $mimeRule);
        $this->assertStringNotContainsString('svg', strtolower($mimeRule));
    }

    public function test_notifications_endpoint_returns_total_unread_count_and_fifteen_item_default_page(): void
    {
        $customer = $this->makeCustomer('notification-pagination');
        $this->grantPermissions($customer, ['notifications.view_own']);
        Passport::actingAs($customer, [], 'customer');

        foreach ([null, null, now()] as $readAt) {
            DB::table('notifications')->insert([
                'id' => (string) Str::uuid(),
                'type' => 'App\\Notifications\\TestNotification',
                'notifiable_type' => Customer::class,
                'notifiable_id' => $customer->id,
                'data' => json_encode([
                    'title' => 'Test notification',
                    'message' => 'Notification payload',
                ], JSON_THROW_ON_ERROR),
                'read_at' => $readAt,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $this->getJson('/api/v1/account/notifications?page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 15)
            ->assertJsonPath('unread_count', 2);

        $this->getJson('/api/v1/account/notifications?page=1&per_page=1')
            ->assertOk()
            ->assertJsonPath('meta.per_page', 1)
            ->assertJsonPath('unread_count', 2)
            ->assertJsonCount(1, 'data');
    }

    public function test_public_checkout_config_returns_server_owned_shipping_and_tax_policy(): void
    {
        $this->getJson('/api/v1/general/checkout-config')
            ->assertOk()
            ->assertJsonPath('data.shipping_cost', 20)
            ->assertJsonPath('data.tax_rate', 0.15)
            ->assertJsonPath('data.currency', strtoupper((string) config('shop.currency', 'AED')));
    }

    public function test_public_size_endpoint_returns_database_size_identifiers(): void
    {
        $size = Size::create([
            'name' => ['ar' => 'متوسط', 'en' => 'Medium'],
            'code' => 'SIZE-' . Str::upper(Str::random(6)),
        ]);

        $this->getJson('/api/v1/general/sizes')
            ->assertOk()
            ->assertJsonFragment([
                'id' => $size->id,
                'code' => $size->code,
                'name' => ['ar' => 'متوسط', 'en' => 'Medium'],
            ]);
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

    public function test_customer_cannot_order_another_customers_private_design(): void
    {
        $designOwner = $this->makeCustomer('private-order-design-owner');
        $customer = $this->makeCustomer('private-order-customer');
        $privateDesign = $this->makeDesign($designOwner, true, false);
        $address = $this->makeAddress($customer);

        $this->grantPermissions($customer, ['orders.create']);
        Passport::actingAs($customer, [], 'customer');

        $this->postJson('/api/v1/shop/orders', [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::CASH->value,
            'items' => [
                ['design_id' => $privateDesign->id, 'quantity' => 1, 'options' => []],
            ],
        ])->assertUnprocessable();

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_explicit_empty_design_options_do_not_add_all_active_options_to_order(): void
    {
        $customer = $this->makeCustomer('empty-design-options-order');
        $size = $this->makeSize('EMPTY');
        $design = $this->makeDesign($customer, true, false, $size);
        $option = DesignOption::create([
            'type' => DesignOptionType::BUTTON,
            'name' => ['ar' => 'زر اختياري', 'en' => 'Optional Button'],
            'price_adjustment' => 25,
            'is_active' => true,
        ]);
        $design->options()->attach($option->id);
        $address = $this->makeAddress($customer);

        $this->grantPermissions($customer, ['orders.create']);
        Passport::actingAs($customer, [], 'customer');

        $this->postJson('/api/v1/shop/orders', [
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::CASH->value,
            'items' => [
                ['design_id' => $design->id, 'quantity' => 1, 'options' => []],
            ],
        ])->assertCreated();

        $this->assertDatabaseHas('items', [
            'design_id' => $design->id,
            'unit_price' => '125.00',
            'subtotal' => '125.00',
        ]);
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

    public function test_customer_design_queries_hide_inactive_options_but_admin_queries_keep_them(): void
    {
        $customer = $this->makeCustomer('design-options-visibility');
        $design = $this->makeDesign($customer, true, false);

        $activeOption = DesignOption::create([
            'type' => DesignOptionType::BUTTON,
            'name' => ['ar' => 'زر نشط', 'en' => 'Active Button'],
            'price_adjustment' => 5,
            'is_active' => true,
        ]);
        $inactiveOption = DesignOption::create([
            'type' => DesignOptionType::BUTTON,
            'name' => ['ar' => 'زر متوقف', 'en' => 'Inactive Button'],
            'price_adjustment' => 8,
            'is_active' => false,
        ]);
        $design->options()->attach([$activeOption->id, $inactiveOption->id]);

        $service = app(DesignService::class);

        $customerDesign = $service->getDesigns([], $customer)
            ->getCollection()
            ->firstWhere('id', $design->id);

        $adminDesign = $service->getDesigns([], null, true)
            ->getCollection()
            ->firstWhere('id', $design->id);

        $this->assertNotNull($customerDesign);
        $this->assertNotNull($adminDesign);
        $this->assertSame(
            [$activeOption->id],
            $customerDesign->options->modelKeys()
        );
        $this->assertEqualsCanonicalizing(
            [$activeOption->id, $inactiveOption->id],
            $adminDesign->options->modelKeys()
        );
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
        $option = DesignOption::create([
            'type' => DesignOptionType::BUTTON,
            'name' => ['ar' => 'زر فاخر', 'en' => 'Premium Button'],
            'price_adjustment' => 15,
            'is_active' => true,
        ]);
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
            'options' => [$option->id],
        ])->assertCreated();

        $designId = $response->json('data.id');

        $this->assertSame(165.0, (float) $response->json('data.total_price'));
        $this->assertSame(150.0, (float) $response->json('data.base_price'));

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
        $this->assertDatabaseHas('design_design_option', [
            'design_id' => $designId,
            'design_option_id' => $option->id,
        ]);
    }

    public function test_customer_design_creation_uses_the_server_configured_base_price(): void
    {
        Event::fake([DesignCreated::class]);
        config(['shop.design_base_price' => 175.25]);

        $customer = $this->makeCustomer('server-priced-design');
        $this->grantPermissions($customer, ['designs.create']);
        Passport::actingAs($customer, [], 'customer');

        $response = $this->postJson('/api/v1/shop/designs', [
            'name' => ['ar' => 'تصميم بسعر الخادم', 'en' => 'Server priced design'],
            'measurements' => [
                'length' => 150,
                'chest' => 110,
                'shoulder' => 48,
                'sleeve' => 60,
                'neck' => 42,
            ],
            // A manipulated browser amount must not influence the stored price.
            'total_price' => 0.01,
            'options' => [],
        ])->assertCreated();

        $designId = $response->json('data.id');

        $this->assertSame(175.25, (float) $response->json('data.base_price'));
        $this->assertDatabaseHas('designs', [
            'id' => $designId,
            'customer_id' => $customer->id,
            'total_price' => '175.25',
        ]);
    }

    public function test_customer_design_updates_cannot_change_the_server_managed_base_price(): void
    {
        $customer = $this->makeCustomer('protected-design-price');
        $design = $this->makeDesign($customer, true, false);
        $originalPrice = (string) $design->getRawOriginal('total_price');

        $this->grantPermissions($customer, ['designs.update_own']);
        Passport::actingAs($customer, [], 'customer');

        $this->putJson("/api/v1/shop/designs/{$design->id}", [
            'total_price' => 0.01,
        ])->assertOk();

        $this->assertDatabaseHas('designs', [
            'id' => $design->id,
            'total_price' => $originalPrice,
        ]);
    }

    public function test_checkout_config_exposes_the_server_owned_shipping_and_design_prices(): void
    {
        config([
            'shop.shipping_cost' => 20.00,
            'shop.tax_rate' => 0.15,
            'shop.design_base_price' => 175.25,
            'shop.currency' => 'aed',
        ]);

        $this->getJson('/api/v1/general/checkout-config')
            ->assertOk()
            ->assertJsonPath('data.shipping_cost', 20)
            ->assertJsonPath('data.tax_rate', 0.15)
            ->assertJsonPath('data.design_base_price', 175.25)
            ->assertJsonPath('data.currency', 'AED');
    }

    public function test_order_rating_can_be_submitted_without_an_optional_comment(): void
    {
        $request = new StoreReviewRequest();
        $validator = Validator::make([
            'rating' => 5,
            'type' => 'order',
            'id' => 1,
            'order_number' => 'ORDER-OPTIONAL-COMMENT',
        ], $request->rules());

        $this->assertFalse($validator->fails(), $validator->errors()->toJson());
    }

    public function test_invoice_detail_returns_items_from_its_related_order(): void
    {
        $customer = $this->makeCustomer('invoice-detail-items');
        $order = $this->makeTestOrderForInvoice($customer);

        $size = Size::create([
            'name' => ['ar' => 'مقاس الفاتورة', 'en' => 'Invoice Size'],
            'code' => 'INV-SIZE-' . Str::upper(Str::random(6)),
        ]);
        $design = Design::create([
            'customer_id' => $customer->id,
            'size_id' => $size->id,
            'name' => ['ar' => 'تصميم الفاتورة', 'en' => 'Invoice Design'],
            'description' => ['ar' => 'وصف', 'en' => 'Description'],
            'total_price' => 85,
            'is_active' => true,
            'is_public' => false,
        ]);
        $item = Item::create([
            'order_id' => $order->id,
            'design_id' => $design->id,
            'size_id' => $size->id,
            'quantity' => 2,
            'unit_price' => 85,
            'subtotal' => 170,
        ]);
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-DETAIL-' . Str::upper(Str::random(8)),
            'total_amount' => $order->grand_total,
            'status' => 'paid',
            'issued_at' => now(),
        ]);

        $this->grantPermissions($customer, ['invoices.view_own']);
        Passport::actingAs($customer, [], 'customer');

        $this->getJson("/api/v1/account/invoices/{$invoice->id}")
            ->assertOk()
            ->assertJsonPath('data.id', $invoice->id)
            ->assertJsonPath('data.items_count', 1)
            ->assertJsonPath('data.designs_total', 100)
            ->assertJsonPath('data.shipping_cost', 10)
            ->assertJsonPath('data.discount_amount', 0)
            ->assertJsonPath('data.tax', 0)
            ->assertJsonPath('data.total_amount', 110)
            ->assertJsonPath('data.items.0.id', $item->id)
            ->assertJsonPath('data.items.0.design.id', $design->id)
            ->assertJsonPath('data.items.0.design.name', 'Invoice Design')
            ->assertJsonPath('data.items.0.size.id', $size->id)
            ->assertJsonPath('data.items.0.quantity', 2)
            ->assertJsonPath('data.items.0.unit_price', 85)
            ->assertJsonPath('data.items.0.subtotal', 170);
    }

    public function test_invoice_pdf_links_are_signed_and_expire(): void
    {
        $customer = $this->makeCustomer('invoice-link-expiry');
        $order = $this->makeTestOrderForInvoice($customer);

        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-' . Str::upper(Str::random(10)),
            'total_amount' => $order->grand_total,
            'status' => 'paid',
            'issued_at' => now(),
        ]);

        $data = (new InvoiceResource($invoice->load('order')))->resolve();
        parse_str((string) parse_url($data['pdf_url'], PHP_URL_QUERY), $query);

        $this->assertArrayHasKey('signature', $query);
        $this->assertArrayHasKey('expires', $query);
        $this->assertGreaterThan(now()->timestamp, (int) $query['expires']);
        $this->assertLessThanOrEqual(
            now()->addHour()->timestamp + 5,
            (int) $query['expires']
        );
    }

    private function makeTestOrderForInvoice(Customer $customer): \App\Models\Order
    {
        return \App\Models\Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'INVTEST-' . Str::upper(Str::random(10)),
            'designs_total' => 100,
            'shipping_cost' => 10,
            'discount_amount' => 0,
            'grand_total' => 110,
            'tax' => 0,
            'payment_method' => \App\Enums\PaymentMethod::CASH,
            'status' => \App\Enums\OrderStatus::COMPLETED,
            'payment_status' => \App\Enums\PaymentStatus::PAID,
        ]);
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

    private function makeAddress(Customer $customer): Address
    {
        $now = now();

        $countryId = DB::table('countries')->insertGetId([
            'name' => json_encode(['ar' => 'الإمارات', 'en' => 'United Arab Emirates']),
            'code' => 'AE',
            'is_default' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $cityId = DB::table('cities')->insertGetId([
            'name' => json_encode(['ar' => 'دبي', 'en' => 'Dubai']),
            'country_id' => $countryId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Address::create([
            'customer_id' => $customer->id,
            'country_id' => $countryId,
            'city_id' => $cityId,
            'house_number' => '12A',
            'street' => ['ar' => 'شارع الاختبار', 'en' => 'Test Street'],
            'details' => ['ar' => 'تفاصيل', 'en' => 'Details'],
            'is_default' => true,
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
