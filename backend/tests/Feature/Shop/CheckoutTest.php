<?php

namespace Tests\Feature\Shop;

use App\Jobs\GenerateInvoice;
use App\Jobs\NotifyLowStock;
use App\Jobs\SendOrderConfirmation;
use App\Models\Address;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
    }

    public function test_order_is_priced_from_the_database_and_consumes_cart_and_stock(): void
    {
        $first = Product::factory()->create(['price_cents' => 1250, 'stock' => 10]);
        $second = Product::factory()->create(['price_cents' => 999, 'stock' => 6]);
        [$user, $address] = $this->shopper($first, 2);
        $user->cartItems()->create(['product_id' => $second->id, 'quantity' => 1]);
        $version = (int) Cache::get('catalog:version', 0);

        $this->actingAs($user)
            ->postJson('/api/v1/checkout', $this->checkoutPayload($address) + ['total_cents' => 1, 'unit_price_cents' => 1])
            ->assertCreated()
            ->assertJsonPath('data.subtotal_cents', 3499)
            ->assertJsonPath('data.shipping_cents', 500)
            ->assertJsonPath('data.total_cents', 3999)
            ->assertJsonPath('data.status', 'pending')
            ->assertJsonPath('data.shipping_address.line1', $address->line1)
            ->assertJsonCount(2, 'data.items');

        $this->assertSame(8, $first->refresh()->stock);
        $this->assertSame(5, $second->refresh()->stock);
        $this->assertDatabaseCount('cart_items', 0);
        $this->assertSame($version + 1, (int) Cache::get('catalog:version'));
        Queue::assertPushed(SendOrderConfirmation::class, 1);
        Queue::assertPushed(GenerateInvoice::class, 1);
        Queue::assertPushed(NotifyLowStock::class, fn (NotifyLowStock $job) => $job->productId === $second->id);
        Queue::assertPushed(NotifyLowStock::class, 1);
    }

    public function test_replaying_an_idempotency_key_returns_the_original_order_without_side_effects(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        [$user, $address] = $this->shopper($product, 2);
        $payload = $this->checkoutPayload($address);

        $number = $this->actingAs($user)->postJson('/api/v1/checkout', $payload)->assertCreated()->json('data.number');
        $this->postJson('/api/v1/checkout', $payload)->assertOk()->assertJsonPath('data.number', $number);

        $this->assertDatabaseCount('orders', 1);
        $this->assertSame(8, $product->refresh()->stock);
        Queue::assertPushed(SendOrderConfirmation::class, 1);
    }

    public function test_checkout_rejects_invalid_input_an_empty_cart_and_foreign_addresses(): void
    {
        [$user, $address] = $this->shopper(Product::factory()->create());

        $this->actingAs($user)->postJson('/api/v1/checkout', ['address_id' => $address->id, 'idempotency_key' => 'abc'])
            ->assertUnprocessable()->assertJsonValidationErrors('idempotency_key');
        $this->postJson('/api/v1/checkout', $this->checkoutPayload(Address::factory()->create()))
            ->assertUnprocessable()->assertJsonValidationErrors('address_id');

        $user->cartItems()->delete();

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($address))
            ->assertUnprocessable()->assertJsonValidationErrors('cart');
        $this->assertDatabaseCount('orders', 0);
    }

    public function test_a_conflicting_checkout_changes_nothing(): void
    {
        $plentiful = Product::factory()->create(['price_cents' => 1000, 'stock' => 10]);
        $scarce = Product::factory()->create(['price_cents' => 1000, 'stock' => 1]);
        [$user, $address] = $this->shopper($plentiful);
        $line = $user->cartItems()->create(['product_id' => $scarce->id, 'quantity' => 2]);
        $this->actingAs($user);

        $this->postJson('/api/v1/checkout', $this->checkoutPayload($address))
            ->assertConflict()->assertJsonPath('code', 'conflict')
            ->assertJsonPath('message', "Insufficient stock for {$scarce->name}: 1 left.");

        $line->update(['quantity' => 1]);
        $this->postJson('/api/v1/checkout', $this->checkoutPayload($address) + ['expected_total_cents' => 1])
            ->assertConflict();

        $scarce->update(['status' => 'draft']);
        $this->postJson('/api/v1/checkout', $this->checkoutPayload($address))->assertConflict();

        $this->assertDatabaseCount('orders', 0);
        $this->assertDatabaseCount('cart_items', 2);
        $this->assertSame(10, $plentiful->refresh()->stock);
        Queue::assertNothingPushed();
    }
}
