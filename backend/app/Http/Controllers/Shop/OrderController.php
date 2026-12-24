<?php

namespace App\Http\Controllers\Shop;

use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\ListOrdersRequest;
use App\Http\Resources\OrderResource;
use App\Models\Order;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function index(ListOrdersRequest $request): AnonymousResourceCollection
    {
        $orders = $request->user()->orders()
            ->withCount('items')
            ->latest()
            ->latest('id')
            ->paginate($request->integer('per_page', 15))
            ->withQueryString();

        return OrderResource::collection($orders);
    }

    public function show(Order $order): OrderResource
    {
        Gate::authorize('view', $order);

        return new OrderResource($order->load('items'));
    }

    #[Response(409, 'Conflict', examples: [new Example(['message' => 'The invoice is not ready yet.', 'code' => 'conflict'])])]
    public function invoice(Order $order): StreamedResponse
    {
        Gate::authorize('view', $order);

        $disk = Storage::disk('local');

        if (! $order->invoice_path || ! $disk->exists($order->invoice_path)) {
            abort(409, 'The invoice is not ready yet.');
        }

        return $disk->download($order->invoice_path, "{$order->number}.pdf", ['Content-Type' => 'application/pdf']);
    }
}
