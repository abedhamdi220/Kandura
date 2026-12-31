<?php
namespace App\Http\Requests\Design;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateShowcaseDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        $admin = $this->user('admin');

        return (bool) ($admin && ($admin->is_super_admin || $admin->can('designs.update')));
    }

    public function rules(): array
    {
        $design = $this->route('design');
        $rules = [
            'slug' => ['sometimes', 'required', 'string', 'alpha_dash', 'max:140', Rule::unique('designs', 'slug')->ignore($design?->id)],
            'sku' => ['sometimes', 'required', 'string', 'alpha_dash', 'max:80', Rule::unique('designs', 'sku')->ignore($design?->id)],
            'name' => ['sometimes', 'required', 'array'],
            'title' => ['sometimes', 'required', 'array'],
            'subtitle' => ['sometimes', 'nullable', 'array'],
            'eyebrow' => ['sometimes', 'nullable', 'array'],
            'description' => ['sometimes', 'required', 'array'],
            'badge' => ['sometimes', 'nullable', 'array'],
            'meta_title' => ['sometimes', 'nullable', 'array'],
            'meta_description' => ['sometimes', 'nullable', 'array'],
            'collection' => ['sometimes', 'nullable', 'string', 'max:80'],
            'total_price' => ['sometimes', 'required', 'numeric', 'min:0', 'max:100000'],
            'size_id' => ['sometimes', 'nullable', 'integer', 'exists:sizes,id'],
            'sort_order' => ['sometimes', 'integer', 'min:0', 'max:100000'],
            'is_active' => ['sometimes', 'boolean'],
            'is_public' => ['sometimes', 'boolean'],
            'options' => ['sometimes', 'nullable', 'array'],
            'options.*' => ['integer', Rule::exists('design_options', 'id')->where('is_active', true)],
            'images' => ['sometimes', 'nullable', 'array', 'max:8'],
            'images.*' => ['image', 'mimes:jpeg,png,jpg,webp', 'max:5000'],
        ];
        foreach (config('app.supported_locales', ['ar', 'en']) as $locale) {
            foreach (['name', 'title', 'description'] as $field) {
                $rules["{$field}.{$locale}"] = ['sometimes', 'required', 'string', 'max:1500'];
            }
            foreach (['subtitle', 'eyebrow', 'badge', 'meta_title', 'meta_description'] as $field) {
                $rules["{$field}.{$locale}"] = ['sometimes', 'nullable', 'string', 'max:1500'];
            }
        }
        return $rules;
    }
}
