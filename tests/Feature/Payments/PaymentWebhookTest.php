<?php

namespace Tests\Feature\Payments;

use App\Contracts\PaymentServiceInterface;
use App\Models\User;
use App\Modules\Notifications\Mail\OrderNotificationMail;
use App\Modules\Orders\Models\Order;
use App\Modules\Payments\Gateway\GatewayClient;
use App\Modules\Payments\Models\Payment;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as ClientRequest;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PaymentWebhookTest extends TestCase
{
    use RefreshDatabase;

    public function test_online_checkout_saves_the_gateway_session(): void
    {
        $order = $this->createOrder($this->createUser());
        $checkoutUrl = 'http://localhost:9000/pay/cs_test_123';

        Http::fake([
            config('services.payment_gateway.url').'/v1/checkouts' => Http::response([
                'id' => 'cs_test_123',
                'checkout_url' => $checkoutUrl,
                'status' => 'open',
            ], 201),
        ]);

        $payment = app(PaymentServiceInterface::class)->createPayment($order, 'online');

        $this->assertSame('cs_test_123', $payment->fresh()->gateway_reference);
        $this->assertSame($checkoutUrl, $payment->fresh()->checkout_url);
        Http::assertSent(fn (ClientRequest $request): bool => $request->url() === config('services.payment_gateway.url').'/v1/checkouts'
            && $request->hasHeader('Authorization', 'Bearer sk_test_mock')
            && (float) $request['amount'] === 42.0
        );
    }

    public function test_signed_paid_webhook_confirms_payment_and_sends_receipt_once(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $payment = $this->createPayment($order);
        $payload = $this->payloadFor($payment, 'checkout.paid', 'paid');

        $this->postSignedWebhook($payload)->assertOk();
        $this->postSignedWebhook($payload)->assertOk();

        $this->assertSame(Payment::PAID, $payment->fresh()->status);
        $this->assertNotNull($payment->fresh()->paid_at);
        $this->assertSame(Order::PAID, $order->fresh()->status);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'payment_confirmed',
            'status' => 'sent',
        ]);
        Mail::assertSentTimes(OrderNotificationMail::class, 1);
        Mail::assertSent(OrderNotificationMail::class, fn (OrderNotificationMail $mail): bool => $mail->hasTo($customer->email)
            && $mail->template === 'payment_confirmed');
    }

    public function test_webhook_rejects_an_invalid_signature_without_changing_payment(): void
    {
        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $payment = $this->createPayment($order);
        $body = json_encode($this->payloadFor($payment, 'checkout.paid', 'paid'), JSON_THROW_ON_ERROR);

        $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_MOCK_SIGNATURE' => 'invalid',
        ], $body)->assertUnauthorized();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    public function test_failed_webhook_updates_payment_without_sending_a_receipt(): void
    {
        Mail::fake();

        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $payment = $this->createPayment($order);

        $this->postSignedWebhook($this->payloadFor($payment, 'checkout.failed', 'failed'))->assertOk();

        $this->assertSame(Payment::FAILED, $payment->fresh()->status);
        $this->assertNull($payment->fresh()->paid_at);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
        Mail::assertNothingSent();
    }

    public function test_webhook_rejects_mismatched_amount(): void
    {
        $customer = $this->createUser();
        $order = $this->createOrder($customer);
        $payment = $this->createPayment($order);
        $payload = $this->payloadFor($payment, 'checkout.paid', 'paid');
        $payload['data']['amount'] = 999;

        $this->postSignedWebhook($payload)->assertOk();

        $this->assertSame(Payment::PENDING, $payment->fresh()->status);
        $this->assertSame(Order::PENDING, $order->fresh()->status);
    }

    private function postSignedWebhook(array $payload)
    {
        $body = json_encode($payload, JSON_THROW_ON_ERROR);
        $signature = app(GatewayClient::class)->expectedSignature($body);

        return $this->call('POST', route('payments.webhook'), [], [], [], [
            'CONTENT_TYPE' => 'application/json',
            'HTTP_ACCEPT' => 'application/json',
            'HTTP_X_MOCK_SIGNATURE' => $signature,
        ], $body);
    }

    private function payloadFor(Payment $payment, string $type, string $status): array
    {
        return [
            'type' => $type,
            'data' => [
                'id' => $payment->gateway_reference,
                'reference' => 'PAY-'.$payment->id,
                'amount' => (float) $payment->amount,
                'status' => $status,
            ],
        ];
    }

    private function createUser(): User
    {
        return User::create([
            'name' => 'Customer',
            'email' => 'customer@example.test',
            'password' => 'password',
            'role' => 'customer',
        ]);
    }

    private function createOrder(User $customer): Order
    {
        return Order::create([
            'user_id' => $customer->id,
            'status' => Order::PENDING,
            'subtotal' => 42,
            'discount' => 0,
            'shipping_fee' => 0,
            'total' => 42,
        ]);
    }

    private function createPayment(Order $order): Payment
    {
        return Payment::create([
            'order_id' => $order->id,
            'method' => 'online',
            'status' => Payment::PENDING,
            'amount' => 42,
            'gateway_reference' => 'cs_test_'.$order->id,
        ]);
    }
}
