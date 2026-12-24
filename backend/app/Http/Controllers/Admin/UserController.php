<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ListRequest;
use App\Http\Requests\Admin\UserRolesRequest;
use App\Http\Resources\StaffUserResource;
use App\Models\User;
use App\Support\Audit;
use App\Support\CatalogCache;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = User::query()->with('roles')->orderBy('name')->orderBy('id');

        if ($request->filled('q')) {
            $pattern = '%'.addcslashes($request->validated('q'), '\\%_').'%';
            $query->whereAny(['name', 'email'], 'like', $pattern);
        }

        return StaffUserResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function roles(UserRolesRequest $request, User $user): StaffUserResource
    {
        $actor = $request->user();

        abort_if($actor->is($user), 403, 'You cannot change your own roles.');

        $newRoles = array_values($request->validated('roles'));

        DB::transaction(function () use ($actor, $user, $newRoles) {
            User::query()->lockForUpdate()->findOrFail($user->id);

            $currentRoles = $user->roles()->pluck('name')->all();
            $changedRoles = array_merge(array_diff($currentRoles, $newRoles), array_diff($newRoles, $currentRoles));

            // Adding or removing a role needs every permission that role contains.
            $roles = Role::query()->where('guard_name', 'web')->whereIn('name', $changedRoles)->with('permissions')->get();

            foreach ($roles as $role) {
                abort_unless(
                    $actor->hasAllPermissions($role->permissions->pluck('name')->all()),
                    403,
                    'You can only manage permissions that you hold.',
                );
            }

            // Assign models, not names: the package reads ID-shaped strings as role IDs.
            $user->syncRoles(Role::query()->where('guard_name', 'web')->whereIn('name', $newRoles)->get());

            if (count($changedRoles) > 0) {
                Audit::record('user.roles_updated', $user, ['from' => $currentRoles, 'to' => $newRoles]);
                CatalogCache::invalidateDashboard();
            }
        });

        return new StaffUserResource($user->load('roles'));
    }
}
