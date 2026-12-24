<?php

namespace App\Http\Controllers\Admin;

use App\Actions\Admin\TransitionOrderStatus;
use App\Enums\OrderStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderIndexRequest;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(OrderIndexRequest $request): AnonymousResourceCollection
    {
        $query = Order::query()->with('user')->withCount('items')->latest()->latest('id');

        if ($request->filled('status')) {
            $query->where('status', $request->validated('status'));
        }

        if ($request->filled('q')) {
            $pattern = '%'.addcslashes($request->validated('q'), '\\%_').'%';

            $query->where(function ($query) use ($pattern) {
                $query->where('number', 'like', $pattern)->orWhereRelation('user', 'email', 'like', $pattern);
            });
        }

        return OrderResource::collection($query->paginate($request->perPage())->withQueryString());
    }

    public function show(Order $order): OrderResource
    {
        return new OrderResource($order->load(['items', 'user']));
    }

    #[Response(409, 'Conflict', examples: [new Example(['message' => 'The invoice is not ready yet.', 'code' => 'conflict'])])]
    public function invoice(Order $order): StreamedResponse
    {
        $disk = Storage::disk('local');

        if ($order->invoice_path === null || ! $disk->exists($order->invoice_path)) {
            abort(409, 'The invoice is not ready yet.');
        }

        return $disk->download($order->invoice_path, $order->number.'.pdf');
    }

    #[Response(409, 'Conflict', examples: [new Example(['message' => 'An order cannot move from delivered to pending.', 'code' => 'conflict'])])]
    public function status(OrderStatusRequest $request, Order $order, TransitionOrderStatus $transition): OrderResource
    {
        $order = $transition($order, $request->enum('status', OrderStatus::class));

        return new OrderResource($order->load(['items', 'user']));
    }
}
