<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use App\Support\ProductSearch;
use Illuminate\Validation\Rule;

class ProductIndexRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'category_id' => ['nullable', 'integer'],
            'status' => ['nullable', Rule::enum(ProductStatus::class)],
            'sort' => ['nullable', Rule::in(ProductSearch::SORTS)],
        ];
    }
}
