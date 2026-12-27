<?php

namespace App\Http\Requests\Order;

use App\Enums\PaymentMethod;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class StoreOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'address_id'        => [
                'required',
                Rule::exists('addresses', 'id')
                    ->where('customer_id', $this->user('customer')?->getAuthIdentifier()),
            ],
            'note'              => ['nullable', 'string', 'max:1000'],
            'items'             => ['required', 'array', 'min:1'],
            'items.*.design_id' => [
                'required',
                Rule::exists('designs', 'id')->where('is_active', true),
            ],
            'items.*.quantity'  => ['nullable', 'integer', 'min:1'],
            'items.*.size_id'   => ['nullable', 'exists:sizes,id'],
            'items.*.options'   => [
                'nullable',
                'array',
                function ($attribute, $value, $fail) {
                    $index = explode('.', $attribute)[1];


                    $designId = $this->input("items.{$index}.design_id");

                    if (!$designId) {
                        return;
                    }

                    $validCount = DB::table('design_design_option')
                        ->join('design_options', 'design_options.id', '=', 'design_design_option.design_option_id')
                        ->where('design_design_option.design_id', $designId)
                        ->where('design_options.is_active', true)
                        ->whereIn('design_design_option.design_option_id', $value)
                        ->count();

                    if ($validCount !== count(array_unique($value))) {
                        $fail(__('The selected options are not available for this design.'));
                    }
                }
            ],
            'items.*.options.*' => [Rule::exists('design_options', 'id')->where('is_active', true)],

            'payment_method'    => [
                'nullable',
                Rule::in([
                    PaymentMethod::CASH->value,
                    PaymentMethod::WALLET->value,
                    PaymentMethod::CARD->value,
                ]),
            ],
            'coupon_code'       => ['nullable', 'string', 'exists:coupons,code'],
        ];
    }

    public function messages()
    {
        return [
            'items.*.options.custom' => __('Some selected options do not belong to the chosen design.'),
        ];
    }
}
