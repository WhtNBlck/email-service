@extends('admin.layout')

@section('title', 'Delivery '.$delivery->id)

@section('content')
    <h1 class="text-xl font-semibold mb-4">Delivery {{ $delivery->id }}</h1>
    <dl class="bg-white rounded-lg shadow p-4 text-sm grid gap-2 md:grid-cols-2 mb-6">
        <div><dt class="text-slate-500">Application</dt><dd>{{ $delivery->application?->name }}</dd></div>
        <div><dt class="text-slate-500">Status</dt><dd>{{ $delivery->status->value }}</dd></div>
        <div><dt class="text-slate-500">To</dt><dd>{{ $delivery->to_email }}</dd></div>
        <div><dt class="text-slate-500">Subject</dt><dd>{{ $delivery->subject }}</dd></div>
        <div><dt class="text-slate-500">Provider</dt><dd>{{ $delivery->provider ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Provider message id</dt><dd>{{ $delivery->provider_message_id ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Error code</dt><dd>{{ $delivery->last_error_code ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Error message</dt><dd>{{ $delivery->last_error_message ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Queued</dt><dd>{{ $delivery->queued_at?->toIso8601String() ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Processing</dt><dd>{{ $delivery->processing_at?->toIso8601String() ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Submitted</dt><dd>{{ $delivery->submitted_at?->toIso8601String() ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Delivered</dt><dd>{{ $delivery->delivered_at?->toIso8601String() ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Bounced</dt><dd>{{ $delivery->bounced_at?->toIso8601String() ?? '—' }}</dd></div>
        <div><dt class="text-slate-500">Failed</dt><dd>{{ $delivery->failed_at?->toIso8601String() ?? '—' }}</dd></div>
    </dl>
    <h2 class="font-medium mb-2">Events</h2>
    <ol class="bg-white rounded-lg shadow divide-y text-sm">
        @forelse ($delivery->events as $event)
            <li class="p-3">
                <span class="font-medium">{{ $event->event_type }}</span>
                <span class="text-slate-500">{{ $event->occurred_at?->toIso8601String() }}</span>
            </li>
        @empty
            <li class="p-3">No events.</li>
        @endforelse
    </ol>
@endsection
