<?php

namespace App\Services\Payment;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Invoice;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class StripePaymentConfirmationService
{
    /**
     * Confirm a Checkout Session only after its identity and financial values
     * have been matched against the persisted order.
     */
    /**
     * Mark a Checkout Session as expired without discarding its identifier.
     * Keeping the identifier makes webhook retries verifiable and auditable.
     */
    public function expireUnpaidSession(object $session): Order
    {
        $sessionId = (string) ($session->id ?? '');
        $metadata = $session->metadata ?? null;
        $orderId = $metadata->order_id ?? null;
        $customerId = $metadata->customer_id ?? null;
        $sessionType = $metadata->type ?? null;

        if (
            $sessionId === ''
            || !$orderId
            || !$customerId
            || $sessionType !== 'order_payment'
            || ($session->mode ?? null) !== 'payment'
        ) {
            throw new RuntimeException('Expired Stripe session metadata is incomplete or invalid.');
        }

        return DB::transaction(function () use ($sessionId, $orderId, $customerId) {
            $order = Order::withTrashed()
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ((int) $order->customer_id !== (int) $customerId) {
                throw new RuntimeException('Expired Stripe session customer does not match the order owner.');
            }

            if (
                $order->payment_method !== PaymentMethod::CARD
                || !is_string($order->session_id)
                || !hash_equals($order->session_id, $sessionId)
            ) {
                throw new RuntimeException('Expired Stripe session does not match the order session.');
            }

            if ($order->payment_status === PaymentStatus::PAID) {
                return $order;
            }

            if ($order->stripe_session_expired_at !== null) {
                return $order;
            }

            if ($order->payment_status !== PaymentStatus::UNPAID) {
                throw new RuntimeException('Only unpaid Stripe sessions can be marked expired.');
            }

            $order->update(['stripe_session_expired_at' => now()]);

            return $order->fresh();
        }, 3);
    }

    public function confirmPaidSession(object $session): Order
    {
        $sessionId = (string) ($session->id ?? '');
        $metadata = $session->metadata ?? null;
        $orderId = $metadata->order_id ?? null;
        $customerId = $metadata->customer_id ?? null;
        $sessionType = $metadata->type ?? null;

        if (
            $sessionId === ''
            || !$orderId
            || !$customerId
            || $sessionType !== 'order_payment'
        ) {
            throw new RuntimeException('Stripe session metadata is incomplete or invalid.');
        }

        if (
            ($session->mode ?? null) !== 'payment'
            || ($session->payment_status ?? null) !== 'paid'
        ) {
            throw new RuntimeException('Stripe session is not a completed paid payment.');
        }

        $currency = strtolower((string) ($session->currency ?? ''));
        $expectedCurrency = strtolower((string) config('shop.currency', 'aed'));

        if ($currency === '' || $currency !== $expectedCurrency) {
            throw new RuntimeException('Stripe session currency does not match the store currency.');
        }

        $amountTotal = $session->amount_total ?? null;

        if (!is_numeric($amountTotal)) {
            throw new RuntimeException('Stripe session total is missing.');
        }

        $paymentIntent = $session->payment_intent ?? null;
        $paymentIntentId = is_string($paymentIntent)
            ? $paymentIntent
            : ($paymentIntent->id ?? null);

        if (!$paymentIntentId) {
            throw new RuntimeException('Stripe payment intent is missing.');
        }

        return DB::transaction(function () use (
            $session,
            $sessionId,
            $orderId,
            $customerId,
            $amountTotal,
            $paymentIntentId
        ) {
            $order = Order::query()
                ->lockForUpdate()
                ->findOrFail($orderId);

            if ((int) $order->customer_id !== (int) $customerId) {
                throw new RuntimeException('Stripe customer does not match the order owner.');
            }

            if ($order->payment_method !== PaymentMethod::CARD) {
                throw new RuntimeException('Stripe session does not belong to a card payment order.');
            }

            if (
                !is_string($order->session_id)
                || !hash_equals($order->session_id, $sessionId)
            ) {
                throw new RuntimeException('Stripe session does not match the order session.');
            }

            if ($order->stripe_session_expired_at !== null) {
                throw new RuntimeException('An expired Stripe session cannot confirm payment.');
            }

            if (
                isset($session->client_reference_id)
                && (string) $session->client_reference_id !== (string) $order->id
            ) {
                throw new RuntimeException('Stripe client reference does not match the order.');
            }

            $expectedAmount = (int) round(((float) $order->grand_total) * 100);

            if ($expectedAmount !== (int) $amountTotal) {
                throw new RuntimeException('Stripe amount does not match the order total.');
            }

            if ($order->payment_status === PaymentStatus::PAID) {
                return $order;
            }

            $eligibleStatuses = [
                OrderStatus::PENDING,
                OrderStatus::CONFIRMED,
            ];

            if (
                $order->payment_status !== PaymentStatus::UNPAID
                || !in_array($order->status, $eligibleStatuses, true)
            ) {
                throw new RuntimeException('Order is not eligible for Stripe payment confirmation.');
            }

            $order->update([
                'payment_status' => PaymentStatus::PAID,
                'status' => OrderStatus::PROCESSING,
                'transaction_id' => $paymentIntentId,
            ]);

            // The invoice is part of the same financial record and must not
            // remain "unpaid" after a verified Stripe payment.
            Invoice::query()
                ->where('order_id', $order->id)
                ->update([
                    'status' => PaymentStatus::PAID->value,
                    'total_amount' => $order->grand_total,
                ]);

            return $order->fresh();
        }, 3);
    }
}
