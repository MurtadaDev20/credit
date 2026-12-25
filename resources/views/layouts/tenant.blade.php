<!DOCTYPE html>
<html lang="ar" dir="rtl" x-data="{ dark: localStorage.getItem('theme') === 'dark' }" x-bind:class="{ 'dark': dark }">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta http-equiv="Cache-Control" content="no-cache, no-store, must-revalidate">
    <meta http-equiv="Pragma" content="no-cache">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $header ?? 'لوحة التحكم' }} — {{ $tenant->name ?? config('app.name') }}</title>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @livewireStyles
</head>
<body class="min-h-screen bg-brand-50 font-sans antialiased dark:bg-gray-950" x-data="{ sidebarOpen: false }">
    @php
        $subscriptionService = app(\App\Services\SubscriptionService::class);
        $quotaService = app(\App\Services\TenantQuotaService::class);
        $tenant->loadMissing('subscription.plan');
        $daysRemaining = $subscriptionService->daysRemaining($tenant);
        $showSubscriptionBanner = $subscriptionService->shouldShowBanner($tenant);
        $showCustomerLimitBanner = $quotaService->shouldShowLimitBanner($tenant);
        $settingService = app(\App\Services\SettingService::class);
    @endphp

    @if($showSubscriptionBanner && $daysRemaining !== null)
        <div class="bg-amber-500 px-4 py-2 text-center text-sm font-semibold text-amber-950 dark:bg-amber-600 dark:text-white">
            {{ $settingService->subscriptionBannerMessage($daysRemaining) }}
        </div>
    @endif

    @if($showCustomerLimitBanner)
        <div class="bg-red-600 px-4 py-2 text-center text-sm font-semibold text-white dark:bg-red-700">
            {{ $quotaService->bannerMessage($tenant) }}
        </div>
    @endif

    <div class="flex min-h-screen">
        <aside class="tenant-sidebar"
               :class="sidebarOpen ? 'tenant-sidebar-open' : 'tenant-sidebar-closed'">
            <div class="tenant-sidebar-brand">
                <div class="flex min-w-0 flex-1 items-center gap-3">
                    <div class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-brand-500 text-lg font-bold text-white dark:bg-brand-accent">₡</div>
                    <div class="min-w-0">
                        <p class="tenant-sidebar-title truncate">{{ $tenant->name }}</p>
                        <p class="tenant-sidebar-subtitle">إدارة الأقساط</p>
                    </div>
                </div>
                <button type="button"
                        @click="sidebarOpen = false"
                        class="rounded-lg p-2 text-brand-700 hover:bg-brand-100 lg:hidden dark:text-gray-200 dark:hover:bg-gray-800"
                        aria-label="إغلاق القائمة">✕</button>
            </div>
            <nav class="space-y-1 p-4">
                @php
                    $links = [
                        ['route' => 'tenant.dashboard', 'label' => 'لوحة التحكم'],
                        ['route' => 'tenant.customers.index', 'label' => 'العملاء'],
                        ['route' => 'tenant.contracts.index', 'label' => 'العقود'],
                        ['route' => 'tenant.installments.index', 'label' => 'الأقساط المستحقة'],
                        ['route' => 'tenant.payments.index', 'label' => 'المدفوعات'],
                        ['route' => 'tenant.reports.index', 'label' => 'التقارير'],
                    ];
                @endphp
                @foreach($links as $link)
                    @php $isActive = request()->routeIs(str_replace('.index', '.*', $link['route'])) || request()->routeIs($link['route']); @endphp
                    <a href="{{ route($link['route'], $tenant) }}"
                       @click="sidebarOpen = false"
                       class="tenant-sidebar-link {{ $isActive ? 'tenant-sidebar-link-active' : '' }}">
                        {{ $link['label'] }}
                    </a>
                @endforeach
            </nav>
        </aside>

        <div class="fixed inset-0 z-30 bg-black/50 lg:hidden" x-show="sidebarOpen" x-cloak @click="sidebarOpen = false"></div>

        <div class="flex min-w-0 w-full flex-1 flex-col lg:mr-72">
            <header class="tenant-header">
                <div class="flex items-center gap-3">
                    <button @click="sidebarOpen = !sidebarOpen"
                            class="rounded-lg p-2 text-brand-800 hover:bg-brand-100 lg:hidden dark:text-gray-200 dark:hover:bg-gray-800"
                            aria-label="القائمة">☰</button>
                    <h1 class="tenant-header-title">{{ $header ?? 'لوحة التحكم' }}</h1>
                </div>
                <div class="flex items-center gap-2">
                    <button @click="dark = !dark; localStorage.setItem('theme', dark ? 'dark' : 'light')"
                            class="tenant-btn-outline !py-2 !px-3 text-xs"
                            aria-label="تبديل الوضع">
                        <span x-text="dark ? '☀️' : '🌙'"></span>
                    </button>
                    <form method="POST" action="{{ route('tenant.logout', $tenant) }}">
                        @csrf
                        <button type="submit" class="tenant-btn-outline !py-2 !px-3 text-xs">خروج</button>
                    </form>
                </div>
            </header>

            <main class="flex-1 p-3 sm:p-4 lg:p-8">
                {{ $slot }}
            </main>
        </div>
    </div>
    @livewireScripts
    @include('partials.toast')
</body>
</html>
