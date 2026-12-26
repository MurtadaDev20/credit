<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    @include('partials.theme')
    @include('partials.favicon')
    <title>{{ $header ?? 'بوابة العميل' }} — {{ $tenant->name }} — {{ app(\App\Services\SettingService::class)->platformName() }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen overflow-x-hidden bg-brand-50 dark:bg-gray-950">
    <header class="tenant-header !static !h-auto !py-3">
        <div class="mx-auto flex w-full max-w-4xl flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <div class="flex min-w-0 items-center gap-3">
                <x-market-logo :tenant="$tenant" class="h-10 w-10" />
                <div class="min-w-0">
                    <h1 class="tenant-header-title">{{ $tenant->name }}</h1>
                    <p class="tenant-sidebar-subtitle">{{ app(\App\Services\SettingService::class)->platformName() }}</p>
                </div>
            </div>
            <div class="flex flex-wrap items-center gap-2">
                @auth
                    @if(auth()->user()->isCustomer())
                        <a href="{{ route('portal.markets') }}" class="tenant-btn-outline text-xs">أسواقي</a>
                    @endif
                @endauth
                <x-theme-toggle />
                <a href="{{ route('portal.dashboard', $tenant) }}" class="tenant-btn-outline text-xs">الرئيسية</a>
                <a href="{{ route('portal.statement', $tenant) }}" class="tenant-btn-outline text-xs">كشف الحساب</a>
                <form method="POST" action="{{ route('portal.logout', $tenant) }}">@csrf<button class="tenant-btn-outline text-xs">خروج</button></form>
            </div>
        </div>
    </header>
    <main class="mx-auto w-full max-w-4xl p-3 pb-20 sm:p-4 sm:pb-20">{{ $slot }}</main>
    @livewireScripts
    @include('partials.toast')
    <x-help-bot :audience="\App\Support\HelpBot::audienceFor(auth()->user(), request()->routeIs('portal.*'))" :tenant="$tenant ?? null" />
</body>
</html>
