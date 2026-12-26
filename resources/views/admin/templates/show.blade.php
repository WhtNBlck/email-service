@extends('admin.layout')

@section('title', $template->name)

@section('content')
    <h1 class="text-xl font-semibold mb-4">{{ $template->name }}</h1>
    <dl class="bg-white rounded-lg shadow p-4 text-sm grid gap-2">
        <div><dt class="text-slate-500">Application</dt><dd>{{ $template->application?->name }}</dd></div>
        <div><dt class="text-slate-500">Slug</dt><dd>{{ $template->slug }}</dd></div>
        <div><dt class="text-slate-500">Subject</dt><dd>{{ $template->subject }}</dd></div>
        <div><dt class="text-slate-500">Active</dt><dd>{{ $template->is_active ? 'yes' : 'no' }}</dd></div>
        <div><dt class="text-slate-500">Variables</dt><dd>{{ implode(', ', array_keys($template->variables ?? [])) ?: '—' }}</dd></div>
    </dl>
    <p class="mt-4 text-sm text-slate-600">HTML and text bodies are omitted from this read-only view.</p>
@endsection
