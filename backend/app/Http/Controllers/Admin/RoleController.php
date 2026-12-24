<?php

namespace App\Http\Controllers\Admin;

use App\Enums\Permission;
use App\Enums\Role as SystemRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\RoleRequest;
use App\Http\Resources\RoleResource;
use App\Models\User;
use App\Support\Audit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function permissions(): JsonResponse
    {
        return response()->json(['data' => array_column(Permission::cases(), 'value')]);
    }

    public function index(): AnonymousResourceCollection
    {
        $roles = Role::query()->where('guard_name', 'web')->with('permissions')->orderBy('id')->get();

        foreach ($roles as $role) {
            $role->setAttribute('users_count', $this->countUsers($role));
        }

        return RoleResource::collection($roles);
    }

    public function store(RoleRequest $request): JsonResponse
    {
        $permissions = $request->validated('permissions');
        $this->ensureHolds($request->user(), $permissions);

        $role = DB::transaction(function () use ($request, $permissions) {
            $role = new Role(['name' => $request->validated('name'), 'guard_name' => 'web']);
            $role->save();
            $role->syncPermissions($permissions);

            Audit::record('role.created', $role, ['from' => [], 'to' => $this->snapshot($role)]);

            return $role;
        });

        // Clear again after commit, so a concurrent request cannot keep the old permissions cached.
        $this->forgetPermissionCache();

        $role->setAttribute('users_count', 0);

        return (new RoleResource($role))->response()->setStatusCode(201);
    }

    public function update(RoleRequest $request, Role $role): RoleResource
    {
        $role = DB::transaction(function () use ($request, $role) {
            $role = Role::query()->lockForUpdate()->findOrFail($role->getKey());
            $this->ensureEditable($request->user(), $role);
            $before = $this->snapshot($role);

            if ($request->has('name') && $request->validated('name') !== $role->name) {
                abort_if($this->isSystemRole($role), 403, 'System roles cannot be renamed.');
                $role->update(['name' => $request->validated('name')]);
            }

            if ($request->has('permissions')) {
                $this->ensureHolds($request->user(), $request->validated('permissions'));
                $role->syncPermissions($request->validated('permissions'));
            }

            Audit::record('role.updated', $role, ['from' => $before, 'to' => $this->snapshot($role)]);

            return $role;
        });

        $this->forgetPermissionCache();

        $role->setAttribute('users_count', $this->countUsers($role));

        return new RoleResource($role);
    }

    public function destroy(Request $request, Role $role): Response
    {
        DB::transaction(function () use ($request, $role) {
            $role = Role::query()->lockForUpdate()->findOrFail($role->getKey());

            abort_if($this->isSystemRole($role), 403, 'System roles cannot be deleted.');
            $this->ensureEditable($request->user(), $role);

            Audit::record('role.deleted', $role, $this->snapshot($role));
            $role->delete();
        });

        $this->forgetPermissionCache();

        return response()->noContent();
    }

    private function forgetPermissionCache(): void
    {
        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    private function ensureEditable(User $actor, Role $role): void
    {
        abort_if($role->name === SystemRole::SuperAdmin->value, 403, 'The Super Admin role cannot be changed.');
        abort_if($actor->hasRole($role), 403, 'You cannot change a role you hold.');

        $this->ensureHolds($actor, $role->permissions->pluck('name')->all());
    }

    // Nobody may hand out or take away a permission they do not have themselves.
    private function ensureHolds(User $actor, array $permissions): void
    {
        abort_unless($actor->hasAllPermissions($permissions), 403, 'You can only manage permissions that you hold.');
    }

    private function isSystemRole(Role $role): bool
    {
        return SystemRole::tryFrom($role->name) !== null;
    }

    private function snapshot(Role $role): array
    {
        $role->load('permissions');

        return ['name' => $role->name, 'permissions' => $role->permissions->pluck('name')->all()];
    }

    private function countUsers(Role $role): int
    {
        // Role::users() resolves the wrong guard under Sanctum, so the pivot table is counted directly.
        return DB::table(config('permission.table_names.model_has_roles'))->where('role_id', $role->getKey())->count();
    }
}
