@use('App\Support\Money')
@use('App\Enums\ContractStatus')
<div class="space-y-4">
    <div>
        <p class="font-bold text-brand-900 dark:text-white">{{ $customer->name }}</p>
        <p class="text-sm text-brand-600 dark:text-gray-400"><bdi>{{ $customer->phone }}</bdi></p>
    </div>

    <div class="grid gap-3 sm:grid-cols-3">
        <div class="tenant-card !p-4">
            <p class="tenant-stat-muted">المتبقي عليك</p>
            <p class="text-xl font-bold text-brand-900 dark:text-white">{{ Money::format($customer->balance) }}</p>
            @if($legacyBalance > 0)<p class="mt-1 text-xs text-brand-600 dark:text-gray-400">منها رصيد سابق {{ Money::format($legacyBalance) }}</p>@endif
        </div>
        <div class="tenant-card !p-4">
            <p class="tenant-stat-muted">القسط القادم</p>
            @if($nextInstallment)
                <p class="text-xl font-bold text-brand-900 dark:text-white">{{ Money::format($nextInstallment->remaining()) }}</p>
                <p class="mt-1 text-xs text-brand-600 dark:text-gray-400">{{ $nextInstallment->due_date->isToday() ? 'مستحق اليوم' : 'بتاريخ' }} <bdi>{{ $nextInstallment->due_date->format('Y-m-d') }}</bdi></p>
            @else
                <p class="text-sm text-gray-500 dark:text-gray-400">لا يوجد قسط قادم</p>
            @endif
        </div>
        <div class="tenant-card !p-4">
            <p class="tenant-stat-muted">المتأخر</p>
            <p class="text-xl font-bold {{ $overdueCount > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ Money::format($overdueAmount) }}</p>
            @if($overdueCount > 0)<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $overdueCount }} قسط متأخر</p>@endif
        </div>
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <h2 class="tenant-section-title border-b border-brand-200 px-4 py-3 dark:border-gray-700">عقودي</h2>
        <div class="divide-y divide-brand-100 dark:divide-gray-700">
            @forelse($contracts as $contract)
                <a href="{{ route('portal.contracts.show', [$tenant, $contract]) }}" wire:key="c-{{ $contract->id }}" class="block space-y-2 px-4 py-3 transition hover:bg-brand-50 dark:hover:bg-gray-800">
                    <div class="flex items-center justify-between gap-3">
                        <div>
                            <p class="font-semibold text-brand-900 dark:text-white"><bdi>{{ $contract->contract_number }}</bdi> @include('partials.contract-status', ['status' => $contract->status])</p>
                            <p class="mt-1 text-xs text-brand-600 dark:text-gray-400"><bdi>{{ $contract->contract_date->format('Y-m-d') }}</bdi>، {{ $contract->installments_count }} قسط {{ $contract->frequency->label() }}</p>
                        </div>
                        <div class="shrink-0 text-left">
                            <p class="tenant-stat-muted">المتبقي</p>
                            <p class="font-bold text-brand-900 dark:text-white">{{ Money::format($contract->remaining()) }}</p>
                        </div>
                    </div>
                    @if($contract->status !== ContractStatus::Cancelled)@include('partials.paid-progress', ['percent' => $contract->paidPercent()])@endif
                </a>
            @empty
                <p class="p-8 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد عقود</p>
            @endforelse
        </div>
        @if($contracts->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $contracts->links() }}</div>@endif
    </div>
</div>
