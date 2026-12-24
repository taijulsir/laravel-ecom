<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
        ];
    }
}
