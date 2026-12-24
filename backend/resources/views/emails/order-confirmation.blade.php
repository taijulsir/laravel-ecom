<p>Hello {{ $order->user->name }},</p>
<p>We have received your order <strong>{{ $order->number }}</strong>. Payment is due in cash on delivery.</p>
<ul>
    @foreach ($order->items as $item)
        <li>{{ $item->quantity }} &times; {{ $item->product_name }}: {{ config('shop.currency') }} {{ number_format($item->line_total_cents / 100, 2) }}</li>
    @endforeach
</ul>
<p>Shipping: {{ config('shop.currency') }} {{ number_format($order->shipping_cents / 100, 2) }}<br>
Total: <strong>{{ config('shop.currency') }} {{ number_format($order->total_cents / 100, 2) }}</strong></p>
