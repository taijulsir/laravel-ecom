<?php

namespace App\Jobs;

use App\Enums\ReportStatus;
use App\Enums\ReportType;
use App\Models\Order;
use App\Models\Product;
use App\Models\ReportExport;
use App\Models\User;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;

class GenerateReport implements ShouldQueue
{
    use Queueable;

    public int $tries = 3;

    public array $backoff = [10, 60];

    public int $timeout = 75;

    public function __construct(public int $reportId) {}

    public function handle(): void
    {
        $report = ReportExport::query()->find($this->reportId);

        if ($report === null || $report->status === ReportStatus::Completed) {
            return;
        }

        $report->status = ReportStatus::Processing;
        $report->save();

        $file = tmpfile();

        if ($report->type === ReportType::Orders) {
            $rowCount = $this->writeOrders($report, $file);
        } elseif ($report->type === ReportType::Products) {
            $rowCount = $this->writeProducts($report, $file);
        } else {
            $rowCount = $this->writeCustomers($report, $file);
        }

        rewind($file);
        $path = 'reports/'.$report->id.'.csv';

        if (! Storage::disk('local')->put($path, $file)) {
            throw new RuntimeException('Unable to store the report.');
        }

        fclose($file);

        $report->path = $path;
        $report->row_count = $rowCount;
        $report->status = ReportStatus::Completed;
        $report->completed_at = now();
        $report->save();
    }

    public function failed(?Throwable $exception): void
    {
        $report = ReportExport::query()->find($this->reportId);

        if ($report !== null && $report->status !== ReportStatus::Completed) {
            $report->status = ReportStatus::Failed;
            $report->save();
        }

        Log::error('Report generation failed.', ['report_id' => $this->reportId, 'exception' => $exception]);
    }

    private function writeOrders(ReportExport $report, $file): int
    {
        $query = Order::query()->with('user');
        $this->filterByDate($query, $report);

        $this->writeRow($file, ['number', 'customer_name', 'customer_email', 'status', 'subtotal_cents', 'shipping_cents', 'total_cents', 'created_at']);
        $count = 0;

        foreach ($query->lazyById(500) as $order) {
            $this->writeRow($file, [
                $order->number,
                $order->user->name,
                $order->user->email,
                $order->status->value,
                $order->subtotal_cents,
                $order->shipping_cents,
                $order->total_cents,
                $order->created_at->toIso8601String(),
            ]);
            $count++;
        }

        return $count;
    }

    private function writeProducts(ReportExport $report, $file): int
    {
        $query = Product::query()->with('category');
        $this->filterByDate($query, $report);

        $this->writeRow($file, ['sku', 'name', 'category', 'status', 'price_cents', 'stock', 'created_at']);
        $count = 0;

        foreach ($query->lazyById(500) as $product) {
            $this->writeRow($file, [
                $product->sku,
                $product->name,
                $product->category->name,
                $product->status->value,
                $product->price_cents,
                $product->stock,
                $product->created_at->toIso8601String(),
            ]);
            $count++;
        }

        return $count;
    }

    private function writeCustomers(ReportExport $report, $file): int
    {
        $query = User::query()->whereDoesntHave('roles')->withCount('orders');
        $this->filterByDate($query, $report);

        $this->writeRow($file, ['name', 'email', 'phone', 'is_active', 'orders_count', 'created_at']);
        $count = 0;

        foreach ($query->lazyById(500) as $user) {
            $this->writeRow($file, [
                $user->name,
                $user->email,
                $user->phone,
                (int) $user->is_active,
                $user->orders_count,
                $user->created_at->toIso8601String(),
            ]);
            $count++;
        }

        return $count;
    }

    private function filterByDate(Builder $query, ReportExport $report): void
    {
        if (isset($report->filters['from'])) {
            $query->where('created_at', '>=', $report->filters['from'].' 00:00:00');
        }

        if (isset($report->filters['to'])) {
            $query->where('created_at', '<=', $report->filters['to'].' 23:59:59');
        }
    }

    private function writeRow($file, array $values): void
    {
        foreach ($values as $key => $value) {
            // Spreadsheet programs run cells starting with these characters as formulas.
            if (is_string($value) && preg_match('/^[=+\-@\t\r\n]/', $value)) {
                $values[$key] = "'".$value;
            }
        }

        fputcsv($file, $values, escape: '');
    }
}
