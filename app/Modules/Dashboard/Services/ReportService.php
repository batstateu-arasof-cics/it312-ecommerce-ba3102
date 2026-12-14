<?php

namespace App\Modules\Dashboard\Services;

use App\Contracts\ReportServiceInterface;
use App\Modules\Orders\Models\Order;
use App\Modules\Orders\Models\OrderItem;

class ReportService implements ReportServiceInterface
{
    public function salesSummary(?string $from = null, ?string $to = null): array
    {
        $orders = Order::where('status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to));

        $ordersByStatus = Order::query()
            ->when($from, fn ($q) => $q->whereDate('created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('created_at', '<=', $to))
            ->selectRaw('status, COUNT(*) as status_total')
            ->groupBy('status')
            ->pluck('status_total', 'status');

        $topProducts = OrderItem::query()
            ->join('orders', 'orders.id', '=', 'order_items.order_id')
            ->where('orders.status', '!=', Order::CANCELLED)
            ->when($from, fn ($q) => $q->whereDate('orders.created_at', '>=', $from))
            ->when($to, fn ($q) => $q->whereDate('orders.created_at', '<=', $to))
            ->selectRaw('order_items.product_name, SUM(order_items.quantity) as qty_sold')
            ->groupBy('order_items.product_id', 'order_items.product_name')
            ->orderByDesc('qty_sold')
            ->limit(5)
            ->get();

        $count = (clone $orders)->count();
        $total = (float) (clone $orders)->sum('total');

        return [
            'total_sales' => $total,
            'order_count' => $count,
            'average_order_value' => $count ? round($total / $count, 2) : 0,
            'orders_by_status' => $ordersByStatus,
            'top_products' => $topProducts,
        ];
    }
}
