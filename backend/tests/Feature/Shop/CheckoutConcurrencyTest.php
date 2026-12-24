<?php

namespace Tests\Feature\Shop;

use App\Actions\Checkout\PlaceOrder;
use App\Models\Order;
use App\Models\Product;
use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Str;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;
use Throwable;

/**
 * Forked processes need committed data and their own connections, so this class truncates instead of wrapping in a transaction.
 */
class CheckoutConcurrencyTest extends TestCase
{
    use BuildsCarts, DatabaseTruncation;

    protected function setUp(): void
    {
        parent::setUp();

        Queue::fake();
        $this->beforeApplicationDestroyed(fn () => $this->truncateDatabaseTables());
    }

    public function test_two_buyers_cannot_both_get_the_last_unit(): void
    {
        $product = Product::factory()->create(['stock' => 1]);
        [$firstUser, $firstAddress] = $this->shopper($product);
        [$secondUser, $secondAddress] = $this->shopper($product);

        $results = $this->race($product, [
            [$firstUser, $firstAddress->id, (string) Str::uuid()],
            [$secondUser, $secondAddress->id, (string) Str::uuid()],
        ]);

        sort($results);
        $this->assertSame('conflict', $results[0]);
        $this->assertStringStartsWith('ordered:', $results[1]);
        $this->assertSame(0, $product->refresh()->stock);
        $this->assertSame(1, Order::count());
    }

    public function test_concurrent_requests_with_one_key_create_one_order(): void
    {
        $product = Product::factory()->create(['stock' => 5]);
        [$user, $address] = $this->shopper($product);
        $request = [$user, $address->id, (string) Str::uuid()];

        $results = $this->race($product, [$request, $request]);

        $number = Order::sole()->number;
        $this->assertSame(["ordered:{$number}", "ordered:{$number}"], $results);
        $this->assertSame(4, $product->refresh()->stock);
    }

    // Starts one process per checkout while this process locks the product,
    // so that all checkouts are running at the same time before any can finish.
    private function race(Product $product, array $checkouts): array
    {
        $directory = sys_get_temp_dir().'/checkout-race-'.Str::random(12);
        mkdir($directory);
        DB::disconnect();
        $children = [];

        foreach ($checkouts as $index => $checkout) {
            $pid = pcntl_fork();
            $this->assertNotSame(-1, $pid);

            if ($pid === 0) {
                $this->runChild($checkout, "{$directory}/go", "{$directory}/{$index}");
            }

            $children[] = $pid;
        }

        DB::transaction(function () use ($product, $directory) {
            Product::whereKey($product->id)->lockForUpdate()->firstOrFail();
            touch("{$directory}/go");
            usleep(1_000_000);

            $this->assertSame([], glob("{$directory}/[0-9]*"), 'A checkout finished while the product row was locked.');
        });

        foreach ($children as $pid) {
            pcntl_waitpid($pid, $status);
        }

        $results = [];

        foreach (array_keys($checkouts) as $index) {
            $results[] = (string) file_get_contents("{$directory}/{$index}");
            unlink("{$directory}/{$index}");
        }

        unlink("{$directory}/go");
        rmdir($directory);

        return $results;
    }

    private function runChild(array $checkout, string $startFile, string $resultFile): never
    {
        [$user, $addressId, $key] = $checkout;

        try {
            for ($waited = 0; ! file_exists($startFile) && $waited < 10_000; $waited++) {
                usleep(1_000);
                clearstatcache();
            }

            $result = 'ordered:'.app(PlaceOrder::class)->execute($user, $addressId, $key)->number;
        } catch (HttpException $e) {
            $result = $e->getStatusCode() === 409 ? 'conflict' : $e->getMessage();
        } catch (Throwable $e) {
            $result = $e->getMessage();
        }

        file_put_contents($resultFile, $result);
        posix_kill((int) getmypid(), SIGKILL);
        exit(1);
    }
}
