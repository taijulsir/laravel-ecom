<?php

namespace App\Http\Requests\Catalog;

use App\Support\ProductSearch;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            /** @example headphones */
            'q' => ['nullable', 'string', 'max:100'],
            /** @example electronics */
            'category' => ['nullable', 'string', 'max:140'],
            'min_price_cents' => ['nullable', 'integer', 'min:0', 'max:100000000'],
            'max_price_cents' => ['nullable', 'integer', 'min:0', 'max:100000000', Rule::when($this->filled('min_price_cents'), ['gte:min_price_cents'])],
            'in_stock' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(ProductSearch::SORTS)],
            'page' => ['nullable', 'integer', 'min:1', 'max:10000'],
            'per_page' => ['nullable', 'integer', 'min:1', 'max:48'],
        ];
    }
}
