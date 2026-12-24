<?php

namespace Tests\Feature\Shop;

use App\Models\Address;
use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OwnershipTest extends TestCase
{
    use RefreshDatabase;

    public function test_another_users_orders_and_invoices_are_not_found(): void
    {
        Storage::fake('local');
        $order = Order::factory()->create();
        $order->forceFill(['invoice_path' => "invoices/{$order->number}.pdf"])->save();
        Storage::disk('local')->put($order->invoice_path, '%PDF-test');
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('meta.total', 0);
        $this->getJson("/api/v1/orders/{$order->number}")->assertNotFound()->assertJsonPath('code', 'not_found');
        $this->getJson("/api/v1/orders/{$order->number}/invoice")->assertNotFound();

        $this->actingAs($order->user);
        $this->getJson('/api/v1/orders')->assertOk()->assertJsonPath('data.0.number', $order->number)->assertJsonPath('data.0.items_count', 0);
        $this->getJson("/api/v1/orders/{$order->number}")->assertOk();
        $this->get("/api/v1/orders/{$order->number}/invoice")->assertOk()->assertDownload("{$order->number}.pdf");
    }

    public function test_another_users_address_cannot_be_read_changed_or_deleted(): void
    {
        $address = Address::factory()->create(['line1' => 'Original']);
        $payload = Address::factory()->make()->only(['recipient_name', 'phone', 'line1', 'city', 'postal_code', 'country']);
        $this->actingAs(User::factory()->create());

        $this->getJson('/api/v1/addresses')->assertOk()->assertJsonCount(0, 'data');
        $this->putJson("/api/v1/addresses/{$address->id}", $payload)->assertNotFound();
        $this->deleteJson("/api/v1/addresses/{$address->id}")->assertNotFound();
        $this->assertSame('Original', $address->refresh()->line1);
    }

    public function test_only_one_address_stays_default(): void
    {
        $payload = Address::factory()->make()->only(['recipient_name', 'phone', 'line1', 'city', 'postal_code']) + ['country' => 'us'];
        $this->actingAs(User::factory()->create());

        $first = $this->postJson('/api/v1/addresses', $payload)
            ->assertCreated()->assertJsonPath('data.is_default', true)->assertJsonPath('data.country', 'US')->json('data.id');
        $second = $this->postJson('/api/v1/addresses', $payload + ['is_default' => true])->assertCreated()->json('data.id');

        $this->assertDatabaseHas('addresses', ['id' => $first, 'is_default' => false]);
        $this->assertDatabaseHas('addresses', ['id' => $second, 'is_default' => true]);
    }

    public function test_shop_endpoints_require_authentication(): void
    {
        foreach (['/api/v1/cart', '/api/v1/orders', '/api/v1/addresses'] as $uri) {
            $this->getJson($uri)->assertUnauthorized();
        }
    }
}
