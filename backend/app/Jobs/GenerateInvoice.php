<?php

namespace App\Jobs;

use App\Models\Order;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\Queue\ShouldQueueAfterCommit;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GenerateInvoice implements ShouldQueueAfterCommit
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public int $timeout = 120;

    public function __construct(public int $orderId) {}

    public function handle(): void
    {
        $order = Order::with(['items', 'user'])->findOrFail($this->orderId);
        $disk = Storage::disk('local');

        if ($order->invoice_path && $disk->exists($order->invoice_path)) {
            return;
        }

        $path = "invoices/{$order->number}.pdf";

        if (! $disk->put($path, Pdf::loadView('invoices.invoice', ['order' => $order])->output())) {
            throw new RuntimeException("Unable to store invoice {$path}.");
        }

        $order->invoice_path = $path;
        $order->save();
    }

    public function failed(?Throwable $exception): void
    {
        Log::error('Invoice generation failed.', ['order_id' => $this->orderId, 'error' => $exception?->getMessage()]);
    }
}
