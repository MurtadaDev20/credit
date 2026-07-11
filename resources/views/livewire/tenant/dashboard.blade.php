<div>
    <div class="mb-8 grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
        @php
            $cards = [
                ['label' => 'إجمالي الديون', 'value' => number_format($stats['total_debts'], 0).' د.ع', 'color' => 'text-red-600 dark:text-red-400'],
                ['label' => 'عدد العملاء', 'value' => $stats['total_customers'], 'color' => 'text-brand-700 dark:text-brand-300'],
                ['label' => 'حسابات مدينة', 'value' => $stats['total_debt_accounts'], 'color' => 'text-amber-700 dark:text-amber-400'],
                ['label' => 'مشتريات اليوم', 'value' => number_format($stats['daily_purchases'], 0).' د.ع', 'color' => 'text-orange-700 dark:text-orange-400'],
                ['label' => 'مشتريات الشهر', 'value' => number_format($stats['monthly_purchases'], 0).' د.ع', 'color' => 'text-brand-600 dark:text-brand-300'],
                ['label' => 'تحصيل اليوم', 'value' => number_format($stats['daily_payments'], 0).' د.ع', 'color' => 'text-green-700 dark:text-green-400'],
            ];
        @endphp
        @foreach($cards as $card)
            <div class="tenant-card !p-5">
                <p class="tenant-stat-muted">{{ $card['label'] }}</p>
                <p class="text-xl font-bold {{ $card['color'] }}">{{ $card['value'] }}</p>
            </div>
        @endforeach
    </div>

    <div class="grid gap-6 lg:grid-cols-2">
        <div class="tenant-card">
            <h3 class="tenant-section-title mb-4">الديون الشهرية</h3>
            <div class="flex h-48 items-end gap-2">
                @php $max = max(collect($monthlyDebt)->max('total'), 1); @endphp
                @foreach($monthlyDebt as $month)
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <div class="w-full rounded-t-lg bg-brand-500 dark:bg-brand-accent" style="height: {{ max(($month['total'] / $max) * 100, 4) }}%" title="{{ number_format($month['total'], 0) }} د.ع"></div>
                        <span class="text-[10px] text-brand-600 dark:text-gray-400">{{ $month['month'] }}</span>
                    </div>
                @endforeach
            </div>
        </div>

        <div class="tenant-card">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="tenant-section-title">أعلى المدينين</h3>
                <a href="{{ route('tenant.customers.index', $tenant) }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-accent">عرض الكل</a>
            </div>
            @if($topDebtors->isEmpty())
                <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد ديون حالياً</p>
            @else
                <div class="space-y-3">
                    @foreach($topDebtors as $customer)
                        <div class="flex flex-col gap-2 tenant-surface-muted px-4 py-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="min-w-0">
                                <p class="truncate font-semibold text-brand-900 dark:text-white">{{ $customer->name }}</p>
                                <p class="text-xs text-brand-600 dark:text-gray-400" dir="ltr">{{ $customer->phone ?? '—' }}</p>
                            </div>
                            <span class="shrink-0 font-bold text-red-600 dark:text-red-400">{{ number_format((int) $customer->balance, 0) }} د.ع</span>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>
    </div>

    @if($recentDebts->isNotEmpty())
        <div class="tenant-card mt-6">
            <h3 class="tenant-section-title mb-4">آخر المشتريات</h3>
            <div class="space-y-2">
                @foreach($recentDebts as $debt)
                    <div class="flex flex-col gap-2 tenant-surface-muted px-4 py-2 sm:flex-row sm:items-center sm:justify-between">
                        <span class="min-w-0 text-sm text-brand-900 dark:text-gray-200">{{ $debt->customer->name }} — {{ $debt->description }}</span>
                        <span class="shrink-0 font-semibold text-red-600 dark:text-red-400">{{ number_format($debt->total, 0) }} د.ع</span>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <div class="mt-6 grid gap-4 sm:grid-cols-2">
        <a href="{{ route('tenant.customers.create', $tenant) }}" class="tenant-card flex items-center gap-3 !p-4 transition hover:shadow-lg dark:hover:border-brand-accent/40">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-accent text-white">+</div>
            <span class="font-semibold text-brand-900 dark:text-white">عميل جديد</span>
        </a>
        <a href="{{ route('tenant.reports.index', $tenant) }}" class="tenant-card flex items-center gap-3 !p-4 transition hover:shadow-lg dark:hover:border-brand-accent/40">
            <div class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-500 text-white">📊</div>
            <span class="font-semibold text-brand-900 dark:text-white">التقارير</span>
        </a>
    </div>
</div>
