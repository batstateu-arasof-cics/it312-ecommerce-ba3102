@extends('layouts.app')

@section('title', 'Notification log')

@section('content')
<h1 class="text-2xl font-bold mb-6">Notification log</h1>

<form method="GET" class="flex flex-wrap gap-3 mb-6">
    <select name="status" class="border rounded px-3 py-2">
        <option value="">All statuses</option>
        <option value="sent" @selected(request('status') === 'sent')>Sent</option>
        <option value="failed" @selected(request('status') === 'failed')>Failed</option>
    </select>
    <input name="template" value="{{ request('template') }}" placeholder="Template" class="border rounded px-3 py-2">
    <button class="bg-gray-800 text-white rounded px-4 py-2">Filter</button>
</form>

<table class="w-full bg-white rounded shadow text-sm">
    <thead class="text-left border-b">
        <tr>
            <th class="p-3">Date</th>
            <th class="p-3">Recipient</th>
            <th class="p-3">Template</th>
            <th class="p-3">Status</th>
            <th class="p-3">Error</th>
            <th class="p-3"></th>
        </tr>
    </thead>
    <tbody>
        @forelse ($logs as $log)
            <tr class="border-b">
                <td class="p-3">{{ $log->created_at->format('M d, Y H:i') }}</td>
                <td class="p-3">{{ $log->user?->email ?? 'Deleted user' }}</td>
                <td class="p-3">{{ $log->template }}</td>
                <td class="p-3">
                    <span class="rounded px-2 py-1 {{ $log->status === 'failed' ? 'bg-red-100 text-red-800' : 'bg-green-100 text-green-800' }}">
                        {{ $log->status }}
                    </span>
                </td>
                <td class="p-3 text-red-700">{{ $log->error }}</td>
                <td class="p-3 text-right">
                    @if ($log->status === 'failed')
                        <form method="POST" action="{{ route('admin.notifications.resend', $log) }}">
                            @csrf
                            <button class="bg-blue-600 text-white rounded px-3 py-1">Resend</button>
                        </form>
                    @endif
                </td>
            </tr>
        @empty
            <tr><td colspan="6" class="p-6 text-center text-gray-500">No notifications found.</td></tr>
        @endforelse
    </tbody>
</table>

<div class="mt-6">{{ $logs->links() }}</div>
@endsection
