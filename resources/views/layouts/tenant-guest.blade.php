<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    @include('partials.theme')
    @include('partials.favicon')
    <title>تسجيل الدخول — {{ $tenant->name }} — {{ app(\App\Services\SettingService::class)->platformName() }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-brand-50 font-sans dark:bg-gray-950">
    <x-theme-toggle class="!fixed left-4 top-4 z-20" />
    {{ $slot }}
    @livewireScripts
    @include('partials.toast')
    <x-help-bot :audience="\App\Support\HelpBot::audienceFor(auth()->user(), request()->routeIs('portal.*'))" :tenant="$tenant ?? null" />
</body>
</html>
