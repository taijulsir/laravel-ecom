<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example 1 */
            'address_id' => ['required', 'integer'],
            /** @example 0b7f9a2e-3c1d-4f5a-9b8e-1a2b3c4d5e6f */
            'idempotency_key' => ['required', 'string', 'uuid'],
            /** @example 2500 */
            'expected_total_cents' => ['nullable', 'integer', 'min:0'],
        ];
    }
}
