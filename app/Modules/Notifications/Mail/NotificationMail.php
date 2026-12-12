<?php

namespace App\Modules\Notifications\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class NotificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $template,
        public array $data = [],
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->notificationSubject(),
        );
    }

    public function content(): Content
    {
        return new Content(
            view: view()->exists('notifications::emails.'.$this->template)
                ? 'notifications::emails.'.$this->template
                : 'notifications::emails.notification',
            with: $this->data,
        );
    }

    private function notificationSubject(): string
    {
        return match ($this->template) {
            'order_placed' => 'We received your order',
            'payment_confirmed' => 'Payment confirmed',
            'order_cancelled' => 'Your order was cancelled',
            'order_shipped' => 'Your order was shipped',
            'stock_low' => 'Low stock alert',
            default => 'Update from '.config('app.name'),
        };
    }
}
