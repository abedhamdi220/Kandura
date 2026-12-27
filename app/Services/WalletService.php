<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Invoice;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;
use App\Enums\WalletTransactionType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WalletService
{
    public function list(array $filters = [])
    {
        $perPage = $filters['per_page'] ?? $filters['perPage'] ?? 10;

        return Customer::with('wallet')
            ->filter($filters)
            ->latest()
            ->paginate($perPage);
    }

    public function getWalletBalance(Customer $customer): Wallet
    {
        return Wallet::firstOrCreate([
            'customer_id' => $customer->id
        ], [
            'balance' => 0
        ]);
    }

    public function getTransactions(Customer|int $customer, array $filters = []): LengthAwarePaginator
    {
        if (is_int($customer)) {
            $customer = Customer::findOrFail($customer);
        }
        $wallet = $this->getWalletBalance($customer);

        return $wallet->transactions()
            ->filter($filters)
            ->orderBy($filters['sort_by'] ?? 'created_at', $filters['sort_dir'] ?? 'desc')
            ->paginate($filters['per_page'] ?? 15);
    }


    private function getLockedWallet(Customer $customer): Wallet
    {
        $wallet = Wallet::where('customer_id', $customer->id)->lockForUpdate()->first();

        if (!$wallet) {
            $wallet = Wallet::create([
                'customer_id' => $customer->id,
                'balance' => 0
            ]);
            $wallet = Wallet::where('id', $wallet->id)->lockForUpdate()->first();
        }

        return $wallet;
    }

    private function normalizePositiveAmount(float $amount): float
    {
        if (!is_finite($amount)) {
            throw new InvalidArgumentException('Wallet amounts must be finite positive values.');
        }

        $amount = round($amount, 2);

        if ($amount <= 0) {
            throw new InvalidArgumentException('Wallet amounts must be greater than zero.');
        }

        return $amount;
    }

    public function deposit(Customer $customer, float $amount, string $description = null, $referenceType = null, $referenceId = null, $method = 'system')
    {
        $amount = $this->normalizePositiveAmount($amount);

        return DB::transaction(function () use ($customer, $amount, $description, $referenceType, $referenceId, $method) {

            $wallet = $this->getLockedWallet($customer);

            $meta = [
                'description' => $description,
                'reference_type' => $referenceType
            ];

            $wallet->deposit($amount, $meta, $referenceId, $method);

            return $wallet;
        });
    }

    public function withdraw(Customer $customer, float $amount, string $description = null, $referenceType = null, $referenceId = null, $method = 'system')
    {
        $amount = $this->normalizePositiveAmount($amount);

        return DB::transaction(function () use ($customer, $amount, $description, $referenceType, $referenceId, $method) {

            $wallet = $this->getLockedWallet($customer);
            $meta = [
                'description' => $description,
                'reference_type' => $referenceType
            ];

            $wallet->withdraw($amount, WalletTransactionType::WITHDRAW, $meta, $referenceId, $method);

            return $wallet;
        });
    }

    public function payOrder(Customer $customer, Order $order): bool
    {
        return DB::transaction(function () use ($customer, $order) {
            $wallet = $this->getLockedWallet($customer);

            $lockedOrder = Order::query()
                ->lockForUpdate()
                ->findOrFail($order->id);

            if ((int) $lockedOrder->customer_id !== (int) $customer->id) {
                throw ValidationException::withMessages(['order' => ['The order does not belong to this customer.']]);
            }

            if ($lockedOrder->payment_method !== PaymentMethod::WALLET) {
                throw ValidationException::withMessages(['payment_method' => ['The order is not configured for wallet payment.']]);
            }

            $existingPayment = $wallet->transactions()
                ->where('type', WalletTransactionType::PAYMENT->value)
                ->where('method', PaymentMethod::WALLET->value)
                ->where('reference_id', (string) $lockedOrder->id)
                ->exists();

            if ($lockedOrder->payment_status === PaymentStatus::PAID) {
                // A paid order must never be charged again, even if an old or
                // manually-adjusted record has no matching wallet transaction.
                return true;
            }

            if (
                $lockedOrder->payment_status !== PaymentStatus::UNPAID
                || !in_array($lockedOrder->status, [
                    OrderStatus::PENDING,
                    OrderStatus::CONFIRMED,
                ], true)
                || $existingPayment
            ) {
                throw ValidationException::withMessages(['order' => ['The order is not eligible for wallet payment.']]);
            }

            $wallet->withdraw(
                (float) $lockedOrder->grand_total,
                WalletTransactionType::PAYMENT,
                ['description' => "Payment for Order #{$lockedOrder->id}"],
                $lockedOrder->id,
                PaymentMethod::WALLET->value
            );

            $lockedOrder->update([
                'payment_status' => PaymentStatus::PAID,
                'status' => OrderStatus::PROCESSING,
            ]);

            // Keep the customer's invoice in sync with the payment state.
            // The invoice may not exist yet if OrderCreated is still waiting
            // for the outer order transaction to commit.
            Invoice::query()
                ->where('order_id', $lockedOrder->id)
                ->update([
                    'status' => PaymentStatus::PAID->value,
                    'total_amount' => $lockedOrder->grand_total,
                ]);

            return true;
        }, 3);
    }
}
