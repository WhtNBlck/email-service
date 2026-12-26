@extends('admin.layout')

@section('title', 'Applications')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Applications</h1>
    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left border-b">
                <tr>
                    <th class="p-3">Name</th>
                    <th class="p-3">Sender</th>
                    <th class="p-3">Slug</th>
                    <th class="p-3">Key id</th>
                    <th class="p-3">Abilities</th>
                    <th class="p-3">Active</th>
                    <th class="p-3">Last used</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($applications as $application)
                    <tr class="border-b">
                        <td class="p-3">{{ $application->name }}</td>
                        <td class="p-3">
                            @if ($application->from_email || $application->from_name)
                                {{ $application->from_name ? $application->from_name.' <'.$application->from_email.'>' : $application->from_email }}
                            @else
                                &mdash;
                            @endif
                        </td>
                        <td class="p-3">{{ $application->slug }}</td>
                        <td class="p-3">{{ $application->key_id }}</td>
                        <td class="p-3">{{ implode(', ', $application->abilities ?? []) }}</td>
                        <td class="p-3">{{ $application->is_active ? 'yes' : 'no' }}</td>
                        <td class="p-3">{{ $application->last_used_at?->toIso8601String() ?? '—' }}</td>
                    </tr>
                @empty
                    <tr><td class="p-3" colspan="7">No applications.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
@endsection
