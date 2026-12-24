<?php

namespace App\Http\Requests\Admin;

use App\Enums\OrderStatus;
use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class OrderStatusRequest extends FormRequest
{
    public function authorize(): bool
    {
        $permission = $this->input('status') === OrderStatus::Cancelled->value
            ? Permission::OrdersCancel
            : Permission::OrdersUpdateStatus;

        return $this->user()->can($permission->value);
    }

    public function rules(): array
    {
        return [
            /** @example confirmed */
            'status' => ['required', Rule::enum(OrderStatus::class)],
        ];
    }
}
