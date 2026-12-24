<?php

namespace App\Http\Requests\Admin;

class AuditLogIndexRequest extends ListRequest
{
    public function rules(): array
    {
        return [
            ...parent::rules(),
            /** @example product.updated */
            'action' => ['nullable', 'string', 'max:80'],
        ];
    }
}
