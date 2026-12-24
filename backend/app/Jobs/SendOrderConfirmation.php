<?php

namespace App\Jobs;

use App\Mail\OrderConfirmation;
use App\Models\Order;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Queue\Middleware\WithoutOverlapping;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class SendOrderConfirmation implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 5;

    public array $backoff = [10, 60, 300];

    public int $timeout = 60;

    public function __construct(public int $orderId) {}

    public function middleware(): array
    {
        return [(new WithoutOverlapping("order-confirmation:{$this->orderId}"))->releaseAfter(30)->expireAfter(90)];
    }

    // The flag is set after sending, so a killed worker retries instead of losing the email.
    public function handle(): void
    {
        $order = Order::with(['items', 'user'])->findOrFail($this->orderId);

        if ($order->confirmation_sent_at) {
            return;
        }

        Mail::to($order->user)->send(new OrderConfirmation($order));

        Order::whereKey($this->orderId)->update(['confirmation_sent_at' => now()]);
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Order confirmation email failed.', ['order_id' => $this->orderId, 'error' => $exception?->getMessage()]);
    }
}
