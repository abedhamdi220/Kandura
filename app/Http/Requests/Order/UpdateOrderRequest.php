<?php

namespace App\Http\Requests\Order;

use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateOrderRequest extends FormRequest
{
    public function authorize(): bool
    {
        $order = $this->route('order');
        return $this->user()->can('update', $order);
    }

    public function rules(): array
    {
        return [
            'address_id'        => [
                'sometimes',
                'nullable',
                Rule::exists('addresses', 'id')
                    ->where('customer_id', $this->user('customer')?->getAuthIdentifier()),
            ],
            'note'              => ['nullable', 'string', 'max:1000'],
            'items'             => ['nullable', 'array', 'min:1'],
            'items.*.design_id' => [
                'required_with:items',
                Rule::exists('designs', 'id')->where('is_active', true),
            ],
            'items.*.quantity'  => ['required_with:items', 'integer', 'min:1'],
            'items.*.size_id'   => ['nullable', 'exists:sizes,id'],
            'items.*.options'   => [
                'bail',
                'nullable',
                'array',
                function ($attribute, $value, $fail) {
                    // Do not run a whereIn query against malformed or nested input.
                    if (!is_array($value)) {
                        return;
                    }

                    $optionIds = [];
                    foreach ($value as $optionId) {
                        if (!is_int($optionId) && !(is_string($optionId) && ctype_digit($optionId))) {
                            $fail(__('The selected options are not available for this design.'));
                            return;
                        }

                        $optionIds[] = (int) $optionId;
                    }

                    if ($optionIds === []) {
                        return;
                    }

                    $index = explode('.', $attribute)[1];
                    $designId = $this->input("items.{$index}.design_id");

                    if (!$designId) {
                        return;
                    }

                    $uniqueOptionIds = array_values(array_unique($optionIds));
                    $validCount = DB::table('design_design_option')
                        ->join('design_options', 'design_options.id', '=', 'design_design_option.design_option_id')
                        ->where('design_design_option.design_id', $designId)
                        ->where('design_options.is_active', true)
                        ->whereIn('design_design_option.design_option_id', $uniqueOptionIds)
                        ->count();

                    if ($validCount !== count($uniqueOptionIds)) {
                        $fail(__('The selected options are not available for this design.'));
                    }
                },
            ],
'items.*.options.*' => ['bail', 'integer', Rule::exists('design_options', 'id')->where('is_active', true)],
                    ];
    }
}
