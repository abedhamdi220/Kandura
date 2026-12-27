<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Validation\ValidationException;

class CouponService
{
    public function list(array $filters = [])
    {
        $perPage = $filters['per_page'] ?? $filters['perPage'] ?? 10;

        return Coupon::filter($filters)
            ->latest()
            ->paginate($perPage);
    }
    public function validate(?string $code, Customer $customer)
    {
        if (empty($code)) {
            return null;
        }

        $coupon = Coupon::where('code', $code)
            ->lockForUpdate()
            ->first();

        if (!$coupon) {
            throw ValidationException::withMessages([
                'coupon_code' => __('messages.Invalid coupon code'),
            ]);
        }
        $validationResult = $coupon->isValidFor($customer);

        if ($validationResult !== true) {
            throw ValidationException::withMessages([
                'coupon_code' => __($validationResult),
            ]);
        }

        return $coupon;
    }

    public function apply(
        Coupon $coupon,
        Order $order,
        Customer $customer,
        float $discountableAmount
    ): float {
        $this->ensureMinimumPurchase($coupon, $discountableAmount);
        $discountAmount = $coupon->calculateDiscount($discountableAmount);
        $coupon->increment('quantity');

        CouponUsage::create([
            'coupon_id' => $coupon->id,
            'customer_id' => $customer->id,
            'order_id' => $order->id,
            'discount_amount' => $discountAmount
        ]);

        return $discountAmount;
    }

    public function revertUsage(Order $order): void
    {
        $usages = CouponUsage::where('order_id', $order->id)->get();

        if ($usages->isEmpty()) {
            return;
        }

        foreach ($usages as $usage) {
            Coupon::whereKey($usage->coupon_id)
                ->where('quantity', '>', 0)
                ->decrement('quantity');
        }

        CouponUsage::where('order_id', $order->id)->delete();
    }

    public function calculateOnly(Coupon $coupon, float $amount): float
    {
        $this->ensureMinimumPurchase($coupon, $amount);

        return $coupon->calculateDiscount($amount);
    }

    private function ensureMinimumPurchase(Coupon $coupon, float $amount): void
    {
        if ((float) $coupon->min_purchase > 0 && $amount < (float) $coupon->min_purchase) {
            throw ValidationException::withMessages([
                'coupon_code' => __('messages.coupon_min_purchase_not_met'),
            ]);
        }
    }

    public function updateUsageDiscount(Order $order, float $discountAmount): void
    {
        CouponUsage::where('order_id', $order->id)
            ->update(['discount_amount' => $discountAmount]);
    }


    public function createCoupon(array $data)
    {
        return Coupon::create($data);
    }

    public function updateCoupon(Coupon $coupon, array $data): bool
    {
        return $coupon->update($data);
    }

    public function deleteCoupon(Coupon $coupon): ?bool
    {
        return $coupon->delete();
    }
}
