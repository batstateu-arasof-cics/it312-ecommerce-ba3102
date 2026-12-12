<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\OrderCancelled;
use App\Modules\Notifications\Support\OrderNotificationData;

class SendOrderCancelledEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(OrderCancelled $event): void
    {
        $order = $event->order->loadMissing('user', 'items');

        $this->notifications->send(
            $order->user,
            'order_cancelled',
            OrderNotificationData::fromOrder($order),
        );
    }
}
