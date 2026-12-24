<?php

namespace App\Http\Resources;

use App\Actions\Checkout\PlaceOrder;
use App\Models\CartItem;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @property Collection<int, CartItem> $resource */
class CartResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        $subtotal = 0;

        foreach ($this->resource as $item) {
            $subtotal += $item->product->price_cents * $item->quantity;
        }

        $shipping = PlaceOrder::shippingCents($subtotal);

        return [
            'items' => CartItemResource::collection($this->resource),
            'subtotal_cents' => $subtotal,
            'shipping_cents' => $shipping,
            'total_cents' => $subtotal + $shipping,
            'currency' => (string) config('shop.currency'),
        ];
    }
}
