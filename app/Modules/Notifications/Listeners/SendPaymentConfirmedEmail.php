<?php

namespace App\Modules\Notifications\Listeners;

use App\Contracts\NotificationServiceInterface;
use App\Events\PaymentConfirmed;
use App\Modules\Notifications\Support\OrderNotificationData;

class SendPaymentConfirmedEmail
{
    public function __construct(private NotificationServiceInterface $notifications) {}

    public function handle(PaymentConfirmed $event): void
    {
        $payment = $event->payment->loadMissing('order.user', 'order.items');
        $order = $payment->order;
        $data = OrderNotificationData::fromOrder($order);
        $data['payment_method'] = $payment->method;
        $data['paid_at'] = $payment->paid_at?->toDayDateTimeString();

        $this->notifications->send($order->user, 'payment_confirmed', $data);
    }
}
