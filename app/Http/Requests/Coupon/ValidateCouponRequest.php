<?php

namespace App\Http\Requests\Coupon;

use Illuminate\Foundation\Http\FormRequest;

class ValidateCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        if (is_string($this->input('coupon_code'))) {
            $this->merge([
                'coupon_code' => trim($this->input('coupon_code')),
            ]);
        }
    }

    public function rules(): array
    {
        return [
            'coupon_code' => ['required', 'string', 'max:64'],
            'total_amount' => ['required', 'numeric', 'min:0.01', 'max:100000000'],
        ];
    }
}
