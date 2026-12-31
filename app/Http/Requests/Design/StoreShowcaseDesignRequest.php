<?php
namespace App\Http\Requests\Design;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreShowcaseDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return (bool) ($admin && ($admin->is_super_admin || $admin->can('designs.create')));
    }

    public function rules(): array
    {
        $rules = [
            'slug' => ['required', 'string', 'alpha_dash', 'max:140', 'unique:designs,slug'],
            'sku' => ['required', 'string', 'alpha_dash', 'max:80', 'unique:designs,sku'],
            'name' => ['required', 'array'],
            'title' => ['required', 'array'],
            'subtitle' => ['nullable', 'array'],
            'eyebrow' => ['nullable', 'array'],
            'description' => ['required', 'array'],
            'badge' => ['nullable', 'array'],
            'meta_title' => ['nullable', 'array'],
            'meta_description' => ['nullable', 'array'],
            'collection' => ['nullable', 'string', 'max:80'],
            'total_price' => ['required', 'numeric', 'min:0', 'max:100000'],
            'size_id' => ['nullable', 'integer', 'exists:sizes,id'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'options' => ['nullable', 'array'],
            'options.*' => ['integer', Rule::exists('design_options', 'id')->where('is_active', true)],
            'images' => ['nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5000'],
        ];
        foreach (config('app.supported_locales', ['ar', 'en']) as $locale) {
            $rules["name.{$locale}"] = ['required', 'string', 'max:255'];
            $rules["title.{$locale}"] = ['required', 'string', 'max:255'];
            $rules["description.{$locale}"] = ['required', 'string', 'max:1500'];
            foreach (['subtitle', 'eyebrow', 'badge', 'meta_title', 'meta_description'] as $field) {
                $rules["{$field}.{$locale}"] = ['nullable', 'string', 'max:1500'];
            }
        }
        return $rules;
    }
}
