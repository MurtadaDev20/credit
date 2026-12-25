<!DOCTYPE html>
<html lang="ar" dir="rtl" x-data="{ dark: localStorage.getItem('theme') === 'dark' }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <title>{{ $header ?? 'بوابة العميل' }} — {{ $tenant->name }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen overflow-x-hidden bg-brand-50 dark:bg-gray-950">
    <header class="tenant-header !static !h-auto !py-3">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <h1 class="tenant-header-title">{{ $tenant->name }}</h1>
            <div class="flex flex-wrap items-center gap-2">
                @auth
                    @if(auth()->user()->isCustomer())
                        <a href="{{ route('portal.markets') }}" class="tenant-btn-outline text-xs">أسواقي</a>
                    @endif
                @endauth
                <button @click="dark = !dark; localStorage.setItem('theme', dark ? 'dark' : 'light')"
                        class="tenant-btn-outline !py-2 !px-3 text-xs">
                    <span x-text="dark ? '☀️' : '🌙'"></span>
                </button>
                <a href="{{ route('portal.dashboard', $tenant) }}" class="tenant-btn-outline text-xs">الرئيسية</a>
                <a href="{{ route('portal.statement', $tenant) }}" class="tenant-btn-outline text-xs">كشف الحساب</a>
                <form method="POST" action="{{ route('portal.logout', $tenant) }}">@csrf<button class="tenant-btn-outline text-xs">خروج</button></form>
            </div>
        </div>
    </header>
    <main class="mx-auto w-full max-w-4xl p-3 sm:p-4">{{ $slot }}</main>
    @livewireScripts
    @include('partials.toast')
</body>
</html>
