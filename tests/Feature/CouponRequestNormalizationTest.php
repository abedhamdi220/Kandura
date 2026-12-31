<?php

namespace Tests\Feature;

use App\Enums\CouponType;
use App\Models\Coupon;
use Illuminate\Support\ViewErrorBag;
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

    public function test_percentage_coupon_edit_form_keeps_percentage_type_selected(): void
    {
        $this->withoutVite();

        $coupon = new Coupon([
            'code' => 'SAVE10',
            'type' => CouponType::PERCENTAGE,
            'value' => 10,
            'limit' => 20,
            'quantity' => 0,
            'is_enabled' => true,
        ]);
        $coupon->id = 123;

        $html = view('admin.apps.coupons.edit', [
            'coupon' => $coupon,
            'catName' => 'app',
            'submenu' => 'cupon',
            'title' => 'Coupon Edit',
            'breadcrumbs' => ['Apps', 'Coupon', 'Edit'],
            'scrollspy' => 0,
            'simplePage' => 1,
            'errors' => new ViewErrorBag(),
        ])->render();

        $this->assertStringContainsString('<option value="percentage" selected>', $html);
        $this->assertStringNotContainsString('<option value="fixed" selected>', $html);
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
