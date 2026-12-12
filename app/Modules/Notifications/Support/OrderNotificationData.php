<?php

namespace App\Modules\Notifications\Support;

use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;

class OrderNotificationData
{
    public static function fromOrder(Order $order): array
    {
        $order->loadMissing('items');

        return [
            'order_id' => $order->id,
            'order_number' => $order->number(),
            'total' => number_format((float) $order->total, 2),
            'items' => $order->items->map(static fn (OrderItem $item): array => [
                'name' => $item->product_name,
                'quantity' => $item->quantity,
                'unit_price' => number_format((float) $item->unit_price, 2),
                'line_total' => number_format((float) $item->unit_price * $item->quantity, 2),
            ])->all(),
        ];
    }
}
