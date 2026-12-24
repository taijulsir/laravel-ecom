<?php

namespace App\Actions\Checkout;

use App\Jobs\GenerateInvoice;
use App\Jobs\NotifyLowStock;
use App\Jobs\SendOrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Support\CatalogCache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class PlaceOrder
{
    public static function shippingCents(int $subtotalCents): int
    {
        if ($subtotalCents === 0 || $subtotalCents >= config('shop.free_shipping_threshold_cents')) {
            return 0;
        }

        return config('shop.shipping_cents');
    }

    /**
     * Sending the same idempotency key again returns the order that was already placed.
     */
    public function execute(User $user, int $addressId, string $idempotencyKey, ?int $expectedTotalCents = null): Order
    {
        return DB::transaction(function () use ($user, $addressId, $idempotencyKey, $expectedTotalCents) {
            // Always lock the user first and then the products by id, to avoid deadlocks.
            // The user lock also stops two requests with the same key from both creating an order.
            User::lockForUpdate()->findOrFail($user->id);

            $existingOrder = $user->orders()->where('idempotency_key', $idempotencyKey)->first();

            if ($existingOrder) {
                return $existingOrder;
            }

            $address = $user->addresses()->find($addressId);

            if (! $address) {
                throw ValidationException::withMessages(['address_id' => 'The selected address is invalid.']);
            }

            $cartItems = $user->cartItems()->get();

            if ($cartItems->isEmpty()) {
                throw ValidationException::withMessages(['cart' => 'Your cart is empty.']);
            }

            $quantities = $cartItems->pluck('quantity', 'product_id');

            $products = Product::with('category')
                ->whereIn('id', $quantities->keys())
                ->orderBy('id')
                ->lockForUpdate()
                ->get();

            if ($products->count() !== $quantities->count()) {
                abort(409, 'Your cart changed. Please review it and try again.');
            }

            $lines = [];
            $subtotal = 0;

            foreach ($products as $product) {
                $quantity = $quantities[$product->id];

                if (! $product->isPurchasable()) {
                    abort(409, "{$product->name} is no longer available.");
                }

                if ($product->stock < $quantity) {
                    abort(409, "Insufficient stock for {$product->name}: {$product->stock} left.");
                }

                $lineTotal = $product->price_cents * $quantity;
                $subtotal += $lineTotal;

                $lines[] = [
                    'product_id' => $product->id,
                    'product_name' => $product->name,
                    'sku' => $product->sku,
                    'unit_price_cents' => $product->price_cents,
                    'quantity' => $quantity,
                    'line_total_cents' => $lineTotal,
                ];
            }

            $shipping = self::shippingCents($subtotal);
            $total = $subtotal + $shipping;

            if ($expectedTotalCents !== null && $expectedTotalCents !== $total) {
                abort(409, 'Prices have changed. Please review your cart and try again.');
            }

            $order = $user->orders()->create([
                'number' => 'ORD-'.now()->format('ymd').'-'.Str::upper(Str::random(10)),
                'subtotal_cents' => $subtotal,
                'shipping_cents' => $shipping,
                'total_cents' => $total,
                'shipping_address' => $address->only([
                    'recipient_name', 'phone', 'line1', 'line2', 'city', 'state', 'postal_code', 'country',
                ]),
                'idempotency_key' => $idempotencyKey,
            ]);

            $order->items()->createMany($lines);

            foreach ($products as $product) {
                $product->decrement('stock', $quantities[$product->id]);

                if ($product->stock <= $product->low_stock_threshold && $product->low_stock_notified_at === null) {
                    NotifyLowStock::dispatch($product->id);
                }
            }

            $user->cartItems()->whereIn('product_id', $quantities->keys())->delete();

            CatalogCache::invalidate();

            // These jobs are only queued after the transaction commits.
            SendOrderConfirmation::dispatch($order->id);
            GenerateInvoice::dispatch($order->id);

            return $order;
        }, 3);
    }
}
