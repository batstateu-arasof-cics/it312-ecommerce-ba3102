<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderShipped;
use App\Modules\Notifications\Support\OrderNotificationData;

class SendOrderShippedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderShipped $event): void
    {
        $shipment = $event->shipment->loadMissing('order.user', 'order.items');
        $order = $shipment->order;
        $data = OrderNotificationData::fromOrder($order);
        $data['courier'] = $shipment->courier;
        $data['tracking_number'] = $shipment->tracking_number;

        $this->notifications->send($order->user, 'order_shipped', $data);
    }
}
