@use('App\Support\Money')
<div>
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="tenant-tabs" role="tablist" data-tour="due-tabs">
            @foreach($tabs as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $tab === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" class="tenant-tab {{ $tab === $key ? 'tenant-tab-active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        <input type="search" wire:model.live.debounce.300ms="search" class="tenant-input w-full sm:max-w-sm" placeholder="بحث بالاسم أو الهاتف..." aria-label="بحث">
    </div>

    <p class="mb-3 text-sm text-brand-700 dark:text-gray-300">
        عدد الأقساط: <strong>{{ number_format($count) }}</strong> — المبلغ: <strong>{{ Money::format($amount) }}</strong>
        @if($tab === 'week')<span class="text-xs">(من اليوم ولمدة 7 أيام)</span>@endif
    </p>

    <div class="tenant-card overflow-hidden !p-0">
        <div class="divide-y divide-brand-100 dark:divide-gray-700">
            @forelse($installments as $installment)
                @php $reminder = $this->reminderLink($installment); @endphp
                <article class="flex flex-col gap-3 p-4 md:flex-row md:items-center md:justify-between" wire:key="i-{{ $installment->id }}">
                    <div class="min-w-0">
                        <p class="flex flex-wrap items-center gap-2">
                            <a href="{{ route('tenant.customers.show', [$tenant, $installment->customer]) }}" class="font-semibold text-brand-900 hover:underline dark:text-white">{{ $installment->customer->name }}</a>
                            @include('partials.installment-status', ['status' => $installment->status()])
                        </p>
                        <p class="mt-1 text-xs text-brand-600 dark:text-gray-400">
                            <bdi>{{ $installment->customer->phone ?? 'بلا هاتف' }}</bdi> —
                            <a href="{{ route('tenant.contracts.show', [$tenant, $installment->contract]) }}" class="hover:underline"><bdi>{{ $installment->contract->contract_number }}</bdi></a> —
                            القسط {{ $installment->number }} — <bdi>{{ $installment->due_date->format('Y-m-d') }}</bdi>
                        </p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <strong class="ml-2 text-brand-900 dark:text-white">{{ Money::format($installment->remaining()) }}</strong>
                        <a href="{{ route('tenant.contracts.show', [$tenant, $installment->contract]) }}#pay" class="tenant-btn-primary !px-3 !py-1.5 text-xs">تسديد</a>
                        @if($reminder)
                            <a href="{{ $reminder }}" target="_blank" rel="noopener noreferrer" class="tenant-btn-outline !px-3 !py-1.5 text-xs">تذكير واتساب</a>
                        @else
                            <span class="tenant-btn-outline cursor-not-allowed !px-3 !py-1.5 text-xs opacity-50" title="رقم الهاتف غير موجود أو غير صحيح">تذكير واتساب</span>
                        @endif
                    </div>
                </article>
            @empty
                <p class="p-10 text-center text-gray-500 dark:text-gray-400">لا توجد أقساط هنا</p>
            @endforelse
        </div>
        @if($installments->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $installments->links() }}</div>@endif
    </div>
</div>
