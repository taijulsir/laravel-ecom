<?php

namespace App\Http\Requests\Shop;

use Illuminate\Foundation\Http\FormRequest;

class AddCartItemRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example 1 */
            'product_id' => ['required', 'integer', 'exists:products,id'],
            /** @example 1 */
            'quantity' => ['required', 'integer', 'min:1', 'max:'.config('shop.max_cart_quantity')],
        ];
    }
}
