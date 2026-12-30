<?php

namespace App\Http\Requests\Access\Web;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        // Do not query whether an admin email exists before authentication.
        // Auth::attempt returns the same generic failure for unknown emails
        // and incorrect passwords.
        return [
            'email' => ['required', 'string', 'email', 'max:255'],
            'password' => ['required', 'string'],
        ];
    }
}
