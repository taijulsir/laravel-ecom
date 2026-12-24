<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateProfileRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('email'))) {
            $this->merge(['email' => mb_strtolower($this->input('email'))]);
        }
    }

    public function rules(): array
    {
        return [
            /** @example Jane Doe */
            'name' => ['sometimes', 'required', 'string', 'max:255'],
            /** @example jane@example.com */
            'email' => ['sometimes', 'required', 'string', 'email', 'max:255', Rule::unique('users', 'email')->ignore($this->user())],
            /** @example +15551234567 */
            'phone' => ['sometimes', 'nullable', 'string', 'max:32'],
        ];
    }
}
