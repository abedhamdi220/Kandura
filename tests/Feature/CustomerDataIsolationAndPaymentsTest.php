<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Enums\DesignOptionType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\WalletTransactionType;
use App\Events\ReviewCreated;
use App\Events\OrderStatusUpdated;
use App\Events\SendInvoiceEvent;
use App\Events\OrderCreated;
use App\Listeners\Customer\CreateInvoice;
use App\Listeners\Customer\SendInvoiceOnOrderCompletion;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Invoice;
use App\Models\Review;
use App\Models\Size;
use App\Models\Design;
use App\Models\DesignOption;
use App\Models\Profile;
use App\Models\Wallet;
use App\Models\WalletTransaction;
use App\Http\Requests\Order\StoreOrderRequest;
use App\Http\Requests\Order\UpdateOrderRequest;
use App\Policies\DesignPolicy;
use App\Policies\ReviewPolicy;
use App\Policies\OrderPolicy;
use App\Http\Resources\DesignOptionResource;
use App\Http\Resources\CustomerPublicResource;
use App\Services\AddressService;
use App\Services\CouponService;
use App\Services\OrderService;
use App\Services\ReviewService;
use App\Services\InvoiceService;
use App\Services\Payment\StripePaymentConfirmationService;
use App\Services\Payment\Strategies\WalletPaymentStrategy;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Laravel\Passport\Passport;
use RuntimeException;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\PermissionRegistrar;
use Tests\TestCase;

class CustomerDataIsolationAndPaymentsTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_list_is_scoped_to_the_authenticated_customer_id(): void
    {
        $owner = $this->makeCustomer('order-owner');
        $other = $this->makeCustomer('order-other');

        $ownedOrder = $this->makeOrder($owner);
        $this->makeOrder($other);

        $orders = app(OrderService::class)->listForCustomer([], $owner->id);

        $this->assertSame([$ownedOrder->id], $orders->getCollection()->modelKeys());
    }

    public function test_invoice_notification_event_is_sent_only_for_completed_orders_with_permission(): void
    {
        Event::fake([SendInvoiceEvent::class]);

        $customer = $this->makeCustomer('invoice-completion-notification');
        $this->grantCustomerPermissions($customer, ['invoices.view_own']);

        $listener = app(SendInvoiceOnOrderCompletion::class);
        $pendingOrder = $this->makeOrder($customer);
        $listener->handle(new OrderStatusUpdated($pendingOrder));

        Event::assertNotDispatched(SendInvoiceEvent::class);

        $completedOrder = $this->makeOrder($customer);
        $completedOrder->update(['status' => OrderStatus::COMPLETED]);
        $completedOrder = $completedOrder->fresh();

        $this->assertSame(OrderStatus::COMPLETED, $completedOrder->status);

        $listener->handle(new OrderStatusUpdated($completedOrder));

        Event::assertDispatchedTimes(SendInvoiceEvent::class, 1);
        Event::assertDispatched(
            SendInvoiceEvent::class,
            fn (SendInvoiceEvent $event) => $event->order->is($completedOrder)
        );
    }

    public function test_order_review_is_allowed_only_after_completion_for_the_owner(): void
    {
        $owner = $this->makeCustomer('review-order-owner');
        $otherCustomer = $this->makeCustomer('review-order-other');

        $order = new Order();
        $order->customer_id = $owner->id;
        $order->order_number = 'REVIEW-ORDER-123';
        $policy = new OrderPolicy();

        $order->status = OrderStatus::CONFIRMED;
        $this->assertFalse($policy->review($owner, $order, $order->order_number));

        $order->status = OrderStatus::COMPLETED;
        $this->assertTrue($policy->review($owner, $order, $order->order_number));
        $this->assertFalse($policy->review($otherCustomer, $order, $order->order_number));
        $this->assertFalse($policy->review($owner, $order, 'WRONG-ORDER-NUMBER'));
    }

    public function test_order_numbers_remain_unique_for_orders_created_in_the_same_second(): void
    {
        $customer = $this->makeCustomer('same-second-order-numbers');
        Carbon::setTestNow(now());

        try {
            $orders = collect(range(1, 150))
                ->map(fn () => $this->makeOrder($customer));

            $orderNumbers = $orders->pluck('order_number');

            $this->assertCount(150, $orderNumbers->unique());

            foreach ($orderNumbers as $orderNumber) {
                $this->assertMatchesRegularExpression(
                    '/^KAN-\\d+-[A-Z0-9]{12}$/',
                    $orderNumber
                );
            }
        } finally {
            Carbon::setTestNow();
        }
    }

    public function test_customer_cannot_delete_a_pending_unpaid_card_order(): void
    {
        $customer = $this->makeCustomer('card-order-delete-owner');
        $cashOrder = $this->makeOrder($customer, PaymentMethod::CASH);
        $cardOrder = $this->makeOrder($customer, PaymentMethod::CARD);
        $cardOrder->update(['session_id' => 'cs_test_open_checkout_session']);

        $policy = new OrderPolicy();

        $this->assertTrue($policy->delete($customer, $cashOrder));
        $this->assertFalse($policy->delete($customer, $cardOrder));
    }

    public function test_address_list_is_scoped_to_the_authenticated_customer_id(): void
    {
        $owner = $this->makeCustomer('address-owner');
        $other = $this->makeCustomer('address-other');

        $ownedAddress = $this->makeAddress($owner);
        $this->makeAddress($other);

        $addresses = app(AddressService::class)->listForCustomer(['search' => 'Test Street'], $owner->id);

        $this->assertSame([$ownedAddress->id], $addresses->getCollection()->modelKeys());
        $this->assertSame('12A', $addresses->first()->house_number);
    }

    public function test_address_default_changes_leave_exactly_one_default_for_the_customer(): void
    {
        $customer = $this->makeCustomer('address-default-serialization');
        Passport::actingAs($customer, [], 'customer');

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

        $service = app(AddressService::class);
        $first = $service->createAddress([
            'city_id' => $cityId,
            'house_number' => '1',
            'street' => ['en' => 'First Street'],
            'details' => ['en' => 'First address'],
            'is_default' => false,
        ]);
        $second = $service->createAddress([
            'city_id' => $cityId,
            'house_number' => '2',
            'street' => ['en' => 'Second Street'],
            'details' => ['en' => 'Second address'],
            'is_default' => true,
        ]);

        $this->assertFalse($first->fresh()->is_default);
        $this->assertTrue($second->fresh()->is_default);
        $this->assertSame(
            1,
            Address::query()
                ->where('customer_id', $customer->id)
                ->where('is_default', true)
                ->count()
        );

        $service->updateAddress(['is_default' => true], $first->fresh());

        $this->assertTrue($first->fresh()->is_default);
        $this->assertFalse($second->fresh()->is_default);
        $this->assertSame(
            1,
            Address::query()
                ->where('customer_id', $customer->id)
                ->where('is_default', true)
                ->count()
        );
    }

    public function test_order_creation_rejects_an_address_owned_by_another_customer(): void
    {
        $customer = $this->makeCustomer('order-create-owner');
        $otherCustomer = $this->makeCustomer('order-create-other');
        $foreignAddress = $this->makeAddress($otherCustomer);

        try {
            app(OrderService::class)->handleOrderCreation([
                'address_id' => $foreignAddress->id,
                'items' => [],
            ], $customer);

            $this->fail('Order creation accepted another customer address.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('address_id', $exception->errors());
        }

        $this->assertDatabaseCount('orders', 0);
    }

    public function test_editing_an_unpaid_order_updates_its_existing_invoice_total(): void
    {
        $customer = $this->makeCustomer('order-invoice-total-sync');
        $order = $this->makeOrder($customer, PaymentMethod::CASH, 110.00);

        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'total_amount' => 110.00,
            'status' => PaymentStatus::UNPAID,
            'issued_at' => now(),
        ]);

        $size = Size::create([
            'name' => ['ar' => 'مقاس الاختبار', 'en' => 'Invoice Sync Size'],
            'code' => 'INVOICE-SYNC-' . Str::upper(Str::random(6)),
        ]);
        $design = Design::create([
            'customer_id' => $customer->id,
            'size_id' => $size->id,
            'name' => ['ar' => 'تصميم اختبار', 'en' => 'Invoice Sync Design'],
            'description' => ['ar' => 'وصف', 'en' => 'Description'],
            'total_price' => 175.00,
            'is_active' => true,
            'is_public' => false,
        ]);

        $updatedOrder = app(OrderService::class)->updateOrder($order, [
            'items' => [
                [
                    'design_id' => $design->id,
                    'quantity' => 2,
                    'options' => [],
                ],
            ],
        ]);

        $this->assertSame(52.5, (float) $updatedOrder->tax);
        $this->assertSame(412.5, (float) $updatedOrder->grand_total);
        $this->assertSame(412.5, (float) $invoice->fresh()->total_amount);
        $this->assertSame(PaymentStatus::UNPAID->value, $invoice->fresh()->status);
    }

    public function test_order_update_rejects_an_address_owned_by_another_customer(): void
    {
        $customer = $this->makeCustomer('order-update-owner');
        $otherCustomer = $this->makeCustomer('order-update-other');
        $order = $this->makeOrder($customer);
        $foreignAddress = $this->makeAddress($otherCustomer);

        try {
            app(OrderService::class)->updateOrder($order, [
                'address_id' => $foreignAddress->id,
            ]);

            $this->fail('Order update accepted another customer address.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('address_id', $exception->errors());
        }

        $this->assertNull($order->fresh()->address_id);
    }

    public function test_inactive_design_is_visible_only_to_its_owner(): void
    {
        $owner = new Customer();
        $owner->id = 10;

        $otherCustomer = new Customer();
        $otherCustomer->id = 20;

        $inactiveDesign = new Design(['is_active' => false]);
        $inactiveDesign->customer_id = $owner->id;

        $policy = new DesignPolicy();

        $this->assertTrue($policy->view($owner, $inactiveDesign));
        $this->assertFalse($policy->view($otherCustomer, $inactiveDesign));
    }

    public function test_public_customer_resource_does_not_expose_private_profile_fields(): void
    {
        $customer = new Customer();
        $customer->id = 25;
        $customer->phone = 'private-phone';

        $profile = new Profile([
            'name' => ['en' => 'Public Seller'],
        ]);

        $customer->setRelation('profile', $profile);

        $data = (new CustomerPublicResource($customer))->toArray(request());

        $this->assertSame(25, $data['id']);
        $this->assertSame('Public Seller', $data['name']);
        $this->assertArrayNotHasKey('phone', $data);
    }

    public function test_design_option_resource_uses_model_price_without_assuming_pivot_columns(): void
    {
        $option = new DesignOption([
            'name' => ['en' => 'Standard Cuff'],
            'type' => DesignOptionType::BUTTON,
            'price_adjustment' => '12.50',
        ]);

        $data = (new DesignOptionResource($option))->toArray(request());

        $this->assertSame(12.5, $data['price_adjustment']);
        $this->assertArrayNotHasKey('quantity', $data);
    }

    public function test_invoice_created_after_wallet_payment_uses_latest_order_payment_state(): void
    {
        $customer = $this->makeCustomer('invoice-after-wallet-payment');
        $this->grantCustomerPermissions($customer, ['invoices.view_own']);

        $order = $this->makeOrder($customer, PaymentMethod::WALLET, 110.00);
        $this->makeWallet($customer, 200);

        app(WalletPaymentStrategy::class)->pay($order, $customer);

        // Simulate the after-commit listener running after the wallet strategy
        // has paid the order. It must reload the saved order, not trust the event model.
        app(CreateInvoice::class)->handle(new OrderCreated($order));

        $invoice = Invoice::where('order_id', $order->id)->firstOrFail();

        $this->assertSame(PaymentStatus::PAID->value, $invoice->status);
        $this->assertSame(110.0, (float) $invoice->total_amount);

        // A replay must update the same invoice rather than create a duplicate.
        app(CreateInvoice::class)->handle(new OrderCreated($order));
        $this->assertSame(1, Invoice::where('order_id', $order->id)->count());
    }

    public function test_customer_cannot_create_duplicate_reviews_for_the_same_public_design(): void
    {
        Event::fake([ReviewCreated::class]);

        $owner = $this->makeCustomer('review-design-owner');
        $reviewer = $this->makeCustomer('reviewer-customer');

        $size = Size::create([
            'name' => ['ar' => 'متوسط', 'en' => 'Medium'],
            'code' => 'REVIEW-' . Str::upper(Str::random(6)),
        ]);

        $design = Design::create([
            'customer_id' => $owner->id,
            'size_id' => $size->id,
            'name' => ['ar' => 'تصميم للمراجعة', 'en' => 'Reviewable Design'],
            'description' => ['ar' => 'وصف', 'en' => 'Description'],
            'total_price' => 100,
            'is_active' => true,
            'is_public' => true,
        ]);

        $service = app(ReviewService::class);
        $payload = [
            'type' => 'design',
            'id' => $design->id,
            'rating' => 5,
            'comment' => ['ar' => 'ممتاز', 'en' => 'Excellent'],
        ];

        $service->createReview($reviewer, $payload);

        try {
            $service->createReview($reviewer, $payload);
            $this->fail('A customer created a second review for the same design.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('message', $exception->errors());
        }

        $this->assertSame(
            1,
            Review::query()
                ->where('reviewable_type', Design::class)
                ->where('reviewable_id', $design->id)
                ->where('customer_id', $reviewer->id)
                ->count()
        );
        Event::assertDispatchedTimes(ReviewCreated::class, 1);
    }

    public function test_review_detail_is_visible_only_to_its_owner(): void
    {
        $owner = new Customer();
        $owner->id = 10;

        $otherCustomer = new Customer();
        $otherCustomer->id = 20;

        $review = new Review();
        $review->customer_id = $owner->id;

        $policy = new ReviewPolicy();

        $this->assertTrue($policy->view($owner, $review));
        $this->assertFalse($policy->view($otherCustomer, $review));
    }

    public function test_customer_can_remove_a_shared_device_token_only_from_its_own_relation(): void
    {
        $firstCustomer = $this->makeCustomer('token-first');
        $secondCustomer = $this->makeCustomer('token-second');
        $token = 'test-device-token-123';

        $firstCustomer->addDeviceToken($token);
        $secondCustomer->addDeviceToken($token);

        $firstCustomer->removeDeviceToken($token);

        $this->assertDatabaseMissing('device_tokens', [
            'token' => $token,
            'tokenable_type' => Customer::class,
            'tokenable_id' => $firstCustomer->id,
        ]);

        $this->assertDatabaseHas('device_tokens', [
            'token' => $token,
            'tokenable_type' => Customer::class,
            'tokenable_id' => $secondCustomer->id,
        ]);
    }

    public function test_coupon_minimum_purchase_is_enforced_on_apply_and_recalculation(): void
    {
        $customer = $this->makeCustomer('coupon-minimum-owner');
        $coupon = Coupon::create([
            'code' => 'MIN-' . Str::upper(Str::random(8)),
            'type' => CouponType::FIXED,
            'value' => 10,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 5,
            'max_usage_per_user' => 1,
            'min_purchase' => 150,
        ]);
        $order = $this->makeOrder($customer);
        $service = app(CouponService::class);

        try {
            $service->apply($coupon, $order, $customer, 100);
            $this->fail('Coupon applied below its minimum purchase amount.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon_code', $exception->errors());
        }

        try {
            $service->calculateOnly($coupon, 100);
            $this->fail('Coupon recalculation ignored its minimum purchase amount.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon_code', $exception->errors());
        }

        $this->assertSame(0, $coupon->fresh()->quantity);
        $this->assertSame(0, CouponUsage::where('order_id', $order->id)->count());
    }

    public function test_coupon_usage_records_the_actual_discount_and_reverts_once_per_usage(): void
    {
        $customer = $this->makeCustomer('coupon-owner');
        $coupon = Coupon::create([
            'code' => 'TEST-' . Str::upper(Str::random(8)),
            'type' => CouponType::FIXED,
            'value' => 10,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 5,
            'max_usage_per_user' => 1,
            'min_purchase' => 0,
        ]);
        $order = $this->makeOrder($customer);

        $service = app(CouponService::class);
        $discount = $service->apply($coupon, $order, $customer, 100);

        $this->assertSame(10.0, $discount);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'discount_amount' => 10.00,
        ]);
        $this->assertSame(1, $coupon->fresh()->quantity);

        $service->revertUsage($order);
        $service->revertUsage($order);

        $this->assertSame(0, $coupon->fresh()->quantity);
        $this->assertSame(0, CouponUsage::where('order_id', $order->id)->count());
    }

    public function test_percentage_coupon_discount_is_rounded_to_currency_precision(): void
    {
        $customer = $this->makeCustomer('coupon-rounding-owner');
        $coupon = Coupon::create([
            'code' => 'ROUND-' . Str::upper(Str::random(8)),
            'type' => CouponType::PERCENTAGE,
            'value' => 12.35,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 5,
            'max_usage_per_user' => 1,
            'min_purchase' => 0,
        ]);
        $order = $this->makeOrder($customer);

        $discount = app(CouponService::class)->apply($coupon, $order, $customer, 99.99);

        $this->assertSame(12.35, $discount);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'discount_amount' => 12.35,
        ]);
    }

    public function test_order_status_event_dispatches_only_when_status_actually_changes(): void
    {
        Event::fake([OrderStatusUpdated::class]);

        $customer = $this->makeCustomer('order-status-event-owner');
        $order = $this->makeOrder($customer, PaymentMethod::CASH);
        $service = app(OrderService::class);

        $confirmed = $service->updateStatus($order, OrderStatus::CONFIRMED);
        $this->assertSame(OrderStatus::CONFIRMED, $confirmed->status);
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 1);

        $sameConfirmed = $service->updateStatus($confirmed, OrderStatus::CONFIRMED, [
            'note' => 'Admin updated note only',
        ]);
        $this->assertSame('Admin updated note only', $sameConfirmed->note);
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 1);

        $completed = $service->updateStatus($sameConfirmed, OrderStatus::COMPLETED);
        $this->assertSame(OrderStatus::COMPLETED, $completed->status);
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 2);

        $sameCompleted = $service->updateStatus($completed, OrderStatus::COMPLETED, [
            'note' => 'Final note adjustment',
        ]);
        $this->assertSame('Final note adjustment', $sameCompleted->note);
        Event::assertDispatchedTimes(OrderStatusUpdated::class, 2);
    }

    public function test_order_service_rejects_cancelling_a_card_order_with_a_checkout_session(): void
    {
        $customer = $this->makeCustomer('stripe-cancel-owner');
        $order = $this->makeOrder($customer, PaymentMethod::CARD);
        $order->update(['session_id' => 'cs_test_open_checkout_session']);

        try {
            app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);
            $this->fail('An order with a Stripe Checkout session was cancelled.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        try {
            app(OrderService::class)->updateStatus($order, OrderStatus::PROCESSING);
            $this->fail('An unpaid Stripe order with a Checkout session was moved to processing.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(OrderStatus::PENDING, $order->fresh()->status);
        $this->assertSame('cs_test_open_checkout_session', $order->fresh()->session_id);
    }

    public function test_expired_stripe_session_is_audited_and_allows_safe_cancellation(): void
    {
        $customer = $this->makeCustomer('stripe-expired-owner');
        $order = $this->makeOrder($customer, PaymentMethod::CARD);
        $sessionId = 'cs_test_expired_checkout_session';
        $order->update(['session_id' => $sessionId]);

        $session = (object) [
            'id' => $sessionId,
            'metadata' => (object) [
                'order_id' => (string) $order->id,
                'customer_id' => (string) $customer->id,
                'type' => 'order_payment',
            ],
            'mode' => 'payment',
        ];

        $service = app(StripePaymentConfirmationService::class);
        $expired = $service->expireUnpaidSession($session);
        $replayed = $service->expireUnpaidSession($session);

        $this->assertNotNull($expired->stripe_session_expired_at);
        $this->assertSame(
            $expired->stripe_session_expired_at->toDateTimeString(),
            $replayed->stripe_session_expired_at->toDateTimeString()
        );
        $this->assertSame(PaymentStatus::UNPAID, $order->fresh()->payment_status);

        $paidSession = (object) [
            'id' => $sessionId,
            'metadata' => $session->metadata,
            'mode' => 'payment',
            'payment_status' => 'paid',
            'currency' => config('shop.currency', 'aed'),
            'amount_total' => 11000,
            'payment_intent' => 'pi_test_expired_' . Str::random(12),
        ];

        try {
            $service->confirmPaidSession($paidSession);
            $this->fail('An expired Stripe session was accepted as a paid session.');
        } catch (RuntimeException $exception) {
            $this->assertSame(PaymentStatus::UNPAID, $order->fresh()->payment_status);
        }

        try {
            app(OrderService::class)->updateStatus($order, OrderStatus::PROCESSING);
            $this->fail('An expired but unpaid card order was moved to processing.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $cancelled = app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);

        $this->assertSame(OrderStatus::CANCELLED, $cancelled->status);
        $this->assertNotNull($cancelled->stripe_session_expired_at);

        app(OrderService::class)->deleteOrder($cancelled);

        $this->assertSoftDeleted('orders', ['id' => $order->id]);

        // Stripe may retry an already-acknowledged expiry event after admin cleanup.
        $replayedAfterDeletion = $service->expireUnpaidSession($session);
        $this->assertNotNull($replayedAfterDeletion->stripe_session_expired_at);
        $this->assertTrue($replayedAfterDeletion->trashed());
    }

    public function test_paid_order_cannot_be_deleted_or_cancelled_and_coupon_usage_is_preserved(): void
    {
        $customer = $this->makeCustomer('paid-order-protection-owner');
        $coupon = Coupon::create([
            'code' => 'PAID-' . Str::upper(Str::random(8)),
            'type' => CouponType::FIXED,
            'value' => 10,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 5,
            'max_usage_per_user' => 1,
            'min_purchase' => 0,
        ]);
        $order = $this->makeOrder($customer, PaymentMethod::CARD);
        $order->update([
            'session_id' => 'cs_test_paid_checkout_session',
            'payment_status' => PaymentStatus::PAID,
            'status' => OrderStatus::PROCESSING,
        ]);
        app(CouponService::class)->apply($coupon, $order, $customer, 100);

        try {
            app(OrderService::class)->deleteOrder($order);
            $this->fail('A paid order was deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        try {
            app(OrderService::class)->updateStatus($order, OrderStatus::CANCELLED);
            $this->fail('A paid order was cancelled without a refund.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertDatabaseHas('orders', ['id' => $order->id]);
        $this->assertDatabaseHas('coupon_usages', ['order_id' => $order->id, 'coupon_id' => $coupon->id]);
        $this->assertSame(1, $coupon->fresh()->quantity);
        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);
        $this->assertSame(OrderStatus::PROCESSING, $order->fresh()->status);
    }

    public function test_deleting_an_unpaid_cash_order_reverts_its_coupon_usage(): void
    {
        $customer = $this->makeCustomer('unpaid-order-delete-owner');
        $coupon = Coupon::create([
            'code' => 'DEL-' . Str::upper(Str::random(8)),
            'type' => CouponType::FIXED,
            'value' => 10,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 5,
            'max_usage_per_user' => 1,
            'min_purchase' => 0,
        ]);
        $order = $this->makeOrder($customer, PaymentMethod::CASH);
        app(CouponService::class)->apply($coupon, $order, $customer, 100);

        app(OrderService::class)->deleteOrder($order);

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
        $this->assertSame(0, $coupon->fresh()->quantity);
        $this->assertSame(0, CouponUsage::where('order_id', $order->id)->count());
    }

    public function test_fulfillment_orders_cannot_be_downgraded_to_bypass_delete_protection(): void
    {
        $customer = $this->makeCustomer('fulfillment-transition-owner');

        $processingOrder = $this->makeOrder($customer, PaymentMethod::CASH);
        $processingOrder->update(['status' => OrderStatus::PROCESSING]);

        foreach ([OrderStatus::PENDING, OrderStatus::CANCELLED] as $targetStatus) {
            try {
                app(OrderService::class)->updateStatus($processingOrder, $targetStatus);
                $this->fail("A processing order was moved to {$targetStatus->value}.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }
        }

        $confirmedOrder = $this->makeOrder($customer, PaymentMethod::CASH);
        $confirmedOrder->update(['status' => OrderStatus::CONFIRMED]);

        try {
            app(OrderService::class)->updateStatus($confirmedOrder, OrderStatus::PENDING);
            $this->fail('A confirmed order was moved back to pending.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('status', $exception->errors());
        }

        $this->assertSame(OrderStatus::CONFIRMED, $confirmedOrder->fresh()->status);

        $completedOrder = $this->makeOrder($customer, PaymentMethod::CASH);
        $completedOrder->update(['status' => OrderStatus::COMPLETED]);

        foreach ([OrderStatus::PROCESSING, OrderStatus::CANCELLED, OrderStatus::PENDING] as $targetStatus) {
            try {
                app(OrderService::class)->updateStatus($completedOrder, $targetStatus);
                $this->fail("A completed order was moved to {$targetStatus->value}.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('status', $exception->errors());
            }
        }

        $this->assertSame(OrderStatus::PROCESSING, $processingOrder->fresh()->status);
        $this->assertSame(OrderStatus::COMPLETED, $completedOrder->fresh()->status);

        foreach ([$processingOrder, $completedOrder] as $order) {
            try {
                app(OrderService::class)->deleteOrder($order);
                $this->fail('A fulfillment order was deleted.');
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('order', $exception->errors());
            }
        }
    }

    public function test_confirmed_or_fulfillment_orders_cannot_be_deleted_or_release_coupon_usage(): void
    {
        $customer = $this->makeCustomer('protected-unpaid-order-owner');
        $coupon = Coupon::create([
            'code' => 'KEEP-' . Str::upper(Str::random(8)),
            'type' => CouponType::FIXED,
            'value' => 10,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 10,
            'max_usage_per_user' => 0,
            'min_purchase' => 0,
        ]);

        $protectedStatuses = [
            OrderStatus::CONFIRMED,
            OrderStatus::PROCESSING,
            OrderStatus::COMPLETED,
        ];
        $orders = [];

        foreach ($protectedStatuses as $status) {
            $order = $this->makeOrder($customer, PaymentMethod::CASH);
            $order->update(['status' => $status]);
            app(CouponService::class)->apply($coupon, $order, $customer, 100);

            try {
                app(OrderService::class)->deleteOrder($order);
                $this->fail("A {$status->value} unpaid order was deleted.");
            } catch (ValidationException $exception) {
                $this->assertArrayHasKey('order', $exception->errors());
            }

            $orders[] = $order;
        }

        foreach ($orders as $order) {
            $this->assertDatabaseHas('orders', [
                'id' => $order->id,
                'status' => $order->status->value,
                'payment_status' => PaymentStatus::UNPAID->value,
            ]);
            $this->assertDatabaseHas('coupon_usages', [
                'order_id' => $order->id,
                'coupon_id' => $coupon->id,
            ]);
        }

        $this->assertSame(3, $coupon->fresh()->quantity);
        $this->assertSame(3, CouponUsage::where('coupon_id', $coupon->id)->count());
    }

    public function test_coupon_with_usage_history_cannot_be_deleted(): void
    {
        $customer = $this->makeCustomer('coupon-history-owner');
        $coupon = Coupon::create([
            'code' => 'HIST-' . Str::upper(Str::random(8)),
            'type' => CouponType::FIXED,
            'value' => 10,
            'is_enabled' => true,
            'quantity' => 0,
            'limit' => 10,
            'max_usage_per_user' => 0,
            'min_purchase' => 0,
        ]);
        $order = $this->makeOrder($customer, PaymentMethod::CASH);

        app(CouponService::class)->apply($coupon, $order, $customer, 100);

        try {
            app(CouponService::class)->deleteCoupon($coupon);
            $this->fail('A coupon with usage history was deleted.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('coupon', $exception->errors());
        }

        $this->assertDatabaseHas('coupons', ['id' => $coupon->id, 'quantity' => 1]);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
        ]);
    }

    public function test_order_update_rechecks_locked_state_instead_of_trusting_a_stale_model(): void
    {
        $customer = $this->makeCustomer('stale-order-update-owner');

        $paidOrder = $this->makeOrder($customer, PaymentMethod::CASH);
        $stalePaidOrder = $paidOrder->fresh();
        $paidOrder->update(['payment_status' => PaymentStatus::PAID]);

        try {
            app(OrderService::class)->updateOrder($stalePaidOrder, [
                'note' => 'Stale update must be rejected',
            ]);
            $this->fail('A stale unpaid model was allowed to update a paid order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame(PaymentStatus::PAID, $paidOrder->fresh()->payment_status);
        $this->assertNull($paidOrder->fresh()->note);

        $completedOrder = $this->makeOrder($customer, PaymentMethod::CASH);
        $staleCompletedOrder = $completedOrder->fresh();
        $completedOrder->update(['status' => OrderStatus::COMPLETED]);

        try {
            app(OrderService::class)->updateOrder($staleCompletedOrder, [
                'note' => 'Stale update must be rejected',
            ]);
            $this->fail('A stale pending model was allowed to update a completed order.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('order', $exception->errors());
        }

        $this->assertSame(OrderStatus::COMPLETED, $completedOrder->fresh()->status);
        $this->assertNull($completedOrder->fresh()->note);
    }

    public function test_order_requests_reject_malformed_options_as_validation_errors(): void
    {
        $payload = [
            'address_id' => 1,
            'items' => [[
                'design_id' => 1,
                'quantity' => 1,
                'options' => 'not-an-array',
            ]],
        ];

        foreach (['not-an-array', [[1]]] as $invalidOptions) {
            $payload['items'][0]['options'] = $invalidOptions;

            $storeValidator = Validator::make($payload, (new StoreOrderRequest())->rules());
            $this->assertTrue($storeValidator->fails());
            $this->assertTrue($storeValidator->errors()->has('items.0.options'));

            $updateValidator = Validator::make($payload, (new UpdateOrderRequest())->rules());
            $this->assertTrue($updateValidator->fails());
            $this->assertTrue($updateValidator->errors()->has('items.0.options'));
        }
    }

    public function test_order_item_size_is_taken_from_the_saved_design_not_the_client_payload(): void
    {
        $buyer = $this->makeCustomer('order-size-buyer');
        $seller = $this->makeCustomer('order-size-seller');
        $address = $this->makeAddress($buyer);

        $designSize = Size::create([
            'name' => ['en' => 'Design Medium'],
            'code' => 'DM-' . Str::upper(Str::random(6)),
        ]);
        $untrustedSize = Size::create([
            'name' => ['en' => 'Unrequested Large'],
            'code' => 'UL-' . Str::upper(Str::random(6)),
        ]);

        $design = Design::create([
            'customer_id' => $seller->id,
            'size_id' => $designSize->id,
            'name' => ['en' => 'Saved Size Kandura'],
            'description' => ['en' => 'Size integrity test'],
            'total_price' => 100,
            'is_active' => true,
            'is_public' => true,
        ]);

        $result = app(OrderService::class)->handleOrderCreation([
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::CASH->value,
            'items' => [[
                'design_id' => $design->id,
                'quantity' => 1,
                // Simulate a client attempting to substitute the saved design size.
                'size_id' => $untrustedSize->id,
                'options' => [],
            ]],
        ], $buyer);

        $item = $result['order']->items()->firstOrFail();

        $this->assertSame((int) $designSize->id, (int) $item->size_id);
        $this->assertNotSame((int) $untrustedSize->id, (int) $item->size_id);
    }


    public function test_order_total_includes_active_design_option_price_adjustments_per_quantity(): void
    {
        $buyer = $this->makeCustomer('order-pricing-buyer');
        $seller = $this->makeCustomer('order-pricing-seller');
        $address = $this->makeAddress($buyer);

        $size = Size::create([
            'name' => ['en' => 'Medium'],
            'code' => 'M-' . Str::upper(Str::random(6)),
        ]);

        $design = Design::create([
            'customer_id' => $seller->id,
            'size_id' => $size->id,
            'name' => ['en' => 'Pricing Test Kandura'],
            'description' => ['en' => 'Pricing test'],
            'total_price' => 100,
            'is_active' => true,
            'is_public' => true,
        ]);

        $option = DesignOption::create([
            'name' => ['en' => 'Premium Cuff'],
            'type' => DesignOptionType::BUTTON,
            'price_adjustment' => 12.50,
            'is_active' => true,
        ]);

        $design->options()->attach($option->id);

        $result = app(OrderService::class)->handleOrderCreation([
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::CASH->value,
            'items' => [[
                'design_id' => $design->id,
                'quantity' => 2,
                'options' => [$option->id],
            ]],
        ], $buyer);

        $order = $result['order'];
        $item = $order->items()->firstOrFail();

        $this->assertSame(112.5, (float) $item->unit_price);
        $this->assertSame(225.0, (float) $item->subtotal);
        $this->assertSame(225.0, (float) $order->designs_total);
        $this->assertSame(20.0, (float) $order->shipping_cost);
        $this->assertSame(0.0, (float) $order->discount_amount);
        $this->assertSame(33.75, (float) $order->tax);
        $this->assertSame(278.75, (float) $order->grand_total);
        $this->assertSame(
            [$option->id],
            $item->selectedOptions()->pluck('design_options.id')->all()
        );
    }


    public function test_order_tax_is_calculated_on_products_after_coupon_discount_and_excludes_shipping(): void
    {
        $buyer = $this->makeCustomer('order-tax-after-discount-buyer');
        $seller = $this->makeCustomer('order-tax-after-discount-seller');
        $address = $this->makeAddress($buyer);
        $size = Size::create([
            'name' => ['ar' => 'مقاس الضريبة', 'en' => 'Tax Test Size'],
            'code' => 'TAX-' . Str::upper(Str::random(6)),
        ]);
        $design = Design::create([
            'customer_id' => $seller->id,
            'size_id' => $size->id,
            'name' => ['ar' => 'تصميم ضريبي', 'en' => 'Tax Test Design'],
            'description' => ['ar' => 'وصف', 'en' => 'Description'],
            'total_price' => 125,
            'is_active' => true,
            'is_public' => true,
        ]);

        $coupon = Coupon::create([
            'code' => 'TAX' . Str::upper(Str::random(8)),
            'type' => CouponType::PERCENTAGE,
            'value' => 10,
            'limit' => 10,
            'quantity' => 0,
            'max_usage_per_user' => 1,
            'min_purchase' => 0,
            'expires_at' => now()->addDays(2),
            'is_enabled' => true,
        ]);

        $result = app(OrderService::class)->handleOrderCreation([
            'address_id' => $address->id,
            'payment_method' => PaymentMethod::CASH->value,
            'coupon_code' => '  ' . $coupon->code . '  ',
            'items' => [[
                'design_id' => $design->id,
                'quantity' => 1,
                'options' => [],
            ]],
        ], $buyer);

        $order = $result['order']->fresh();

        $this->assertSame(125.0, (float) $order->designs_total);
        $this->assertSame(12.5, (float) $order->discount_amount);
        $this->assertSame(112.5, (float) $order->designs_total - (float) $order->discount_amount);
        $this->assertSame(16.88, (float) $order->tax);
        $this->assertSame(20.0, (float) $order->shipping_cost);
        $this->assertSame(149.38, (float) $order->grand_total);
        $this->assertDatabaseHas('coupon_usages', [
            'coupon_id' => $coupon->id,
            'order_id' => $order->id,
            'discount_amount' => 12.5,
        ]);
    }

    public function test_wallet_rejects_non_positive_and_sub_cent_amounts_without_mutation(): void
    {
        $customer = $this->makeCustomer('wallet-invalid-amounts');
        $wallet = $this->makeWallet($customer, 100);
        $service = app(\App\Services\WalletService::class);

        foreach ([0, -1, 0.004] as $invalidAmount) {
            try {
                $service->deposit($customer, (float) $invalidAmount);
                $this->fail('Wallet deposit accepted a non-positive currency amount.');
            } catch (\InvalidArgumentException) {
                $this->assertSame(100.0, (float) $wallet->fresh()->balance);
            }

            try {
                $service->withdraw($customer, (float) $invalidAmount);
                $this->fail('Wallet withdrawal accepted a non-positive currency amount.');
            } catch (\InvalidArgumentException) {
                $this->assertSame(100.0, (float) $wallet->fresh()->balance);
            }
        }

        $this->assertSame(0, WalletTransaction::where('wallet_id', $wallet->id)->count());
    }

    public function test_wallet_payment_is_atomic_and_idempotent(): void
    {
        $customer = $this->makeCustomer('wallet-owner');
        $wallet = $this->makeWallet($customer, 200);
        $order = $this->makeOrder($customer, PaymentMethod::WALLET, 110.00);
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-WALLET-' . Str::upper(Str::random(8)),
            'total_amount' => $order->grand_total,
            'status' => PaymentStatus::UNPAID,
            'issued_at' => now(),
        ]);

        $this->assertSame(200.0, (float) $wallet->fresh()->balance);
        $this->assertSame(1, Wallet::where('customer_id', $customer->id)->count());
        $this->assertSame(
            $wallet->id,
            Wallet::where('customer_id', $customer->id)->value('id')
        );
        $this->assertSame(110.0, (float) $order->fresh()->grand_total);

        $strategy = app(WalletPaymentStrategy::class);

        try {
            $firstResult = $strategy->pay($order, $customer);
        } catch (\Throwable $exception) {
            $this->fail('Initial wallet payment failed: ' . $exception->getMessage());
        }

        $this->assertSame(90.0, (float) $wallet->fresh()->balance);
        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);
        $this->assertSame(PaymentStatus::PAID->value, $invoice->fresh()->status);
        $this->assertDatabaseHas('wallet_transactions', [
            'wallet_id' => $wallet->id,
            'type' => WalletTransactionType::PAYMENT->value,
            'method' => PaymentMethod::WALLET->value,
            'reference_id' => (string) $order->id,
        ]);

        try {
            $secondResult = $strategy->pay($order->fresh(), $customer);
        } catch (\Throwable $exception) {
            $this->fail('Wallet retry failed: ' . $exception->getMessage());
        }

        $this->assertSame('paid', $firstResult['payment_status']);
        $this->assertSame('paid', $secondResult['payment_status']);
        $this->assertSame(90.0, (float) $wallet->fresh()->balance);
        $this->assertSame(PaymentStatus::PAID, $order->fresh()->payment_status);
        $this->assertSame(
            1,
            WalletTransaction::where('wallet_id', $wallet->id)
                ->where('type', WalletTransactionType::PAYMENT->value)
                ->where('reference_id', (string) $order->id)
                ->count()
        );
    }

    public function test_insufficient_wallet_funds_do_not_mark_the_order_paid_or_create_a_transaction(): void
    {
        $customer = $this->makeCustomer('wallet-insufficient');
        $wallet = $this->makeWallet($customer, 50);
        $order = $this->makeOrder($customer, PaymentMethod::WALLET, 110.00);

        try {
            app(WalletPaymentStrategy::class)->pay($order, $customer);
            $this->fail('Wallet payment succeeded with insufficient funds.');
        } catch (\Exception $exception) {
            $this->assertSame(PaymentStatus::UNPAID, $order->fresh()->payment_status);
        }

        $this->assertSame(50.0, (float) $wallet->fresh()->balance);
        $this->assertSame(0, WalletTransaction::where('wallet_id', $wallet->id)->count());
    }

    public function test_stripe_confirmation_checks_the_order_total_and_is_idempotent(): void
    {
        $customer = $this->makeCustomer('stripe-owner');
        $order = $this->makeOrder($customer, PaymentMethod::CARD, 110.00);
        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-STRIPE-' . Str::upper(Str::random(8)),
            'total_amount' => $order->grand_total,
            'status' => PaymentStatus::UNPAID,
            'issued_at' => now(),
        ]);
        $sessionId = 'cs_test_' . Str::random(20);

        $order->update(['session_id' => $sessionId]);

        $session = (object) [
            'id' => $sessionId,
            'metadata' => (object) [
                'order_id' => (string) $order->id,
                'customer_id' => (string) $customer->id,
                'type' => 'order_payment',
            ],
            'client_reference_id' => (string) $order->id,
            'mode' => 'payment',
            'payment_status' => 'paid',
            'currency' => 'aed',
            'amount_total' => 11000,
            'payment_intent' => 'pi_test_' . Str::random(20),
        ];

        $service = app(StripePaymentConfirmationService::class);
        $confirmed = $service->confirmPaidSession($session);
        $replayed = $service->confirmPaidSession($session);

        $this->assertSame(PaymentStatus::PAID, $confirmed->payment_status);
        $this->assertSame(PaymentStatus::PAID->value, $invoice->fresh()->status);
        $this->assertSame(OrderStatus::PROCESSING, $confirmed->status);
        $this->assertSame(PaymentStatus::PAID, $replayed->payment_status);
        $this->assertSame(1, Order::whereKey($order->id)->where('payment_status', PaymentStatus::PAID->value)->count());
    }

    public function test_stripe_confirmation_rejects_a_mismatched_amount(): void
    {
        $customer = $this->makeCustomer('stripe-mismatch-owner');
        $order = $this->makeOrder($customer, PaymentMethod::CARD, 110.00);
        $sessionId = 'cs_test_' . Str::random(20);

        $order->update(['session_id' => $sessionId]);

        $session = (object) [
            'id' => $sessionId,
            'metadata' => (object) [
                'order_id' => (string) $order->id,
                'customer_id' => (string) $customer->id,
                'type' => 'order_payment',
            ],
            'client_reference_id' => (string) $order->id,
            'mode' => 'payment',
            'payment_status' => 'paid',
            'currency' => 'aed',
            'amount_total' => 10999,
            'payment_intent' => 'pi_test_' . Str::random(20),
        ];

        try {
            app(StripePaymentConfirmationService::class)->confirmPaidSession($session);
            $this->fail('Stripe confirmation accepted an incorrect amount.');
        } catch (RuntimeException $exception) {
            $this->assertSame(PaymentStatus::UNPAID, $order->fresh()->payment_status);
        }
    }

    public function test_resource_permissions_are_assigned_per_action_and_missing_actions_are_not_registered(): void
    {
        $orderIndex = Route::getRoutes()->getByName('orders.index');
        $orderShow = Route::getRoutes()->getByName('orders.show');

        $this->assertNotNull($orderIndex);
        $this->assertNotNull($orderShow);
        $this->assertContains('permission:orders.view_own', $orderIndex->gatherMiddleware());
        $this->assertNotContains('permission:orders.track_own', $orderIndex->gatherMiddleware());
        $this->assertContains('permission:orders.track_own', $orderShow->gatherMiddleware());

        $designCreate = Route::getRoutes()->getByName('admin.designs.create');
        $this->assertNotNull($designCreate);
        $this->assertContains('admin-permission:designs.create', $designCreate->gatherMiddleware());
        $this->assertNull(Route::getRoutes()->getByName('admin.coupons.show'));
        $this->assertNull(Route::getRoutes()->getByName('admin.admins.show'));
    }


    public function test_customer_cannot_access_another_customers_order_through_api_routes(): void
    {
        $owner = $this->makeCustomer('order-api-owner');
        $customer = $this->makeCustomer('order-api-customer');

        $ownedOrder = $this->makeOrder($customer);
        $foreignOrder = $this->makeOrder($owner);

        $this->grantCustomerPermissions($customer, [
            'orders.track_own',
            'orders.reorder_own',
            'orders.cancel_own',
        ]);

        Passport::actingAs($customer, [], 'customer');

        // Confirm the customer permissions and own-record path work first.
        $this->getJson("/api/v1/shop/orders/{$ownedOrder->id}")->assertOk();
        $this->putJson("/api/v1/shop/orders/{$ownedOrder->id}", [
            'note' => 'Updated by owner',
        ])->assertOk();

        $this->getJson("/api/v1/shop/orders/{$foreignOrder->id}")->assertForbidden();
        $this->putJson("/api/v1/shop/orders/{$foreignOrder->id}", [
            'note' => 'Unauthorized update',
        ])->assertForbidden();
        $this->deleteJson("/api/v1/shop/orders/{$foreignOrder->id}")->assertForbidden();

        $this->assertNotNull($foreignOrder->fresh());
        $this->assertNull($foreignOrder->fresh()->note);
        $this->assertSame('Updated by owner', $ownedOrder->fresh()->note);
    }

    public function test_customer_cannot_access_another_customers_address_through_api_routes(): void
    {
        $owner = $this->makeCustomer('address-api-owner');
        $customer = $this->makeCustomer('address-api-customer');

        $ownedAddress = $this->makeAddress($customer);
        $foreignAddress = $this->makeAddress($owner);

        $this->grantCustomerPermissions($customer, [
            'addresses.view_own',
            'addresses.update_own',
            'addresses.delete_own',
        ]);

        Passport::actingAs($customer, [], 'customer');

        // Confirm the customer permissions and own-record path work first.
        $this->getJson("/api/v1/account/addresses/{$ownedAddress->id}")->assertOk();
        $this->putJson("/api/v1/account/addresses/{$ownedAddress->id}", [
            'house_number' => '99B',
        ])->assertSuccessful();

        // The same permissions cannot be used against another customer's address.
        $this->getJson("/api/v1/account/addresses/{$foreignAddress->id}")->assertForbidden();
        $this->putJson("/api/v1/account/addresses/{$foreignAddress->id}", [
            'house_number' => 'ATTACK',
        ])->assertForbidden();
        $this->deleteJson("/api/v1/account/addresses/{$foreignAddress->id}")->assertForbidden();

        $this->assertNotNull($foreignAddress->fresh());
        $this->assertSame('12A', $foreignAddress->fresh()->house_number);
        $this->assertSame('99B', $ownedAddress->fresh()->house_number);
    }

    public function test_archiving_and_restoring_an_order_archives_and_restores_its_invoice(): void
    {
        $customer = $this->makeCustomer('archived-invoice-order');
        $order = $this->makeOrder($customer);

        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-' . Str::upper(Str::random(10)),
            'total_amount' => $order->grand_total,
            'status' => PaymentStatus::UNPAID,
            'issued_at' => now(),
        ]);

        // The order observer archives its invoice with the order.
        $order->delete();

        $this->assertSoftDeleted('orders', ['id' => $order->id]);
        $this->assertSoftDeleted('invoices', ['id' => $invoice->id]);

        $archivedInvoice = Invoice::withTrashed()->findOrFail($invoice->id);
        $this->assertTrue($archivedInvoice->trashed());

        // Restoring the order must restore its archived invoice as well.
        $archivedOrder = Order::withTrashed()->findOrFail($order->id);
        $this->assertNull($archivedOrder->invoice);

        $archivedOrder->restore();

        $this->assertDatabaseHas('orders', [
            'id' => $order->id,
            'deleted_at' => null,
        ]);
        $this->assertDatabaseHas('invoices', [
            'id' => $invoice->id,
            'deleted_at' => null,
        ]);
        $this->assertFalse(Invoice::findOrFail($invoice->id)->trashed());
    }

    public function test_customer_invoice_download_uses_invoice_id_and_its_related_order(): void
    {
        $customer = $this->makeCustomer('invoice-download-owner');
        $this->makeOrder($customer);
        $order = $this->makeOrder($customer);

        $invoice = Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-' . Str::upper(Str::random(10)),
            'total_amount' => $order->grand_total,
            'status' => PaymentStatus::PAID,
            'issued_at' => now(),
        ]);

        // The frontend sends InvoiceResource.id; it must not be treated as Order.id.
        $this->assertNotSame($invoice->id, $order->id);
        $this->grantCustomerPermissions($customer, ['invoices.download_own']);
        Passport::actingAs($customer, [], 'customer');

        $pdf = new class {
            public function download(string $filename)
            {
                return response('pdf-content', 200, [
                    'Content-Type' => 'application/pdf',
                    'X-Invoice-Filename' => $filename,
                ]);
            }
        };

        $service = \Mockery::mock(InvoiceService::class)->makePartial();
        $service->shouldReceive('generatePdf')
            ->once()
            ->with(\Mockery::on(fn ($candidate) => $candidate->is($order)))
            ->andReturn($pdf);
        $this->app->instance(InvoiceService::class, $service);

        $this->get("/api/v1/account/invoices/{$invoice->id}/download")
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf')
            ->assertHeader('X-Invoice-Filename', "invoice-{$invoice->invoice_number}.pdf");
    }

    public function test_public_signed_invoice_download_keeps_the_order_id_contract(): void
    {
        $customer = $this->makeCustomer('public-invoice-download-owner');
        $order = $this->makeOrder($customer);

        Invoice::create([
            'order_id' => $order->id,
            'customer_id' => $customer->id,
            'invoice_number' => 'INV-' . Str::upper(Str::random(10)),
            'total_amount' => $order->grand_total,
            'status' => PaymentStatus::PAID,
            'issued_at' => now(),
        ]);

        $pdf = new class {
            public function download(string $filename)
            {
                return response('pdf-content', 200, [
                    'Content-Type' => 'application/pdf',
                    'X-Invoice-Filename' => $filename,
                ]);
            }
        };

        $service = \Mockery::mock(InvoiceService::class)->makePartial();
        $service->shouldReceive('generatePdf')
            ->once()
            ->with(\Mockery::on(fn ($candidate) => $candidate->is($order)))
            ->andReturn($pdf);
        $this->app->instance(InvoiceService::class, $service);

        $url = \Illuminate\Support\Facades\URL::temporarySignedRoute(
            'invoice.download.api.public',
            now()->addMinutes(5),
            ['order' => $order->id]
        );

        $this->get($url)
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    private function grantCustomerPermissions(Customer $customer, array $permissionNames): void
    {
        $registrar = app(PermissionRegistrar::class);
        $registrar->forgetCachedPermissions();

        foreach ($permissionNames as $permissionName) {
            $permission = Permission::findOrCreate($permissionName, 'customer');
            $customer->givePermissionTo($permission);
        }

        $registrar->forgetCachedPermissions();
    }

    private function makeWallet(Customer $customer, float $balance): Wallet
    {
        $wallet = Wallet::firstOrCreate(
            ['customer_id' => $customer->id],
            ['balance' => $balance]
        );

        $wallet->update(['balance' => $balance]);

        return $wallet;
    }

    public function test_invoice_ready_notification_uses_a_signed_customer_download_route(): void
    {
        $customer = $this->makeCustomer('invoice-ready-notification-link');
        $customer->profile()->create([
            'name' => ['en' => 'Invoice Customer', 'ar' => 'عميل الفاتورة'],
            'is_active' => true,
        ]);
        $order = $this->makeOrder($customer);

        $notification = new \App\Notifications\Customer\InvoiceReadyNotification($order);
        $databasePayload = $notification->toDatabase($customer);
        $whatsappPayload = $notification->toWhatsapp($customer);
        $expectedPath = route('invoice.download.api.public', ['order' => $order->id], false);

        $this->assertSame($expectedPath, parse_url($databasePayload['link'], PHP_URL_PATH));
        $this->assertSame($expectedPath, parse_url($whatsappPayload['link'], PHP_URL_PATH));

        $pdf = new class {
            public function download(string $filename)
            {
                return response('pdf-content', 200, [
                    'Content-Type' => 'application/pdf',
                    'X-Invoice-Filename' => $filename,
                ]);
            }
        };

        $service = \Mockery::mock(InvoiceService::class)->makePartial();
        $service->shouldReceive('generatePdf')
            ->once()
            ->with(\Mockery::on(fn ($candidate) => $candidate->is($order)))
            ->andReturn($pdf);
        $this->app->instance(InvoiceService::class, $service);

        // This is a bearer-style signed customer link: no admin/customer login is required.
        $this->get($databasePayload['link'])
            ->assertOk()
            ->assertHeader('Content-Type', 'application/pdf');
    }

    private function makeCustomer(string $suffix): Customer
    {
        return Customer::create([
            'phone' => '09' . substr(hash('sha256', $suffix . Str::uuid()->toString()), 0, 20),
            'password' => 'test-password',
        ]);
    }

    private function makeOrder(
        Customer $customer,
        PaymentMethod $paymentMethod = PaymentMethod::CASH,
        float $grandTotal = 110.00
    ): Order {
        return Order::create([
            'customer_id' => $customer->id,
            'order_number' => 'TEST-' . Str::upper(Str::random(12)),
            'designs_total' => $grandTotal - 10,
            'shipping_cost' => 10,
            'discount_amount' => 0,
            'grand_total' => $grandTotal,
            'tax' => 0,
            'payment_method' => $paymentMethod,
            'status' => OrderStatus::PENDING,
            'payment_status' => PaymentStatus::UNPAID,
        ]);
    }

    private function makeAddress(Customer $customer): Address
    {
        $now = now();

        $countryId = DB::table('countries')->insertGetId([
            'name' => json_encode(['en' => 'Test Country'], JSON_THROW_ON_ERROR),
            'code' => 'TC',
            'is_default' => false,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $cityId = DB::table('cities')->insertGetId([
            'name' => json_encode(['en' => 'Test City'], JSON_THROW_ON_ERROR),
            'country_id' => $countryId,
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        return Address::create([
            'customer_id' => $customer->id,
            'country_id' => $countryId,
            'city_id' => $cityId,
            'house_number' => '12A',
            'street' => ['en' => 'Test Street'],
            'details' => ['en' => 'Test Details'],
            'is_default' => true,
        ]);
    }
}
