<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>Invoice {{ $order->number }}</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #222; }
        table { width: 100%; border-collapse: collapse; margin-top: 20px; }
        th, td { padding: 6px; border-bottom: 1px solid #ddd; text-align: left; }
        .amount { text-align: right; }
    </style>
</head>
<body>
    @php($currency = config('shop.currency'))
    <h1>Invoice {{ $order->number }}</h1>
    <p>{{ config('app.name') }}<br>Date: {{ $order->created_at->format('Y-m-d') }}<br>Payment: Cash on delivery</p>
    <p>
        <strong>Ship to</strong><br>
        {{ $order->shipping_address['recipient_name'] }}<br>
        {{ $order->shipping_address['line1'] }}<br>
        @if ($order->shipping_address['line2'])
            {{ $order->shipping_address['line2'] }}<br>
        @endif
        {{ $order->shipping_address['city'] }} {{ $order->shipping_address['state'] }} {{ $order->shipping_address['postal_code'] }}<br>
        {{ $order->shipping_address['country'] }}<br>
        {{ $order->shipping_address['phone'] }}
    </p>
    <table>
        <thead>
            <tr><th>Item</th><th>SKU</th><th class="amount">Unit price</th><th class="amount">Qty</th><th class="amount">Total</th></tr>
        </thead>
        <tbody>
            @foreach ($order->items as $item)
                <tr>
                    <td>{{ $item->product_name }}</td>
                    <td>{{ $item->sku }}</td>
                    <td class="amount">{{ $currency }} {{ number_format($item->unit_price_cents / 100, 2) }}</td>
                    <td class="amount">{{ $item->quantity }}</td>
                    <td class="amount">{{ $currency }} {{ number_format($item->line_total_cents / 100, 2) }}</td>
                </tr>
            @endforeach
            <tr><td colspan="4" class="amount">Subtotal</td><td class="amount">{{ $currency }} {{ number_format($order->subtotal_cents / 100, 2) }}</td></tr>
            <tr><td colspan="4" class="amount">Shipping</td><td class="amount">{{ $currency }} {{ number_format($order->shipping_cents / 100, 2) }}</td></tr>
            <tr><td colspan="4" class="amount"><strong>Total</strong></td><td class="amount"><strong>{{ $currency }} {{ number_format($order->total_cents / 100, 2) }}</strong></td></tr>
        </tbody>
    </table>
</body>
</html>
