<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example jane@example.com */
            'email' => ['required', 'string', 'email', 'max:255'],
            /** @example secret123 */
            'password' => ['required', 'string', 'max:255'],
        ];
    }
}
