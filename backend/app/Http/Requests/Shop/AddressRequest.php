<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class AddressRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('country'))) {
            $this->merge(['country' => mb_strtoupper($this->input('country'))]);
        }

        $this->mergeIfMissing(['line2' => null, 'state' => null]);
    }

    public function rules(): array
    {
        return [
            /** @example Jane Doe */
            'recipient_name' => ['required', 'string', 'max:255'],
            /** @example +15551234567 */
            'phone' => ['required', 'string', 'max:32'],
            /** @example 1 Main Street */
            'line1' => ['required', 'string', 'max:255'],
            'line2' => ['nullable', 'string', 'max:255'],
            /** @example Springfield */
            'city' => ['required', 'string', 'max:120'],
            'state' => ['nullable', 'string', 'max:120'],
            /** @example 12345 */
            'postal_code' => ['required', 'string', 'max:20'],
            /** @example US */
            'country' => ['required', 'string', 'size:2', 'alpha:ascii'],
            'is_default' => ['sometimes', 'boolean'],
        ];
    }
}
