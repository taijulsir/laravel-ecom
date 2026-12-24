<?php

namespace Tests\Feature\Admin;

use App\Enums\Role;
use App\Models\Order;
use App\Models\Product;

class DashboardTest extends AdminTestCase
{
    public function test_figures_exclude_cancelled_orders_and_refresh_after_a_status_change(): void
    {
        $manager = $this->staff(Role::OrderManager);
        $low = Product::factory()->create(['stock' => 2]);
        $order = Order::factory()->create(['subtotal_cents' => 1000, 'total_cents' => 1500]);
        $order->items()->create([
            'product_id' => $low->id, 'product_name' => $low->name, 'sku' => $low->sku,
            'unit_price_cents' => 500, 'quantity' => 2, 'line_total_cents' => 1000,
        ]);

        $this->actingAs($manager)->getJson('/api/v1/admin/dashboard')
            ->assertOk()
            ->assertJsonPath('data.orders_count', 1)
            ->assertJsonPath('data.revenue_cents', 1500)
            ->assertJsonPath('data.customers_count', 1)
            ->assertJsonPath('data.orders_by_status.pending', 1)
            ->assertJsonPath('data.low_stock.0.id', $low->id)
            ->assertJsonCount(14, 'data.sales_last_14_days')
            ->assertJsonPath('data.sales_last_14_days.13.total_cents', 1500)
            ->assertJsonPath('data.top_products.0.quantity', 2);

        $this->actingAs($manager)->patchJson("/api/v1/admin/orders/{$order->id}/status", ['status' => 'cancelled'])->assertOk();

        $this->actingAs($manager)->getJson('/api/v1/admin/dashboard')
            ->assertJsonPath('data.revenue_cents', 0)
            ->assertJsonPath('data.orders_by_status.cancelled', 1)
            ->assertJsonCount(0, 'data.top_products');
    }
}
