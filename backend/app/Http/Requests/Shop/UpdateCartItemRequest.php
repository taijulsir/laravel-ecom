<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class UpdateCartItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example 2 */
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.max_cart_quantity')],
        ];
    }
}
