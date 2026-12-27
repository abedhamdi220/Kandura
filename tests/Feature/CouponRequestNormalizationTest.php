<?php

namespace Tests\Feature;

use App\Http\Requests\Coupon\StoreCouponRequest;
use App\Http\Requests\Coupon\UpdateCouponRequest;
use Tests\TestCase;

class CouponRequestNormalizationTest extends TestCase
{
    public function test_store_coupon_request_preserves_explicit_disabled_state(): void
    {
        $this->assertNormalizedBoolean(StoreCouponRequest::class);
    }

    public function test_update_coupon_request_preserves_explicit_disabled_state(): void
    {
        $this->assertNormalizedBoolean(UpdateCouponRequest::class);
    }

    private function assertNormalizedBoolean(string $requestClass): void
    {
        $cases = [
            [['is_enabled' => '0'], false],
            [['is_enabled' => 0], false],
            [['is_enabled' => false], false],
            [['is_enabled' => '1'], true],
            [['is_enabled' => 1], true],
            [[], false],
        ];

        foreach ($cases as [$input, $expected]) {
            $request = $requestClass::create('/admin/coupons', 'POST', $input);
            $method = new \ReflectionMethod($request, 'prepareForValidation');
            $method->invoke($request);

            $this->assertSame(
                $expected,
                $request->input('is_enabled'),
                $requestClass . ' normalized ' . json_encode($input) . ' incorrectly.'
            );
        }
    }
}
