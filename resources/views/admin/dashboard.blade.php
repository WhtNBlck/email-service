@extends('admin.layout')

@section('title', 'Status')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Status</h1>
    <section class="bg-white rounded-lg shadow p-4 mb-4">
        <h2 class="font-medium mb-2">Test email</h2>
        <p class="text-sm text-slate-600 mb-3">Sends one message through the configured provider. Accepted means the provider took it, not that it was delivered.</p>
        @if (session('test_email'))
            <p class="text-sm text-green-800 mb-3">{{ session('test_email') }}</p>
        @endif
        @error('to')
            <p class="text-sm text-red-700 mb-3">{{ $message }}</p>
        @enderror
        <form method="POST" action="{{ route('admin.test-email') }}" class="flex flex-wrap items-end gap-3">
            @csrf
            <label class="text-sm">
                Recipient
                <input type="email" name="to" value="{{ old('to', config('email.test_recipient')) }}" placeholder="name@example.com" class="mt-1 block border rounded px-3 py-2">
            </label>
            <button type="submit" class="bg-slate-900 text-white rounded px-4 py-2 text-sm">Send test email</button>
        </form>
    </section>
    <div id="admin-status" data-admin-status class="grid gap-4 md:grid-cols-2">
        <section class="bg-white rounded-lg shadow p-4">
            <h2 class="font-medium mb-2">Health</h2>
            <dl class="text-sm space-y-1">
                <div class="flex justify-between"><dt>Service</dt><dd data-field="service">{{ $health['service'] }}</dd></div>
                <div class="flex justify-between"><dt>Status</dt><dd data-field="status">{{ $health['status'] }}</dd></div>
                <div class="flex justify-between"><dt>API</dt><dd data-field="api_version">{{ $health['api_version'] }}</dd></div>
                <div class="flex justify-between"><dt>Database</dt><dd data-field="database">{{ $health['database'] }}</dd></div>
                <div class="flex justify-between"><dt>Provider</dt><dd data-field="provider">{{ $health['provider'] }}</dd></div>
                <div class="flex justify-between"><dt>Time</dt><dd data-field="time">{{ $health['time'] }}</dd></div>
            </dl>
        </section>
        <section class="bg-white rounded-lg shadow p-4">
            <h2 class="font-medium mb-2">Counts</h2>
            <dl class="text-sm space-y-1">
                <div class="flex justify-between"><dt>Applications</dt><dd data-field="applications">{{ $stats['applications'] }}</dd></div>
                <div class="flex justify-between"><dt>Templates</dt><dd data-field="templates">{{ $stats['templates'] }}</dd></div>
                <div class="flex justify-between"><dt>Queue backlog</dt><dd data-field="queue_backlog">{{ $stats['queue_backlog'] }}</dd></div>
                <div class="flex justify-between"><dt>Failed jobs</dt><dd data-field="failed_jobs">{{ $stats['failed_jobs'] }}</dd></div>
                <div class="flex justify-between"><dt>Stale processing</dt><dd data-field="stale_processing">{{ $stats['stale_processing'] }}</dd></div>
                <div class="flex justify-between"><dt>Oldest pending (seconds)</dt><dd data-field="oldest_pending_age_seconds">{{ $stats['oldest_pending_age_seconds'] ?? '—' }}</dd></div>
            </dl>
        </section>
        <section class="bg-white rounded-lg shadow p-4 md:col-span-2">
            <h2 class="font-medium mb-2">Deliveries by status</h2>
            <ul class="text-sm grid grid-cols-2 md:grid-cols-3 gap-2">
                @foreach ($stats['deliveries_by_status'] as $status => $count)
                    <li class="flex justify-between border rounded px-3 py-2">
                        <span>{{ $status }}</span>
                        <span data-status="{{ $status }}">{{ $count }}</span>
                    </li>
                @endforeach
            </ul>
        </section>
    </div>
@endsection
