<?php

namespace App\Actions\Admin;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Support\Audit;
use App\Support\CatalogCache;
use Illuminate\Support\Facades\DB;

class TransitionOrderStatus
{
    public function __invoke(Order $order, OrderStatus $status): Order
    {
        return DB::transaction(function () use ($order, $status) {
            // Locking the order means two requests cannot both cancel it and restock twice.
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $from = $order->status;

            abort_unless($from->canTransitionTo($status), 409, "An order cannot move from {$from->value} to {$status->value}.");

            $order->status = $status;
            $order->save();

            if ($status === OrderStatus::Cancelled) {
                $this->restock($order);
                CatalogCache::invalidate();
            } else {
                CatalogCache::invalidateDashboard();
            }

            Audit::record('order.status_updated', $order, ['status' => ['from' => $from->value, 'to' => $status->value]]);

            return $order;
        }, 3);
    }

    private function restock(Order $order): void
    {
        $items = $order->items()->whereNotNull('product_id')->orderBy('product_id')->get();

        foreach ($items as $item) {
            // Rows are locked in product id order to avoid deadlocks.
            $product = Product::query()->lockForUpdate()->find($item->product_id);

            if (! $product) {
                continue;
            }

            $product->stock += $item->quantity;

            if ($product->stock > $product->low_stock_threshold) {
                $product->low_stock_notified_at = null;
            }

            $product->save();
        }
    }
}
