<?php

namespace Tests\Feature\Shop;

use App\Actions\Checkout\PlaceOrder;
use App\Mail\OrderConfirmation;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Tests\TestCase;

class RedisQueueTest extends TestCase
{
    use BuildsCarts, RefreshDatabase;

    private const QUEUE = 'shop-test';

    protected function setUp(): void
    {
        parent::setUp();

        config(['queue.default' => 'redis', 'queue.connections.redis.queue' => self::QUEUE]);
        Queue::connection('redis')->clear(self::QUEUE);
        Mail::fake();
        Storage::fake('local');
    }

    protected function tearDown(): void
    {
        Queue::connection('redis')->clear(self::QUEUE);

        parent::tearDown();
    }

    public function test_jobs_reach_redis_only_after_commit_and_a_worker_processes_them(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        [$user, $address] = $this->shopper($product);

        DB::transaction(function () use ($user, $address) {
            app(PlaceOrder::class)->execute($user, $address->id, $this->checkoutPayload($address)['idempotency_key']);

            $this->assertSame(0, Queue::connection('redis')->size(self::QUEUE));
        });
        $this->assertSame(2, Queue::connection('redis')->size(self::QUEUE));

        $this->artisan('queue:work', ['connection' => 'redis', '--queue' => self::QUEUE, '--stop-when-empty' => true])
            ->assertSuccessful();

        $order = Order::sole();
        Mail::assertSent(OrderConfirmation::class, 1);
        $this->assertNotNull($order->confirmation_sent_at);
        Storage::disk('local')->assertExists("invoices/{$order->number}.pdf");
        $this->assertSame(0, Queue::connection('redis')->size(self::QUEUE));
    }

    public function test_a_rolled_back_checkout_queues_nothing(): void
    {
        $product = Product::factory()->create(['stock' => 10]);
        [$user, $address] = $this->shopper($product);

        try {
            DB::transaction(function () use ($user, $address) {
                app(PlaceOrder::class)->execute($user, $address->id, $this->checkoutPayload($address)['idempotency_key']);

                throw new RuntimeException('abort');
            });
        } catch (RuntimeException) {
        }

        $this->assertSame(0, Queue::connection('redis')->size(self::QUEUE));
        $this->assertDatabaseCount('orders', 0);
    }
}
