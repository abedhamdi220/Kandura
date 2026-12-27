<?php

namespace App\Http\Requests\Design;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        foreach (['options', 'images', 'measurements'] as $field) {
            if ($this->input($field) === 'null' || $this->input($field) === 'undefined') {
                $this->merge([$field => null]);
            }
        }

        $options = $this->input('options');
        if (is_array($options)) {
            $this->merge([
                'options' => array_map(
                    static fn ($option) => is_array($option) ? ($option['id'] ?? null) : $option,
                    $options
                ),
            ]);
        }

        if ($this->has('is_public')) {
            $this->merge(['is_public' => $this->boolean('is_public')]);
        }
    }

    public function rules(): array
    {
        $supportedLocales = config('app.supported_locales', ['ar', 'en']);

        $rules = [
            'name' => ['required', 'array'],
            'description' => ['nullable', 'array'],
            'size_id' => [
                'nullable',
                'required_without:measurements',
                'integer',
                'exists:sizes,id',
            ],
            'measurements' => [
                'nullable',
                'required_without:size_id',
                'array:length,chest,shoulder,sleeve,neck',
            ],
            'measurements.length' => ['required_with:measurements', 'numeric', 'min:1', 'max:500'],
            'measurements.chest' => ['required_with:measurements', 'numeric', 'min:1', 'max:500'],
            'measurements.shoulder' => ['required_with:measurements', 'numeric', 'min:1', 'max:500'],
            'measurements.sleeve' => ['required_with:measurements', 'numeric', 'min:1', 'max:500'],
            'measurements.neck' => ['required_with:measurements', 'numeric', 'min:1', 'max:500'],
            'total_price' => ['sometimes', 'numeric', 'min:0'], // Accepted for older clients; the service ignores this client-supplied amount.
            'is_public' => ['sometimes', 'boolean'],
            'options' => ['nullable', 'array'],
            'options.*' => [
                'integer',
                Rule::exists('design_options', 'id')->where('is_active', true),
            ],
            'images' => ['nullable', 'array'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5000'],
        ];

        foreach ($supportedLocales as $locale) {
            $rules['name.' . $locale] = ['required', 'string', 'max:255'];
            $rules['description.' . $locale] = ['nullable', 'string', 'max:1000'];
        }

        return $rules;
    }
}
