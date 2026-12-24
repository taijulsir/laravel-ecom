<?php

namespace App\Jobs;

use App\Enums\Permission;
use App\Models\Product;
use App\Models\User;
use App\Notifications\LowStock;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;
use Throwable;

class NotifyLowStock implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public int $timeout = 60;

    public function __construct(public int $productId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping("low-stock:{$this->productId}"))->releaseAfter(30)->expireAfter(90)];
    }

    public function handle(): void
    {
        $product = Product::whereKey($this->productId)
            ->whereNull('low_stock_notified_at')
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->first();

        if (! $product) {
            return;
        }

        Notification::send(
            User::permission(Permission::ProductsUpdateStock->value)->where('is_active', true)->get(),
            new LowStock($product),
        );

        Product::whereKey($this->productId)->update(['low_stock_notified_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Low stock notification failed.', ['product_id' => $this->productId, 'error' => $exception?->getMessage()]);
    }
}
