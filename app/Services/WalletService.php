<?php

namespace App\Services;

use App\Models\Wallet;
use App\Models\Customer;
use App\Models\Order;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Support\Facades\DB;
use App\Enums\WalletTransactionType;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use RuntimeException;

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

    public function deposit(Customer $customer, float $amount, string $description = null, $referenceType = null, $referenceId = null, $method = 'system')
    {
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
                throw new RuntimeException('The order does not belong to this customer.');
            }

            if ($lockedOrder->payment_method !== PaymentMethod::WALLET) {
                throw new RuntimeException('The order is not configured for wallet payment.');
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
                throw new RuntimeException('The order is not eligible for wallet payment.');
            }

            $amount = (float) $lockedOrder->grand_total;

            if (round((float) $wallet->balance, 2) < round($amount, 2)) {
                throw new RuntimeException(sprintf(
                    'Wallet balance check failed for wallet %d/customer %d: available %.2f, required %.2f.',
                    $wallet->id,
                    $customer->id,
                    (float) $wallet->balance,
                    $amount
                ));
            }

            $wallet->withdraw(
                $amount,
                WalletTransactionType::PAYMENT,
                ['description' => "Payment for Order #{$lockedOrder->id}"],
                $lockedOrder->id,
                PaymentMethod::WALLET->value
            );

            $lockedOrder->update([
                'payment_status' => PaymentStatus::PAID,
                'status' => OrderStatus::PROCESSING,
            ]);

            return true;
        }, 3);
    }
}
