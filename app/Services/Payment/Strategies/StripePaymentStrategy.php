<?php

namespace App\Services\Payment\Strategies;

use App\Enums\PaymentStatus;
use App\Interfaces\PaymentStrategyInterface;
use App\Models\Customer;
use App\Models\Order;
use RuntimeException;
use Stripe\Checkout\Session;
use Stripe\Stripe;

class StripePaymentStrategy implements PaymentStrategyInterface
{
    public function __construct()
    {
        $secret = config('services.stripe.secret');

        if (!$secret) {
            throw new RuntimeException('Stripe secret is not configured.');
        }

        Stripe::setApiKey($secret);
    }

    public function pay(Order $order, Customer $customer): array
    {
        $session = Session::create([
            'payment_method_types' => ['card'],
            'line_items' => $this->prepareLineItems($order),
            'customer_email' => $customer->email ?? null,
            'mode' => 'payment',
            'client_reference_id' => (string) $order->id,
            'success_url' => route('checkout.success') . '?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => route('checkout.cancel'),
            'metadata' => [
                'order_id' => (string) $order->id,
                'customer_id' => (string) $customer->id,
                'type' => 'order_payment',
            ],
        ]);

        $order->update([
            'session_id' => $session->id,
            'stripe_session_expired_at' => null,
            'payment_status' => PaymentStatus::UNPAID,
        ]);

        return [
            'payment_status' => PaymentStatus::UNPAID->value,
            'action_required' => true,
            'action_type' => 'redirect',
            'redirect_url' => $session->url,
            'message' => 'Redirecting to payment gateway...',
        ];
    }

    private function prepareLineItems(Order $order): array
    {
        $amountInMinorUnits = (int) round(((float) $order->grand_total) * 100);

        if ($amountInMinorUnits <= 0) {
            throw new RuntimeException('Stripe checkout requires a positive order total.');
        }

        $currency = strtolower((string) config('shop.currency', 'aed'));
        $description = sprintf(
            'Designs: %s | Shipping: %s | Discount: %s',
            number_format((float) $order->designs_total, 2, '.', ''),
            number_format((float) $order->shipping_cost, 2, '.', ''),
            number_format((float) $order->discount_amount, 2, '.', '')
        );

        return [[
            'price_data' => [
                'currency' => $currency,
                'unit_amount' => $amountInMinorUnits,
                'product_data' => [
                    'name' => 'Kandura Order #' . $order->id,
                    'description' => $description,
                ],
            ],
            'quantity' => 1,
        ]];
    }
}
