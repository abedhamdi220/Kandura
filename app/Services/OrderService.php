<?php

namespace App\Services;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Services\Payment\PaymentFactory;
use App\Events\OrderCreated;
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

            $subTotal = round($designsTotal + $shippingCost, 2);
            $discountAmount = round($discountAmount, 2);
            $grandTotal = round(max(0, $subTotal - $discountAmount), 2);

            $order->update([
                'designs_total'   => $designsTotal,
                'grand_total'     => $grandTotal,
                'discount_amount' => $discountAmount,
            ]);

            $paymentMethodEnum = $order->payment_method instanceof PaymentMethod
                ? $order->payment_method->value
                : $order->payment_method;

            $paymentStrategy = $this->paymentFactory->make($paymentMethodEnum);
            $paymentResult = $paymentStrategy->pay($order, $customer);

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
            if (!empty($data['address_id'])) {
                $addressBelongsToCustomer = \App\Models\Address::query()
                    ->whereKey($data['address_id'])
                    ->where('customer_id', $order->customer_id)
                    ->exists();

                if (!$addressBelongsToCustomer) {
                    throw ValidationException::withMessages([
                        'address_id' => ['The selected address is invalid.'],
                    ]);
                }
            }

            $oldGrandTotal = $order->grand_total;

            $order->fill([
                'address_id' => $data['address_id'] ?? $order->address_id,
                'note'       => $data['note'] ?? $order->note,
            ]);

            $designsTotal = $order->designs_total;

            if (isset($data['items'])) {

                $isCash = $order->payment_method === PaymentMethod::CASH;
                $isUnpaid = $order->payment_status === PaymentStatus::UNPAID;

                if (
                    !$isCash
                    || !$isUnpaid
                    || $order->status !== OrderStatus::PENDING
                ) {
                    throw ValidationException::withMessages([
                        'items' => [__('messages.Cannot update order items for paid orders.')],
                    ]);
                }
                $order->items()->delete();
                $designsTotal = $this->processOrderItems($order, $data['items']);
            }

            $discountAmount = 0;
            if ($order->coupon_id) {
                $coupon = Coupon::find($order->coupon_id);
                if ($coupon) {
                    $discountAmount = $this->couponService->calculateOnly($coupon, $designsTotal);
                    $this->couponService->updateUsageDiscount($order, $discountAmount);
                }
            }

            $order->designs_total   = round($designsTotal, 2);
            $order->discount_amount = round($discountAmount, 2);
            $order->grand_total     = round(max(
                0,
                ($order->designs_total + (float) $order->shipping_cost) - $order->discount_amount
            ), 2);

            if ($order->grand_total > $oldGrandTotal && $order->payment_status === PaymentStatus::PAID) {
                $order->payment_status = PaymentStatus::UNPAID;
            }

            $order->save();

            return $order->load('items.selectedOptions', 'items.design', 'items.size', 'reviews');
        });
    }

    public function updateStatus(Order $order, OrderStatus $status, array $data = []): Order
    {
        return DB::transaction(function () use ($order, $status, $data) {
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

            $lockedOrder->status = $status;

            if (array_key_exists('note', $data)) {
                $lockedOrder->note = $data['note'];
            }

            $lockedOrder->save();

            return $lockedOrder->fresh();
        }, 3);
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
            ->get()
            ->keyBy('id');

        foreach ($itemsData as $itemData) {
            $design = $designs->get($itemData['design_id']);

            if (!$design) {
                throw ValidationException::withMessages([
                    'items' => [__('The selected design is not available.')],
                ]);
            }

            $requestedOptionIds = array_values(array_unique($itemData['options'] ?? []));
            $optionsQuery = $design->options()
                ->where('design_options.is_active', true);

            if ($requestedOptionIds !== []) {
                $selectedOptions = $optionsQuery
                    ->whereIn('design_options.id', $requestedOptionIds)
                    ->get();

                if ($selectedOptions->count() !== count($requestedOptionIds)) {
                    throw ValidationException::withMessages([
                        'items' => [__('The selected options are not available for this design.')],
                    ]);
                }
            } else {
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
                'size_id'    => $itemData['size_id'] ?? $design->size_id,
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
