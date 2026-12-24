<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductRequest extends FormRequest
{
    public function authorize(): bool
    {
        $user = $this->user();

        if ($this->exists('price_cents') && ! $user->can(Permission::ProductsUpdatePrice->value)) {
            return false;
        }

        if ($this->hasAny(['stock', 'low_stock_threshold']) && ! $user->can(Permission::ProductsUpdateStock->value)) {
            return false;
        }

        if ($this->exists('status') && ! $user->can(Permission::ProductsPublish->value)) {
            return false;
        }

        if ($this->route('product') === null) {
            return $user->can(Permission::ProductsCreate->value);
        }

        $editsDetails = $this->hasAny(['category_id', 'name', 'sku', 'description']);
        $editsGuardedFields = $this->hasAny(['price_cents', 'stock', 'low_stock_threshold', 'status']);

        if ($editsDetails || ! $editsGuardedFields) {
            return $user->can(Permission::ProductsUpdate->value);
        }

        return true;
    }

    public function rules(): array
    {
        $presence = $this->route('product') ? 'sometimes' : 'required';

        return [
            'category_id' => [$presence, 'required', 'integer', Rule::exists('categories', 'id')],
            /** @example Wireless Headphones */
            'name' => [$presence, 'required', 'string', 'max:255'],
            /** @example WH-1000 */
            'sku' => [$presence, 'required', 'string', 'max:64', 'regex:/^[A-Za-z0-9._-]+$/', Rule::unique('products', 'sku')->ignore($this->route('product'))],
            'description' => [$presence, 'required', 'string', 'max:10000'],
            /** @example 4999 */
            'price_cents' => ['sometimes', 'required', 'integer', 'min:0', 'max:100000000'],
            'stock' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'expected_stock' => ['sometimes', 'required', 'integer', 'min:0'],
            'low_stock_threshold' => ['sometimes', 'required', 'integer', 'min:0', 'max:1000000'],
            'status' => ['sometimes', 'required', Rule::enum(ProductStatus::class)],
        ];
    }
}
