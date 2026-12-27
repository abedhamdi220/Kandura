<?php

namespace App\Http\Requests\Coupon;

use App\Enums\CouponType;
use Illuminate\Validation\Rules\Enum;
use Illuminate\Foundation\Http\FormRequest;

class StoreCouponRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
         return [
            'code' => ['required', 'string', 'max:64', 'unique:coupons,code'],
            'type' => ['required', new Enum(CouponType::class)],
            'min_purchase' => ['nullable', 'numeric', 'min:0'],
            'value' => [
                'required',
                'numeric',
                'min:0',
                function ($attribute, $value, $fail) {
                    if ($this->type === 'percentage' && $value > 100) {
                        $fail('The percentage value cannot exceed 100.');
                    }
                },
            ],
            'limit' => ['nullable', 'integer', 'min:1'],
            'max_usage_per_user' => ['nullable', 'integer', 'min:1'],
            'expires_at' => ['nullable', 'date', 'after:today'],
            'is_enabled' => ['boolean'],
        ];
    }

    protected function prepareForValidation()
    {
        $values = [
            'is_enabled' => $this->boolean('is_enabled'),
        ];

        if ($this->exists('min_purchase') && $this->input('min_purchase') === null) {
            $values['min_purchase'] = 0;
        }

        $this->merge($values);
    }
}
