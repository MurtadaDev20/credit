@use('App\Support\Money')
<div>
    <div class="mb-6 flex flex-col gap-3 sm:flex-row sm:items-center">
        <input type="search" wire:model.live.debounce.300ms="search" class="tenant-input w-full sm:max-w-sm" placeholder="بحث برقم العقد أو الاسم أو الهاتف..." aria-label="بحث">
        <select wire:model.live="status" class="tenant-input w-full sm:w-40" aria-label="الحالة">
            <option value="">كل الحالات</option>
            @foreach($statuses as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach
        </select>
        <a href="{{ route('tenant.contracts.create', $tenant) }}" data-tour="add-contract" class="tenant-btn-primary w-full text-center sm:mr-auto sm:w-auto">+ عقد أقساط جديد</a>
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <div class="tenant-mobile-list">
            @forelse($contracts as $contract)
                <a href="{{ route('tenant.contracts.show', [$tenant, $contract]) }}" class="tenant-mobile-list-item block" wire:key="m-{{ $contract->id }}">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <p class="truncate font-semibold text-brand-900 dark:text-white">{{ $contract->customer->name }}</p>
                            <p class="text-xs text-brand-600 dark:text-gray-400"><bdi>{{ $contract->contract_number }}</bdi> — <bdi>{{ $contract->contract_date->format('Y-m-d') }}</bdi></p>
                        </div>
                        @include('partials.contract-status', ['status' => $contract->status])
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300">المتبقي: <strong>{{ Money::format($contract->remaining()) }}</strong> من {{ Money::format($contract->total_price) }}</p>
                    @if($contract->status !== \App\Enums\ContractStatus::Cancelled)@include('partials.paid-progress', ['percent' => $contract->paidPercent()])@endif
                </a>
            @empty
                <p class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد عقود</p>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr><th>العقد</th><th>العميل</th><th>الإجمالي</th><th>المتبقي</th><th>السداد</th><th>الحالة</th><th><span class="sr-only">الإجراءات</span></th></tr></thead>
                <tbody>
                    @forelse($contracts as $contract)
                        <tr wire:key="d-{{ $contract->id }}">
                            <td><bdi class="font-semibold">{{ $contract->contract_number }}</bdi><br><span class="text-xs">{{ $contract->contract_date->format('Y-m-d') }}</span></td>
                            <td>{{ $contract->customer->name }}</td>
                            <td>{{ Money::format($contract->total_price) }}</td>
                            <td class="font-bold">{{ Money::format($contract->remaining()) }}</td>
                            <td>@if($contract->status !== \App\Enums\ContractStatus::Cancelled)@include('partials.paid-progress', ['percent' => $contract->paidPercent()])@else — @endif</td>
                            <td>@include('partials.contract-status', ['status' => $contract->status])</td>
                            <td><a href="{{ route('tenant.contracts.show', [$tenant, $contract]) }}" class="tenant-btn-outline !px-3 !py-1.5 text-xs">عرض</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="7" class="py-12 text-center text-gray-500 dark:text-gray-400">لا توجد عقود</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($contracts->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $contracts->links() }}</div>@endif
    </div>
</div>
