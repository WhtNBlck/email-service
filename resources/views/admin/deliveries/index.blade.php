@extends('admin.layout')

@section('title', 'Deliveries')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Deliveries</h1>
    <form method="GET" class="flex flex-wrap gap-3 mb-4 text-sm">
        <select name="status" class="border rounded px-2 py-1">
            <option value="">All statuses</option>
            @foreach ($statuses as $status)
                <option value="{{ $status->value }}" @selected($filterStatus === $status->value)>{{ $status->value }}</option>
            @endforeach
        </select>
        <select name="application_id" class="border rounded px-2 py-1">
            <option value="">All applications</option>
            @foreach ($applications as $application)
                <option value="{{ $application->id }}" @selected($filterApplicationId === $application->id)>{{ $application->name }}</option>
            @endforeach
        </select>
        <button class="bg-slate-900 text-white rounded px-3 py-1">Filter</button>
    </form>
    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left border-b">
                <tr>
                    <th class="p-3">ID</th>
                    <th class="p-3">Application</th>
                    <th class="p-3">To</th>
                    <th class="p-3">Subject</th>
                    <th class="p-3">Status</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($deliveries as $delivery)
                    <tr class="border-b">
                        <td class="p-3"><a class="underline" href="{{ route('admin.deliveries.show', $delivery) }}">{{ $delivery->id }}</a></td>
                        <td class="p-3">{{ $delivery->application?->name }}</td>
                        <td class="p-3">{{ $delivery->to_email }}</td>
                        <td class="p-3">{{ $delivery->subject }}</td>
                        <td class="p-3">{{ $delivery->status->value }}</td>
                    </tr>
                @empty
                    <tr><td class="p-3" colspan="5">No deliveries.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $deliveries->links() }}</div>
@endsection
