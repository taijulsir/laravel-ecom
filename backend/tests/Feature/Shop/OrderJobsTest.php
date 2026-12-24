<?php

namespace Tests\Feature\Shop;

use App\Enums\Role;
use App\Jobs\GenerateInvoice;
use App\Jobs\NotifyLowStock;
use App\Jobs\SendOrderConfirmation;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStock;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class OrderJobsTest extends TestCase
{
    use RefreshDatabase;

    public function test_confirmation_email_is_sent_once(): void
    {
        Mail::fake();
        $order = $this->order();

        SendOrderConfirmation::dispatchSync($order->id);
        SendOrderConfirmation::dispatchSync($order->id);

        Mail::assertSent(OrderConfirmation::class, 1);
        Mail::assertSent(OrderConfirmation::class, fn (OrderConfirmation $mail) => $mail->hasTo($order->user->email)
            && str_contains($mail->render(), 'Blue Widget'));
        $this->assertNotNull($order->refresh()->confirmation_sent_at);
    }

    public function test_invoice_is_generated_privately_and_not_regenerated(): void
    {
        Storage::fake('local');
        $order = $this->order();
        $this->actingAs($order->user)->getJson("/api/v1/orders/{$order->number}/invoice")->assertConflict();

        GenerateInvoice::dispatchSync($order->id);

        $path = $order->refresh()->invoice_path;
        $this->assertSame("invoices/{$order->number}.pdf", $path);
        $this->assertStringStartsWith('%PDF', Storage::disk('local')->get($path));

        Storage::disk('local')->put($path, 'untouched');
        GenerateInvoice::dispatchSync($order->id);
        $this->assertSame('untouched', Storage::disk('local')->get($path));
    }

    public function test_low_stock_alerts_active_inventory_staff_once(): void
    {
        Notification::fake();
        $inventory = $this->staff(Role::PricingInventoryManager);
        $inactive = User::factory()->create()->assignRole(Role::PricingInventoryManager->value);
        $inactive->is_active = false;
        $inactive->save();
        $support = User::factory()->create()->assignRole(Role::Support->value);
        $product = Product::factory()->create(['stock' => 5, 'low_stock_threshold' => 5]);
        $healthy = Product::factory()->create(['stock' => 6, 'low_stock_threshold' => 5]);

        NotifyLowStock::dispatchSync($product->id);
        NotifyLowStock::dispatchSync($product->id);
        NotifyLowStock::dispatchSync($healthy->id);

        Notification::assertSentToTimes($inventory, LowStock::class, 1);
        Notification::assertNotSentTo([$inactive, $support], LowStock::class);
        Notification::assertCount(1);
        $this->assertNull($healthy->refresh()->low_stock_notified_at);
    }

    private function order(): Order
    {
        $order = Order::factory()->create(['subtotal_cents' => 2000, 'total_cents' => 2500]);
        $order->items()->create([
            'product_name' => 'Blue Widget',
            'sku' => 'BW-1',
            'unit_price_cents' => 1000,
            'quantity' => 2,
            'line_total_cents' => 2000,
        ]);

        return $order;
    }
}
