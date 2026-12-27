<?php

namespace App\Http\Requests\Design;

use Illuminate\Foundation\Http\FormRequest;

class ClonePublicDesignRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'size_id' => ['required', 'integer', 'exists:sizes,id'],
        ];
    }
}
