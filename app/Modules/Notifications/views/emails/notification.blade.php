<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <title>{{ $subject }}</title>
</head>
<body>
    <h1>{{ $subject }}</h1>

    @switch($template)
        @case('order_placed')
            <p>Thank you. We received order {{ $data['order_number'] }}.</p>
            @break
        @case('payment_confirmed')
            <p>We received your payment for order {{ $data['order_number'] }}.</p>
            @if ($data['paid_at'] ?? null)
                <p>Paid at: {{ $data['paid_at'] }}</p>
            @endif
            @break
        @case('order_cancelled')
            <p>Order {{ $data['order_number'] }} has been cancelled.</p>
            @break
        @case('order_shipped')
            <p>Order {{ $data['order_number'] }} is on its way.</p>
            @if ($data['courier'] ?? null)
                <p>Courier: {{ $data['courier'] }}</p>
            @endif
            <p>Tracking number: {{ $data['tracking_number'] }}</p>
            @break
        @case('stock_low')
            <p>{{ $data['product_name'] }} has {{ $data['stock'] }} units left.</p>
            <p>Low-stock threshold: {{ $data['threshold'] }}</p>
            @break
    @endswitch

    @if (isset($data['items']) && count($data['items']) > 0)
        <h2>Items</h2>
        <table>
            <thead>
                <tr>
                    <th align="left">Product</th>
                    <th align="right">Quantity</th>
                    <th align="right">Unit price</th>
                    <th align="right">Subtotal</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($data['items'] as $item)
                    <tr>
                        <td>{{ $item['name'] }}</td>
                        <td align="right">{{ $item['quantity'] }}</td>
                        <td align="right">₱{{ $item['unit_price'] }}</td>
                        <td align="right">₱{{ $item['line_total'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    @endif

    @if (isset($data['total']))
        <p><strong>Total: ₱{{ $data['total'] }}</strong></p>
    @endif
</body>
</html>
