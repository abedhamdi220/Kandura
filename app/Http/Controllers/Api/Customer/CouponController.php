<?php

namespace App\Http\Controllers\Api\Customer;

use App\Http\Controllers\Controller;
use App\Http\Requests\Coupon\ValidateCouponRequest;
use App\Services\CouponService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Throwable;

class CouponController extends Controller
{
    public function __construct(protected CouponService $couponService) {}

    public function validate(ValidateCouponRequest $request)
    {
        $data = $request->validated();
        $customer = Auth::guard('customer')->user();

        try {
            $discountAmount = DB::transaction(function () use ($data, $customer) {
                $coupon = $this->couponService->validate($data['coupon_code'], $customer);

                return $this->couponService->calculateOnly(
                    $coupon,
                    (float) $data['total_amount']
                );
            }, 3);

            return api_success([
                'discount_amount' => $discountAmount,
            ], __('messages.coupon_valid'));
        } catch (Throwable $exception) {
            return api_exception_response($exception);
        }
    }
}
