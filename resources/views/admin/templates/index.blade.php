@extends('admin.layout')

@section('title', 'Templates')

@section('content')
    <h1 class="text-xl font-semibold mb-4">Templates</h1>
    <div class="bg-white rounded-lg shadow overflow-x-auto">
        <table class="w-full text-sm">
            <thead class="text-left border-b">
                <tr>
                    <th class="p-3">Name</th>
                    <th class="p-3">Slug</th>
                    <th class="p-3">Application</th>
                    <th class="p-3">Active</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($templates as $template)
                    <tr class="border-b">
                        <td class="p-3"><a class="underline" href="{{ route('admin.templates.show', $template) }}">{{ $template->name }}</a></td>
                        <td class="p-3">{{ $template->slug }}</td>
                        <td class="p-3">{{ $template->application?->name }}</td>
                        <td class="p-3">{{ $template->is_active ? 'yes' : 'no' }}</td>
                    </tr>
                @empty
                    <tr><td class="p-3" colspan="4">No templates.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div class="mt-4">{{ $templates->links() }}</div>
@endsection
