<?php

namespace App\Modules\Notifications\Http\Controllers;

use App\Contracts\NotificationServiceInterface;
use App\Http\Controllers\Controller;
use App\Modules\Notifications\Models\NotificationLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class NotificationLogController extends Controller
{
    public function index(Request $request): View
    {
        $logs = NotificationLog::with('user')
            ->when($request->filled('status'), fn ($query) => $query->where('status', (string) $request->string('status')))
            ->when($request->filled('template'), fn ($query) => $query->where('template', 'like', '%'.(string) $request->string('template').'%'))
            ->latest()
            ->paginate(20)
            ->withQueryString();

        return view('notifications::admin.index', compact('logs'));
    }

    public function resend(NotificationLog $notification, NotificationServiceInterface $notifications): RedirectResponse
    {
        $user = $notification->user;

        if (! $user) {
            return back()->with('error', 'Cannot resend this notification because the user no longer exists.');
        }

        $notifications->send($user, $notification->template, $notification->data ?? []);

        return back()->with('success', 'Notification queued for resend.');
    }
}
