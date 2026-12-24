<?php

namespace App\Http\Controllers\Shop;

use App\Actions\Checkout\PlaceOrder;
use App\Http\Controllers\Controller;
use App\Http\Requests\Shop\CheckoutRequest;
use App\Http\Resources\OrderResource;
use Dedoc\Scramble\Attributes\Example;
use Dedoc\Scramble\Attributes\Response;
use Illuminate\Http\JsonResponse;

class CheckoutController extends Controller
{
    #[Response(201, 'A new order. 200 is returned when the idempotency key was already used.', type: 'array{data: \\App\\Http\\Resources\\OrderResource}')]
    #[Response(409, 'Conflict', examples: [new Example(['message' => 'Insufficient stock for Desk Lamp: 0 left.', 'code' => 'conflict'])])]
    public function store(CheckoutRequest $request, PlaceOrder $placeOrder): JsonResponse
    {
        $expectedTotal = null;

        if ($request->filled('expected_total_cents')) {
            $expectedTotal = $request->integer('expected_total_cents');
        }

        $order = $placeOrder->execute(
            $request->user(),
            $request->integer('address_id'),
            strtolower($request->input('idempotency_key')),
            $expectedTotal,
        );

        $status = $order->wasRecentlyCreated ? 201 : 200;

        return (new OrderResource($order->load('items')))->response()->setStatusCode($status);
    }
}
