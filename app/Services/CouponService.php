<?php

namespace App\Services;

use App\Models\Coupon;
use App\Models\CouponUsage;
use App\Models\Customer;
use App\Models\Order;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Facades\DB;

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
        $code = is_string($code) ? trim($code) : $code;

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
        return DB::transaction(function () use ($coupon, $order, $customer, $discountableAmount) {
            // Serialize usage creation with coupon deletion and other redemptions.
            $lockedCoupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($coupon->id);

            $this->ensureMinimumPurchase($lockedCoupon, $discountableAmount);
            $discountAmount = $lockedCoupon->calculateDiscount($discountableAmount);
            $lockedCoupon->increment('quantity');

            CouponUsage::create([
                'coupon_id' => $lockedCoupon->id,
                'customer_id' => $customer->id,
                'order_id' => $order->id,
                'discount_amount' => $discountAmount
            ]);

            return $discountAmount;
        }, 3);
    }

    public function revertUsage(Order $order): void
    {
        DB::transaction(function () use ($order) {
            // Lock coupon rows first and in a stable order. This serializes
            // concurrent reversals for the same coupon before usage rows move.
            $couponIds = CouponUsage::query()
                ->where('order_id', $order->id)
                ->distinct()
                ->orderBy('coupon_id')
                ->pluck('coupon_id');

            if ($couponIds->isEmpty()) {
                return;
            }

            Coupon::query()
                ->whereIn('id', $couponIds)
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            // Re-read usages as a locking read after acquiring coupon locks.
            // A competing request may already have removed them.
            $usages = CouponUsage::query()
                ->where('order_id', $order->id)
                ->lockForUpdate()
                ->get();

            foreach ($usages as $usage) {
                Coupon::whereKey($usage->coupon_id)
                    ->where('quantity', '>', 0)
                    ->decrement('quantity');
            }

            CouponUsage::whereIn('id', $usages->modelKeys())->delete();
        }, 3);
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
        return DB::transaction(function () use ($coupon) {
            // Redemptions are financial history. The lock serializes this check
            // with apply(), so a concurrent checkout cannot slip past deletion.
            $lockedCoupon = Coupon::query()
                ->lockForUpdate()
                ->findOrFail($coupon->id);

            if ($lockedCoupon->usages()->exists()) {
                throw ValidationException::withMessages([
                    'coupon' => [__('A coupon with usage history cannot be deleted. Disable it instead to preserve order discount records.')],
                ]);
            }

            return $lockedCoupon->delete();
        }, 3);
    }
}
