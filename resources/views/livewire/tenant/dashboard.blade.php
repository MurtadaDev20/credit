@use('App\Support\Money')
<div>
    @php
        $due = fn (string $tab) => route('tenant.installments.index', ['tenant' => $tenant, 'tab' => $tab]);
        $cards = [
            ['totals' => true, 'label' => 'إجمالي المتبقي', 'value' => Money::format($stats['total_remaining']), 'color' => 'text-brand-900 dark:text-white', 'url' => route('tenant.customers.index', $tenant)],
            ['label' => 'متأخر ('.number_format($stats['overdue_count']).' قسط)', 'value' => Money::format($stats['overdue_amount']), 'color' => 'text-red-600 dark:text-red-400', 'url' => $due('overdue')],
            ['label' => 'مستحق اليوم', 'value' => Money::format($stats['due_today']), 'color' => 'text-amber-700 dark:text-amber-400', 'url' => $due('today')],
            ['totals' => true, 'label' => 'مستحق هذا الشهر', 'value' => Money::format($stats['due_this_month']), 'color' => 'text-brand-700 dark:text-brand-300', 'url' => route('tenant.reports.index', $tenant)],
            ['label' => 'تحصيل اليوم', 'value' => Money::format($stats['collected_today']), 'color' => 'text-green-700 dark:text-green-400', 'url' => route('tenant.payments.index', $tenant)],
            ['totals' => true, 'label' => 'تحصيل هذا الشهر', 'value' => Money::format($stats['collected_this_month']), 'color' => 'text-green-700 dark:text-green-400', 'url' => route('tenant.reports.index', ['tenant' => $tenant, 'tab' => 'collections'])],
            ['label' => 'العقود النشطة', 'value' => number_format($stats['active_contracts']), 'color' => 'text-brand-700 dark:text-brand-300', 'url' => route('tenant.contracts.index', ['tenant' => $tenant, 'status' => 'active'])],
            ['label' => 'عدد العملاء', 'value' => number_format($stats['total_customers']), 'color' => 'text-brand-700 dark:text-brand-300', 'url' => route('tenant.customers.index', $tenant)],
        ];
        $cards = array_filter($cards, fn (array $card): bool => $showTotals || empty($card['totals']));
    @endphp
    <div class="mb-6 grid grid-cols-2 gap-3 sm:gap-4 xl:grid-cols-4" data-tour="summary">
        @foreach($cards as $card)
            <a href="{{ $card['url'] }}" class="tenant-card !p-4 transition hover:shadow-lg dark:hover:border-brand-accent/40 sm:!p-5 dark:border-gray-700">
                <p class="tenant-stat-muted">{{ $card['label'] }}</p>
                <p class="text-base font-bold sm:text-xl {{ $card['color'] }}">{{ $card['value'] }}</p>
            </a>
        @endforeach
    </div>

    <div class="grid gap-6 {{ $showTotals ? 'lg:grid-cols-2' : '' }}">
        @if($showTotals)
        <div class="tenant-card">
            <h3 class="tenant-section-title mb-4">التحصيل الشهري</h3>
            <div class="flex h-48 gap-2">
                @php $max = max(collect($monthlyCollections)->max('total'), 1); @endphp
                @foreach($monthlyCollections as $month)
                    <div class="flex flex-1 flex-col items-center gap-1">
                        <div class="flex w-full flex-1 items-end">
                            <div class="w-full rounded-t-lg bg-brand-500 dark:bg-brand-accent" style="height: {{ max(($month['total'] / $max) * 100, 2) }}%" title="{{ Money::format($month['total']) }}"></div>
                        </div>
                        <span class="text-center text-[10px] text-brand-600 dark:text-gray-400">{{ $month['month'] }}</span>
                        <span class="sr-only">{{ Money::format($month['total']) }}</span>
                    </div>
                @endforeach
            </div>
        </div>
        @endif

        <div class="tenant-card">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="tenant-section-title">أكثر العملاء تأخراً</h3>
                <a href="{{ $due('overdue') }}" class="text-xs font-semibold text-brand-600 hover:underline dark:text-brand-accent">عرض الكل</a>
            </div>
            <div class="space-y-3">
                @forelse($overdueCustomers as $row)
                    <a href="{{ route('tenant.customers.show', [$tenant, $row->customer_id]) }}" class="tenant-surface-muted flex items-center justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-brand-900 dark:text-white">{{ $row->customer?->name }}</p>
                            <p class="text-xs text-brand-600 dark:text-gray-400">{{ $row->overdue_count }} قسط، أقدمها <bdi>{{ $row->oldest_due_date->format('Y-m-d') }}</bdi></p>
                        </div>
                        <span class="shrink-0 font-bold text-red-600 dark:text-red-400">{{ Money::format($row->overdue_amount) }}</span>
                    </a>
                @empty
                    <p class="py-8 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد أقساط متأخرة</p>
                @endforelse
            </div>
        </div>
    </div>

    <div class="mt-6 grid gap-4 sm:grid-cols-3">
        @foreach([
            ['tenant.contracts.create', 'عقد أقساط جديد'],
            ['tenant.customers.create', 'عميل جديد'],
            ['tenant.payments.create', 'تسجيل دفعة'],
        ] as [$route, $label])
            <a href="{{ route($route, $tenant) }}" class="tenant-card flex items-center gap-3 !p-4 transition hover:shadow-lg dark:hover:border-brand-accent/40 dark:border-gray-700">
                <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-brand-accent text-brand-900 dark:text-gray-950" aria-hidden="true">+</span>
                <span class="font-semibold text-brand-900 dark:text-white">{{ $label }}</span>
            </a>
        @endforeach
    </div>
</div>
