<?php

namespace App\Http\Requests\Admin;

use App\Enums\Permission;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class RoleRequest extends FormRequest
{
    public function rules(): array
    {
        $role = $this->route('role');

        return [
            /** @example Merchandiser */
            'name' => [$role ? 'sometimes' : 'required', 'required', 'string', 'max:100', Rule::unique('roles', 'name')->ignore($role)],
            'permissions' => [$role ? 'sometimes' : 'present', 'array'],
            'permissions.*' => ['string', 'distinct', Rule::enum(Permission::class)],
        ];
    }
}
