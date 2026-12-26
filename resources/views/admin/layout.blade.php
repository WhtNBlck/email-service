<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Admin') — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen">
    <header class="bg-slate-900 text-white">
        <div class="max-w-6xl mx-auto px-4 py-3 flex items-center justify-between gap-4">
            <a href="{{ route('admin.dashboard') }}" class="font-semibold">Email Service</a>
            <nav class="flex flex-wrap gap-4 text-sm">
                <a href="{{ route('admin.dashboard') }}">Status</a>
                <a href="{{ route('admin.deliveries.index') }}">Deliveries</a>
                <a href="{{ route('admin.applications.index') }}">Applications</a>
                <a href="{{ route('admin.templates.index') }}">Templates</a>
            </nav>
            <form method="POST" action="{{ route('admin.logout') }}">
                @csrf
                <button type="submit" class="text-sm underline">Log out</button>
            </form>
        </div>
    </header>
    <main class="max-w-6xl mx-auto px-4 py-6">
        @yield('content')
    </main>
</body>
</html>
