<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Admin login — {{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/admin.js'])
</head>
<body class="bg-slate-100 text-slate-900 min-h-screen flex items-center justify-center px-4">
    <form method="POST" action="{{ route('admin.login.store') }}" class="bg-white shadow rounded-lg p-6 w-full max-w-sm space-y-4">
        @csrf
        <h1 class="text-lg font-semibold">Admin login</h1>
        @if ($errors->any())
            <p class="text-sm text-red-700">{{ $errors->first() }}</p>
        @endif
        <label class="block text-sm">
            Email
            <input type="email" name="email" value="{{ old('email') }}" required autofocus class="mt-1 w-full border rounded px-3 py-2">
        </label>
        <label class="block text-sm">
            Password
            <input type="password" name="password" required class="mt-1 w-full border rounded px-3 py-2">
        </label>
        <button type="submit" class="w-full bg-slate-900 text-white rounded py-2">Sign in</button>
    </form>
</body>
</html>
