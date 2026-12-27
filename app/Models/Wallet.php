<?php

namespace App\Models;

use App\Enums\WalletTransactionStatus;
use App\Enums\WalletTransactionType;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;
use App\Exceptions\InsufficientWalletBalanceException;
use InvalidArgumentException;

class Wallet extends Model
{
    protected $fillable = ['customer_id', 'balance'];

    protected $casts = [
        'balance' => 'double',

    ];

    public function customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function transactions()
    {
        return $this->hasMany(WalletTransaction::class);
    }

    public function scopeFilter(Builder $query, array $filters)
    {
        return $query->when($filters['min_balance'] ?? null, function ($q, $min) {
            $q->where('balance', '>=', $min);
        })
        ->when($filters['max_balance'] ?? null, function ($q, $max) {
            $q->where('balance', '<=', $max);
        });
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

    public function deposit(float $amount, array $meta = [], $referenceId = null, $method = 'system'): void
    {
        $amount = $this->normalizePositiveAmount($amount);
        $currentBalance = $this->balance;
        $newBalance = round($currentBalance + $amount, 2);

        $this->balance = $newBalance;
        $this->save();

        $this->transactions()->create([
            'type'         => WalletTransactionType::DEPOSIT->value,
            'amount'       => $amount,
            'method'       => $method,
            'status'       => WalletTransactionStatus::CONFIRMED->value,
            'reference_id' => $referenceId,
            'meta'         => array_merge($meta, ['balance_after' => $this->balance])
        ]);
    }


    public function withdraw(float $amount, WalletTransactionType $type, array $meta = [], $referenceId = null, $method = 'system'): self
    {
        $amount = $this->normalizePositiveAmount($amount);

        if (round($this->balance, 2) < $amount) {
            throw new InsufficientWalletBalanceException(__('messages.insufficient_balance'));
        }

        $currentBalance = $this->balance;
        $newBalance = round($currentBalance - $amount, 2);

        $this->balance = $newBalance;
        $this->save();

        $this->transactions()->create([
            'type'         => $type->value,
            'amount'       => $amount,
            'method'       => $method,
            'status'       => WalletTransactionStatus::CONFIRMED->value,
            'reference_id' => $referenceId,
            'meta'         => array_merge($meta, ['balance_after' => $this->balance])
        ]);

        return $this;
    }
}
