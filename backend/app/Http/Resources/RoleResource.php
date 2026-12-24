<?php

namespace App\Http\Resources;

use App\Enums\Role as SystemRole;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;
use Spatie\Permission\Models\Role;

/** @mixin Role */
class RoleResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => (int) $this->resource->getKey(),
            'name' => $this->name,
            'permissions' => $this->permissions->pluck('name')->values()->all(),
            'users_count' => (int) $this->resource->getAttribute('users_count'),
            'is_system' => SystemRole::tryFrom($this->name) !== null,
        ];
    }
}
