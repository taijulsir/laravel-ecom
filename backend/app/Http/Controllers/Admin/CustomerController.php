<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CustomerStatusRequest;
use App\Http\Requests\Admin\CustomerUpdateRequest;
use App\Http\Requests\Admin\ListRequest;
use App\Http\Resources\CustomerResource;
use App\Models\User;
use App\Support\Audit;
use App\Support\CatalogCache;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\DB;

class CustomerController extends Controller
{
    public function index(ListRequest $request): AnonymousResourceCollection
    {
        $query = User::query()->whereDoesntHave('roles')->withCount('orders')->latest()->latest('id');

        if ($request->filled('q')) {
            $pattern = '%'.addcslashes($request->validated('q'), '\\%_').'%';
            $query->whereAny(['name', 'email'], 'like', $pattern);
        }

        return CustomerResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function show(User $user): CustomerResource
    {
        $this->ensureCustomer($user);

        $user->loadCount('orders');
        $user->load(['orders' => fn ($query) => $query->withCount('items')->latest()->latest('id')->limit(10)]);

        return new CustomerResource($user);
    }

    public function update(CustomerUpdateRequest $request, User $user): CustomerResource
    {
        $this->ensureCustomer($user);

        DB::transaction(function () use ($request, $user) {
            $user->fill($request->validated());
            $this->saveAndAudit($user, 'customer.updated');
        });

        return $this->show($user);
    }

    public function status(CustomerStatusRequest $request, User $user): CustomerResource
    {
        $this->ensureCustomer($user);

        DB::transaction(function () use ($request, $user) {
            $user->is_active = $request->boolean('is_active');
            $this->saveAndAudit($user, 'customer.status_updated');
        });

        return $this->show($user);
    }

    private function saveAndAudit(User $user, string $action): void
    {
        $changes = $user->getDirty();
        $user->save();

        if (count($changes) > 0) {
            Audit::record($action, $user, $changes);
            CatalogCache::invalidateDashboard();
        }
    }

    private function ensureCustomer(User $user): void
    {
        abort_if($user->roles()->exists(), 404);
    }
}
