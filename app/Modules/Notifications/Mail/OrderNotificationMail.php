<?php

namespace App\Modules\Notifications\Mail;

use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

class OrderNotificationMail extends Mailable
{
    public function __construct(
        public string $template,
        public array $data,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->subjectFor($this->template, $this->data));
    }

    public function content(): Content
    {
        return new Content(
            view: 'notifications::emails.notification',
            with: [
                'template' => $this->template,
                'subject' => $this->subjectFor($this->template, $this->data),
                'data' => $this->data,
            ],
        );
    }

    private function subjectFor(string $template, array $data): string
    {
        return match ($template) {
            'order_placed' => 'We received your order',
            'payment_confirmed' => 'Payment receipt for '.($data['order_number'] ?? 'your order'),
            'order_cancelled' => 'Your order was cancelled',
            'order_shipped' => 'Your order has shipped',
            'stock_low' => 'Low stock alert: '.($data['product_name'] ?? 'product'),
            default => 'Update from '.config('app.name'),
        };
    }
}
