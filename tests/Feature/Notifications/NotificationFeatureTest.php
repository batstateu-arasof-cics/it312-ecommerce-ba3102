<?php

namespace Tests\Feature\Notifications;

use App\Models\User;
use App\Modules\Notifications\Mail\NotificationMail;
use App\Modules\Notifications\Models\NotificationLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class NotificationFeatureTest extends TestCase
{
    use RefreshDatabase;

    public function test_order_mail_is_queued_and_logged(): void
    {
        Mail::fake();

        $customer = User::factory()->create();

        app(\App\Contracts\NotificationServiceInterface::class)->send($customer, 'order_placed', [
            'order_number' => 'ORD-TEST',
            'total' => '500.00',
        ]);

        Mail::assertQueued(NotificationMail::class);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_placed',
            'status' => 'sent',
        ]);
    }

    public function test_admin_can_filter_logs_and_resend_failed_mail(): void
    {
        Mail::fake();

        $admin = User::factory()->create(['role' => 'admin']);
        $customer = User::factory()->create();
        $failed = NotificationLog::create([
            'user_id' => $customer->id,
            'template' => 'order_placed',
            'channel' => 'mail',
            'status' => 'failed',
            'data' => ['order_number' => 'ORD-FAIL', 'total' => '100.00'],
            'error' => 'Test delivery error',
        ]);

        $this->actingAs($admin)
            ->get(route('admin.notifications.index', ['status' => 'failed']))
            ->assertOk()
            ->assertSee('Test delivery error');

        $this->actingAs($admin)
            ->post(route('admin.notifications.resend', $failed))
            ->assertRedirect();

        Mail::assertQueued(NotificationMail::class);
        $this->assertDatabaseHas('notification_logs', [
            'user_id' => $customer->id,
            'template' => 'order_placed',
            'status' => 'sent',
        ]);
    }

    public function test_customer_cannot_open_admin_notification_log(): void
    {
        $customer = User::factory()->create(['role' => 'customer']);

        $this->actingAs($customer)
            ->get(route('admin.notifications.index'))
            ->assertForbidden();
    }
}
