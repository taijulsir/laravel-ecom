<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Support\CatalogCache;
use Illuminate\Http\JsonResponse;

class DashboardController extends Controller
{
    public function __invoke(): JsonResponse
    {
        $data = CatalogCache::rememberDashboard(fn () => [
            'orders_count' => Order::query()->count(),
            'revenue_cents' => (int) Order::query()->where('status', '!=', OrderStatus::Cancelled)->sum('total_cents'),
            'customers_count' => User::query()->whereDoesntHave('roles')->count(),
            'products_count' => Product::query()->count(),
            'orders_by_status' => $this->ordersByStatus(),
            'low_stock' => $this->lowStock(),
            'sales_last_14_days' => $this->salesByDay(),
            'top_products' => $this->topProducts(),
        ]);

        return response()->json(['data' => $data]);
    }

    private function ordersByStatus(): array
    {
        $counts = [];

        foreach (OrderStatus::cases() as $status) {
            $counts[$status->value] = Order::query()->where('status', $status)->count();
        }

        return $counts;
    }

    private function lowStock(): array
    {
        return Product::query()
            ->select(['id', 'name', 'sku', 'stock', 'low_stock_threshold'])
            ->whereColumn('stock', '<=', 'low_stock_threshold')
            ->orderBy('stock')
            ->orderBy('id')
            ->limit(10)
            ->get()
            ->toArray();
    }

    private function salesByDay(): array
    {
        $firstDay = today()->subDays(13);

        $rows = Order::query()->toBase()
            ->selectRaw('DATE(created_at) as date, COUNT(*) as orders, SUM(total_cents) as total_cents')
            ->where('status', '!=', OrderStatus::Cancelled->value)
            ->where('created_at', '>=', $firstDay)
            ->groupByRaw('DATE(created_at)')
            ->get()
            ->keyBy('date');

        $days = [];

        for ($i = 0; $i < 14; $i++) {
            $date = $firstDay->copy()->addDays($i)->toDateString();
            $row = $rows->get($date);

            $days[] = [
                'date' => $date,
                'orders' => (int) ($row->orders ?? 0),
                'total_cents' => (int) ($row->total_cents ?? 0),
            ];
        }

        return $days;
    }

    private function topProducts(): array
    {
        $rows = OrderItem::query()->toBase()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', OrderStatus::Cancelled->value)
            ->selectRaw('product_name, sku, SUM(quantity) as quantity, SUM(line_total_cents) as total_cents')
            ->groupBy('product_name', 'sku')
            ->orderByDesc('quantity')
            ->orderBy('sku')
            ->limit(5)
            ->get();

        $products = [];

        foreach ($rows as $row) {
            $products[] = [
                'product_name' => $row->product_name,
                'sku' => $row->sku,
                'quantity' => (int) $row->quantity,
                'total_cents' => (int) $row->total_cents,
            ];
        }

        return $products;
    }
}
