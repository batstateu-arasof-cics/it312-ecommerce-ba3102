<?php

namespace App\Modules\Payments\Services;

use App\Contracts\PaymentServiceInterface;
use App\Events\PaymentConfirmed;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

class PaymentService implements PaymentServiceInterface
{
    public function __construct(private GatewayClient $gateway) {}

    public function createPayment(Order $order, string $method): Payment
    {
        $payment = Payment::create([
            'order_id' => $order->id,
            'method' => $method,
            'status' => Payment::PENDING,
            'amount' => $order->total,
        ]);

        if ($method === 'online') {
            try {
                $checkout = $this->gateway->createCheckout($payment);

                $payment->update([
                    'gateway_reference' => $checkout['id'],
                    'checkout_url' => $checkout['checkout_url'],
                ]);
            } catch (Throwable $e) {
                // Gateway down: the order stays pending and the customer stays on our site.
                Log::warning('Could not create checkout', ['payment' => $payment->id, 'error' => $e->getMessage()]);
            }
        }

        return $payment;
    }

    public function handleWebhook(array $payload): void
    {
        $type = $payload['type'] ?? null;
        $data = $payload['data'] ?? null;
        $statuses = [
            'checkout.paid' => Payment::PAID,
            'checkout.failed' => Payment::FAILED,
        ];

        if (! is_string($type) || ! isset($statuses[$type]) || ! is_array($data)
            || ! isset($data['id'], $data['reference'], $data['amount'], $data['status'])
            || ! is_string($data['id']) || ! is_string($data['reference'])
            || ! is_numeric($data['amount']) || ! is_string($data['status'])) {
            Log::warning('Ignoring malformed or unsupported payment webhook.');

            return;
        }

        $payment = Payment::query()
            ->where('gateway_reference', $data['id'])
            ->first();

        if (! $payment) {
            Log::warning('Ignoring webhook for an unknown payment.', ['gateway_reference' => $data['id']]);

            return;
        }

        $expectedStatus = $statuses[$type];
        $expectedReference = 'PAY-'.$payment->id;
        $amountInCents = (int) round((float) $data['amount'] * 100);
        $expectedAmountInCents = (int) round((float) $payment->amount * 100);

        if ($data['reference'] !== $expectedReference
            || $data['status'] !== ($expectedStatus === Payment::PAID ? 'paid' : 'failed')
            || $amountInCents !== $expectedAmountInCents) {
            Log::warning('Ignoring payment webhook with mismatched payment details.', ['payment_id' => $payment->id]);

            return;
        }

        $confirmedPayment = DB::transaction(function () use ($payment, $expectedStatus): ?Payment {
            $lockedPayment = Payment::query()->lockForUpdate()->findOrFail($payment->id);

            if ($lockedPayment->status !== Payment::PENDING) {
                return null;
            }

            $lockedPayment->update([
                'status' => $expectedStatus,
                'paid_at' => $expectedStatus === Payment::PAID ? now() : null,
            ]);

            return $expectedStatus === Payment::PAID ? $lockedPayment->fresh() : null;
        });

        if ($confirmedPayment) {
            PaymentConfirmed::dispatch($confirmedPayment);
        }
    }
}
