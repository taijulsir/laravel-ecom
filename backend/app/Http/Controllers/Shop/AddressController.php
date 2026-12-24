<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;

class AddressController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->orderByDesc('id')->get();

        return AddressResource::collection($addresses);
    }

    public function store(AddressRequest $request): AddressResource
    {
        $address = new Address($request->validated());

        $this->save($request->user(), $address);

        return new AddressResource($address);
    }

    public function update(AddressRequest $request, Address $address): AddressResource
    {
        Gate::authorize('update', $address);

        $address->fill($request->validated());

        $this->save($request->user(), $address);

        return new AddressResource($address);
    }

    public function destroy(Address $address): Response
    {
        Gate::authorize('delete', $address);

        $address->delete();

        return response()->noContent();
    }

    // A user's first address is always the default, and only one address can be the default.
    private function save(User $user, Address $address): void
    {
        DB::transaction(function () use ($user, $address) {
            User::lockForUpdate()->findOrFail($user->id);

            $otherAddresses = $user->addresses()->where('id', '!=', $address->id ?? 0);

            if (! $otherAddresses->exists()) {
                $address->is_default = true;
            } elseif ($address->is_default) {
                $otherAddresses->update(['is_default' => false]);
            }

            $address->user()->associate($user);
            $address->save();
        }, 3);
    }
}
