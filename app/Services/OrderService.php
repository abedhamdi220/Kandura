<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Services\Payment\PaymentFactory;
use App\Events\OrderCreated;
use App\Events\OrderStatusUpdated;
use App\Models\Address;
use App\Models\Coupon;
use App\Models\Design;
use App\Models\Item;
use App\Models\Order;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class OrderService
{
    public function __construct(
        protected PaymentFactory $paymentFactory,
        protected CouponService $couponService
    ) {}

    public function list(array $filters = [])
    {
        return $this->buildListQuery($filters)
            ->sort($filters['sort_by'] ?? null, $filters['sort_dir'] ?? 'desc')
            ->paginate($filters['per_page'] ?? $filters['perPage'] ?? 10);
    }

    public function listForCustomer(array $filters, int $customerId)
    {
        return $this->buildListQuery($filters)
            ->where('customer_id', $customerId)
            ->sort($filters['sort_by'] ?? null, $filters['sort_dir'] ?? 'desc')
            ->paginate($filters['per_page'] ?? $filters['perPage'] ?? 10);
    }

    private function buildListQuery(array $filters)
    {
        return Order::with([
            'items.design',
            'items.size',
            'items.selectedOptions',
            'customer.profile',
            'reviews',
        ])->filter($filters);
    }

    public function handleOrderCreation(array $data, $customer)
    {
        return DB::transaction(function () use ($data, $customer) {
            $coupon = null;

            if (!empty($data['coupon_code'])) {
                $coupon = $this->couponService->validate($data['coupon_code'], $customer);
            }
            $addressBelongsToCustomer = \App\Models\Address::query()
                ->whereKey($data['address_id'])
                ->where('customer_id', $customer->id)
                ->exists();

            if (!$addressBelongsToCustomer) {
                throw ValidationException::withMessages([
                    'address_id' => ['The selected address is invalid.'],
                ]);
            }

            $shippingCost = config('shop.shipping_cost', 20.00);

            $order = Order::create([
                'customer_id'    => $customer->id,
                'address_id'     => $data['address_id'],
                'note'           => $data['note'] ?? null,
                'status'         => OrderStatus::PENDING,
                'payment_method' => $data['payment_method'] ?? PaymentMethod::CASH->value,
                'shipping_cost'  => $shippingCost,
                'designs_total'  => 0,
                'grand_total'    => 0,
                'payment_status' => PaymentStatus::UNPAID,
                'coupon_id'      => $coupon?->id,
            ]);

            $designsTotal = $this->processOrderItems($order, $data['items']);

            $discountAmount = 0;
            if ($coupon) {
                if ($coupon->min_purchase > 0 && $designsTotal < $coupon->min_purchase) {
                    throw ValidationException::withMessages(['coupon_code' => __('messages.coupon_min_purchase_not_met')]);
                }
                $discountAmount = $this->couponService->apply($coupon, $order, $customer, $designsTotal);
            }

            $discountAmount = round(min(max(0, $discountAmount), $designsTotal), 2);
            $taxableAmount = round(max(0, $designsTotal - $discountAmount), 2);
            $taxAmount = round($taxableAmount * (float) config('shop.tax_rate', 0.15), 2);
            $grandTotal = round($taxableAmount + $shippingCost + $taxAmount, 2);

            $order->update([
                'designs_total'   => $designsTotal,
                'tax'             => $taxAmount,
                'grand_total'     => $grandTotal,
                'discount_amount' => $discountAmount,
            ]);

            $paymentMethodEnum = $order->payment_method instanceof PaymentMethod
                ? $order->payment_method->value
                : $order->payment_method;

            $paymentStrategy = $this->paymentFactory->make($paymentMethodEnum);
            $paymentResult = $paymentStrategy->pay($order, $customer);

            // A payment strategy (wallet) may update the persisted order using
            // a separately locked model. Dispatch the event with the committed
            // transaction state, not the stale pre-payment instance.
            $order = $order->fresh();

            event(new OrderCreated($order));

            return [
                'order'   => $order->fresh()->load('items.selectedOptions', 'items.design', 'items.size', 'reviews'),
                'payment' => $paymentResult
            ];
        });
    }

    public function updateOrder(Order $order, array $data): Order
    {
        return DB::transaction(function () use ($order, $data) {
            // The route-bound model may be stale if Stripe or an admin changed
            // the order after authorization. Lock and re-check its current state.
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (
                $lockedOrder->status !== OrderStatus::PENDING
                || $lockedOrder->payment_method !== PaymentMethod::CASH
                || $lockedOrder->payment_status !== PaymentStatus::UNPAID
            ) {
                throw ValidationException::withMessages([
                    'order' => [__('Only pending, unpaid cash orders can be updated.')],
                ]);
            }

            if (!empty($data['address_id'])) {
                $addressBelongsToCustomer = Address::query()
                    ->whereKey($data['address_id'])
                    ->where('customer_id', $lockedOrder->customer_id)
                    ->exists();

                if (!$addressBelongsToCustomer) {
                    throw ValidationException::withMessages([
                        'address_id' => ['The selected address is invalid.'],
                    ]);
                }
            }

            $lockedOrder->fill([
                'address_id' => $data['address_id'] ?? $lockedOrder->address_id,
                'note'       => $data['note'] ?? $lockedOrder->note,
            ]);

            $designsTotal = $lockedOrder->designs_total;

            if (isset($data['items'])) {
                $lockedOrder->items()->delete();
                $designsTotal = $this->processOrderItems($lockedOrder, $data['items']);
            }

            $discountAmount = 0;
            if ($lockedOrder->coupon_id) {
                $coupon = Coupon::find($lockedOrder->coupon_id);
                if ($coupon) {
                    $discountAmount = $this->couponService->calculateOnly($coupon, $designsTotal);
                    $this->couponService->updateUsageDiscount($lockedOrder, $discountAmount);
                }
            }

            $lockedOrder->designs_total   = round($designsTotal, 2);
            $lockedOrder->discount_amount = round(min(max(0, $discountAmount), $lockedOrder->designs_total), 2);
            $taxableAmount = round(max(0, $lockedOrder->designs_total - $lockedOrder->discount_amount), 2);
            $lockedOrder->tax = round(
                $taxableAmount * (float) config('shop.tax_rate', 0.15),
                2
            );
            $lockedOrder->grand_total = round(
                $taxableAmount + (float) $lockedOrder->shipping_cost + (float) $lockedOrder->tax,
                2
            );

            // This path is restricted to unpaid orders; the guard above prevents
            // a stale request from lowering a paid order's status or total.
            $lockedOrder->save();

            return $lockedOrder->load('items.selectedOptions', 'items.design', 'items.size', 'reviews');
        }, 3);
    }

    public function updateStatus(Order $order, OrderStatus $status, array $data = []): Order
    {
        $result = DB::transaction(function () use ($order, $status, $data) {
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if (
                $status === OrderStatus::CANCELLED
                && $lockedOrder->payment_status === PaymentStatus::PAID
            ) {
                throw ValidationException::withMessages([
                    'status' => [__('A paid order cannot be cancelled here. Retain its order and payment history.')],
                ]);
            }

            if (
                $lockedOrder->status === OrderStatus::CONFIRMED
                && $status === OrderStatus::PENDING
            ) {
                throw ValidationException::withMessages([
                    'status' => [__('A confirmed order cannot be moved back to pending.')],
                ]);
            }

            if (
                $lockedOrder->status === OrderStatus::PROCESSING
                && !in_array($status, [OrderStatus::PROCESSING, OrderStatus::COMPLETED], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => [__('An order in processing cannot be moved backwards or cancelled.')],
                ]);
            }

            if (
                $lockedOrder->status === OrderStatus::COMPLETED
                && $status !== OrderStatus::COMPLETED
            ) {
                throw ValidationException::withMessages([
                    'status' => [__('A completed order is final and cannot be changed to an earlier status.')],
                ]);
            }

            if (
                $lockedOrder->payment_method === PaymentMethod::CARD
                && $lockedOrder->payment_status === PaymentStatus::UNPAID
                && in_array($status, [OrderStatus::PROCESSING, OrderStatus::COMPLETED], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => [__('An unpaid card order cannot be moved to processing or completed.')],
                ]);
            }

            if (
                $lockedOrder->payment_method === PaymentMethod::CARD
                && $lockedOrder->payment_status === PaymentStatus::UNPAID
                && filled($lockedOrder->session_id)
                && $lockedOrder->stripe_session_expired_at === null
                && !in_array($status, [OrderStatus::PENDING, OrderStatus::CONFIRMED], true)
            ) {
                throw ValidationException::withMessages([
                    'status' => [__('This order has a Stripe Checkout session. Keep it pending or confirmed until the payment is resolved.')],
                ]);
            }

            $statusChanged = $lockedOrder->status !== $status;
            $lockedOrder->status = $status;

            if (array_key_exists('note', $data)) {
                $lockedOrder->note = $data['note'];
            }

            $lockedOrder->save();

            return [
                'order' => $lockedOrder->fresh(),
                'status_changed' => $statusChanged,
            ];
        }, 3);

        // Dispatch only after the status transaction commits, and only for a
        // real transition. Re-saving a completed order must not resend invoices.
        if ($result['status_changed']) {
            OrderStatusUpdated::dispatch($result['order']);
        }

        return $result['order'];
    }

    public function deleteOrder(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // Serialize deletion with Stripe webhook confirmation, which locks
            // the same order row before marking a payment as paid.
            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ($lockedOrder->payment_status === PaymentStatus::PAID) {
                throw ValidationException::withMessages([
                    'order' => [__('A paid order cannot be deleted. Retain its order and payment history.')],
                ]);
            }

            if (
                $lockedOrder->payment_method === PaymentMethod::CARD
                && filled($lockedOrder->session_id)
                && $lockedOrder->stripe_session_expired_at === null
            ) {
                throw ValidationException::withMessages([
                    'order' => [__('This order has a Stripe Checkout session. Resolve the payment session before deleting it.')],
                ]);
            }

            if (!in_array($lockedOrder->status, [
                OrderStatus::PENDING,
                OrderStatus::CANCELLED,
            ], true)) {
                throw ValidationException::withMessages([
                    'order' => [__('Only pending or cancelled orders can be deleted. Retain confirmed and fulfilled order history.')],
                ]);
            }

            $this->couponService->revertUsage($lockedOrder);
            $lockedOrder->delete();
        }, 3);
    }

    private function processOrderItems(Order $order, array $itemsData): float
    {
        $totalPrice = 0.0;
        $designIds = array_unique(array_column($itemsData, 'design_id'));

        $designs = Design::active()
            ->whereIn('id', $designIds)
            ->where(function ($visibilityQuery) use ($order) {
                $visibilityQuery
                    ->where('is_public', true)
                    ->orWhere('customer_id', $order->customer_id);
            })
            ->get()
            ->keyBy('id');

        foreach ($itemsData as $itemData) {
            $design = $designs->get($itemData['design_id']);

            if (!$design) {
                throw ValidationException::withMessages([
                    'items' => [__('The selected design is not available.')],
                ]);
            }

            // Explicit option selections are optional add-ons. Validate that each
            // selected option belongs to this design; an explicit empty array means
            // the customer chose the base design without add-ons.
            $requestedOptionIds = array_values(array_unique($itemData['options'] ?? []));
            $optionsQuery = $design->options()
                ->where('design_options.is_active', true);

            if (array_key_exists('options', $itemData)) {
                if ($requestedOptionIds === []) {
                    $selectedOptions = new \\Illuminate\\Database\\Eloquent\\Collection();
                } else {
                    $selectedOptions = $optionsQuery
                        ->whereIn('design_options.id', $requestedOptionIds)
                        ->get();

                    if ($selectedOptions->count() !== count($requestedOptionIds)) {
                        throw ValidationException::withMessages([
                            'items' => [__('The selected options are not available for this design.')],
                        ]);
                    }
                }
            } else {
                // Backward compatibility: clients that omit "options" retain the
                // previous default of all active options attached to the design.
                $selectedOptions = $optionsQuery->get();
            }

            $optionAdjustment = (float) $selectedOptions->sum('price_adjustment');
            $unitPrice = round((float) $design->total_price + $optionAdjustment, 2);

            if ($unitPrice < 0) {
                throw ValidationException::withMessages([
                    'items' => [__('The calculated item price cannot be negative.')],
                ]);
            }

            $quantity = (int) ($itemData['quantity'] ?? 1);

            if ($quantity < 1) {
                throw ValidationException::withMessages([
                    'items' => [__('Each item quantity must be at least one.')],
                ]);
            }

            $lineSubtotal = round($unitPrice * $quantity, 2);

            $item = Item::create([
                'order_id'   => $order->id,
                'design_id'  => $design->id,
                // A design's persisted size is authoritative; never trust a client-supplied size override.
                'size_id'    => $design->size_id,
                'quantity'   => $quantity,
                'unit_price' => $unitPrice,
                'subtotal'   => $lineSubtotal,
            ]);

            $item->selectedOptions()->sync($selectedOptions->modelKeys());
            $totalPrice += $lineSubtotal;
        }

        return round($totalPrice, 2);
    }
}
