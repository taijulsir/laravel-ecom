<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use Illuminate\Support\Facades\Storage;

class OrderManagementTest extends AdminTestCase
{
    public function test_status_follows_the_allowed_transitions(): void
    {
        $manager = $this->staff(Role::OrderManager);
        $order = Order::factory()->create();
        $url = "/api/v1/admin/orders/{$order->id}/status";

        $this->actingAs($manager)->patchJson($url, ['status' => 'delivered'])->assertConflict()->assertJsonPath('code', 'conflict');
        $this->actingAs($manager)->patchJson($url, ['status' => 'lost'])->assertUnprocessable();

        foreach (['confirmed', 'processing', 'shipped', 'delivered'] as $status) {
            $this->actingAs($manager)->patchJson($url, ['status' => $status])->assertOk()->assertJsonPath('data.status', $status);
        }

        $this->actingAs($manager)->patchJson($url, ['status' => 'cancelled'])->assertConflict();
        $this->assertDatabaseCount('audit_logs', 4);
    }

    public function test_cancelling_restocks_exactly_once(): void
    {
        $manager = $this->staff(Role::OrderManager);
        $product = Product::factory()->create(['stock' => 1, 'low_stock_threshold' => 2]);
        $product->forceFill(['low_stock_notified_at' => now()])->save();
        $order = Order::factory()->create();
        $order->items()->create([
            'product_id' => $product->id, 'product_name' => $product->name, 'sku' => $product->sku,
            'unit_price_cents' => 100, 'quantity' => 3, 'line_total_cents' => 300,
        ]);
        $this->getJson("/api/v1/products/{$product->slug}")->assertJsonPath('data.stock', 1);

        $url = "/api/v1/admin/orders/{$order->id}/status";
        $this->actingAs($manager)->patchJson($url, ['status' => 'cancelled'])->assertOk();
        $this->actingAs($manager)->patchJson($url, ['status' => 'cancelled'])->assertConflict();

        $this->assertSame(4, $product->fresh()?->stock);
        $this->assertNull($product->fresh()?->low_stock_notified_at);
        $this->getJson("/api/v1/products/{$product->slug}")->assertJsonPath('data.stock', 4);
    }

    public function test_orders_are_searchable_by_number_and_email_and_invoices_download_when_ready(): void
    {
        Storage::fake('local');
        $support = $this->staff(Role::Support);
        $order = Order::factory()->for(User::factory()->state(['email' => 'jane_doe@example.com']))->create();
        Order::factory()->for(User::factory()->state(['email' => 'janexdoe@example.com']))->create();

        $this->actingAs($support)->getJson('/api/v1/admin/orders?q=jane_doe')
            ->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.customer.email', 'jane_doe@example.com');
        $this->actingAs($support)->getJson("/api/v1/admin/orders?q={$order->number}&status=pending")->assertJsonCount(1, 'data');
        $this->actingAs($support)->getJson("/api/v1/admin/orders/{$order->id}/invoice")->assertConflict();

        Storage::disk('local')->put("invoices/{$order->number}.pdf", '%PDF');
        $order->forceFill(['invoice_path' => "invoices/{$order->number}.pdf"])->save();

        $this->actingAs($support)->get("/api/v1/admin/orders/{$order->id}/invoice")->assertOk()->assertDownload("{$order->number}.pdf");
    }
}
