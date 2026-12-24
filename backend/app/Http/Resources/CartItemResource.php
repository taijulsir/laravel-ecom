<?php

namespace App\Http\Resources;

use App\Models\CartItem;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin CartItem */
class CartItemResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'product_id' => (int) $this->product_id,
            'quantity' => (int) $this->quantity,
            'unit_price_cents' => (int) $this->product->price_cents,
            'line_total_cents' => (int) $this->product->price_cents * $this->quantity,
            'available' => (bool) ($this->product->isPurchasable() && $this->product->stock >= $this->quantity),
            'product' => [
                'name' => (string) $this->product->name,
                'slug' => (string) $this->product->slug,
                'sku' => (string) $this->product->sku,
                'stock' => (int) $this->product->stock,
                'image_url' => $this->product->images->first()?->url(),
            ],
        ];
    }
}
