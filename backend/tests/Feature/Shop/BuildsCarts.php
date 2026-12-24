<?php

namespace Tests\Feature\Shop;

use App\Models\Address;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Str;

trait BuildsCarts
{
    private function shopper(Product $product, int $quantity = 1): array
    {
        $user = User::factory()->create();
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => $quantity]);

        return [$user, Address::factory()->for($user)->create()];
    }

    private function checkoutPayload(Address $address): array
    {
        return ['address_id' => $address->id, 'idempotency_key' => (string) Str::uuid()];
    }
}
