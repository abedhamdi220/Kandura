<?php

namespace App\\Http\\Requests\\Design;

use App\\Enums\\DesignOptionType;
use Illuminate\\Foundation\\Http\\FormRequest;
use Illuminate\\Validation\\Rule;

class UpdateDesignOptionRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $raw = $this->input('value_json');
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                $this->merge(['value' => $decoded]);
            }
        }
    }

    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return (bool) ($admin && ($admin->is_super_admin || $admin->can('design_options.update')));
    }

    public function rules(): array
    {
        $option = $this->route('design_option');
        $rules = [
            'slug' => ['required', 'string', 'alpha_dash', 'max:120', Rule::unique('design_options', 'slug')->ignore($option?->id)],
            'type' => ['required', Rule::in([$option?->type?->value ?? 'color'])],
            'name' => ['required', 'array'],
            'title' => ['required', 'array'],
            'subtitle' => ['nullable', 'array'],
            'description' => ['nullable', 'array'],
            'value' => ['nullable', 'array'],
            'value_json' => ['nullable', 'string', 'json', 'max:5000'],
            'price_adjustment' => ['nullable', 'numeric', 'min:0', 'max:10000'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_featured' => ['sometimes', 'boolean'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:4000'],
        ];

        foreach (config('app.supported_locales', ['ar', 'en']) as $locale) {
            foreach (['name', 'title'] as $field) {
                $rules["{$field}.{$locale}"] = ['required', 'string', 'max:255'];
            }
            foreach (['subtitle', 'description'] as $field) {
                $rules["{$field}.{$locale}"] = ['nullable', 'string', 'max:1500'];
            }
        }

        return $rules;
    }
}
