<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CartTest extends TestCase
{
    use RefreshDatabase;

    public function test_items_accumulate_and_totals_follow_current_prices_and_shipping_rules(): void
    {
        $product = Product::factory()->create(['price_cents' => 3000, 'stock' => 10]);
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 1])->assertOk();
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 2])
            ->assertOk()
            ->assertJsonPath('data.items.0.quantity', 3)
            ->assertJsonPath('data.subtotal_cents', 9000)
            ->assertJsonPath('data.shipping_cents', 500)
            ->assertJsonPath('data.total_cents', 9500);

        $this->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 4])
            ->assertOk()->assertJsonPath('data.shipping_cents', 0)->assertJsonPath('data.total_cents', 12000);

        $this->deleteJson("/api/v1/cart/items/{$product->id}")
            ->assertOk()->assertJsonPath('data.items', [])->assertJsonPath('data.total_cents', 0);
        $this->patchJson("/api/v1/cart/items/{$product->id}", ['quantity' => 1])->assertNotFound();
    }

    public function test_cart_refuses_more_than_stock_and_unpublished_products(): void
    {
        $product = Product::factory()->create(['stock' => 2]);
        $draft = Product::factory()->draft()->create();
        $this->actingAs(User::factory()->create());

        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 3])
            ->assertConflict()->assertJsonPath('code', 'conflict');
        $this->postJson('/api/v1/cart/items', ['product_id' => $draft->id, 'quantity' => 1])->assertNotFound();
        $this->postJson('/api/v1/cart/items', ['product_id' => $product->id, 'quantity' => 0])
            ->assertUnprocessable()->assertJsonValidationErrors('quantity');
        $this->assertDatabaseCount('cart_items', 0);
    }

    public function test_lines_that_became_unpurchasable_are_flagged(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        $user = User::factory()->create();
        $user->cartItems()->create(['product_id' => $product->id, 'quantity' => 2]);
        $product->update(['stock' => 1]);

        $this->actingAs($user)->getJson('/api/v1/cart')->assertOk()->assertJsonPath('data.items.0.available', false);
    }
}
