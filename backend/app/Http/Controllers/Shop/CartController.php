<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\AddCartItemRequest;
use App\Http\Requests\Shop\UpdateCartItemRequest;
use App\Http\Resources\CartResource;
use App\Models\Product;
use App\Models\User;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CartController extends Controller
{
    public function show(Request $request): CartResource
    {
        return $this->cartResponse($request->user());
    }

    #[Response(409, 'Conflict', examples: [new Example(['message' => 'Only 3 of Desk Lamp in stock.', 'code' => 'conflict'])])]
    public function store(AddCartItemRequest $request): CartResource
    {
        $user = $request->user();
        $product = Product::query()->visible()->findOrFail($request->integer('product_id'));
        $quantity = $request->integer('quantity');

        DB::transaction(function () use ($user, $product, $quantity) {
            // Checkout locks the user row too, so the cart cannot change while an order is being placed.
            User::lockForUpdate()->findOrFail($user->id);

            $item = $user->cartItems()->where('product_id', $product->id)->first();
            $total = $quantity;

            if ($item) {
                $total = $item->quantity + $quantity;
            }

            $this->checkQuantity($product, $total);

            $user->cartItems()->updateOrCreate(['product_id' => $product->id], ['quantity' => $total]);
        }, 3);

        return $this->cartResponse($user);
    }

    #[Response(409, 'Conflict', examples: [new Example(['message' => 'Only 3 of Desk Lamp in stock.', 'code' => 'conflict'])])]
    public function update(UpdateCartItemRequest $request, Product $product): CartResource
    {
        $user = $request->user();
        $quantity = $request->integer('quantity');

        DB::transaction(function () use ($user, $product, $quantity) {
            User::lockForUpdate()->findOrFail($user->id);

            $item = $user->cartItems()->where('product_id', $product->id)->firstOrFail();

            $this->checkQuantity($product, $quantity);

            $item->update(['quantity' => $quantity]);
        }, 3);

        return $this->cartResponse($user);
    }

    public function destroy(Request $request, Product $product): CartResource
    {
        $request->user()->cartItems()->where('product_id', $product->id)->delete();

        return $this->cartResponse($request->user());
    }

    private function checkQuantity(Product $product, int $quantity): void
    {
        $maximum = config('shop.max_cart_quantity');

        if ($quantity > $maximum) {
            throw ValidationException::withMessages(['quantity' => "You may order at most {$maximum} of a product."]);
        }

        $product->load('category');

        if (! $product->isPurchasable()) {
            abort(409, "{$product->name} is no longer available.");
        }

        if ($quantity > $product->stock) {
            abort(409, "Only {$product->stock} of {$product->name} in stock.");
        }
    }

    private function cartResponse(User $user): CartResource
    {
        $items = $user->cartItems()->with(['product.category', 'product.images'])->orderBy('id')->get();

        return new CartResource($items);
    }
}
