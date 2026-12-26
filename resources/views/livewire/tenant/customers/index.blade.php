<div>
    @if($customerLimitReached ?? false)
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
            {{ $customerLimitMessage }}
        </div>
    @endif

    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <input type="search" wire:model.live.debounce.300ms="search" class="tenant-input w-full sm:max-w-sm" placeholder="بحث بالاسم أو الهاتف...">
        @if($customerLimitReached ?? false)
            <span data-tour="add-customer" class="tenant-btn-primary w-full cursor-not-allowed opacity-50 sm:w-auto" title="{{ $customerLimitMessage }}">+ إضافة عميل جديد</span>
        @else
            <a href="{{ route('tenant.customers.create', $tenant) }}" data-tour="add-customer" class="tenant-btn-primary w-full text-center sm:w-auto">+ إضافة عميل جديد</a>
        @endif
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <div class="tenant-mobile-list">
            @forelse($customers as $customer)
                <article class="tenant-mobile-list-item">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <a href="{{ route('tenant.customers.show', [$tenant, $customer]) }}"
                               class="block truncate font-semibold text-brand-900 hover:text-brand-600 dark:text-white dark:hover:text-brand-accent">
                                {{ $customer->name }}
                            </a>
                            <p class="text-sm text-brand-600 dark:text-gray-400" dir="ltr">{{ $customer->phone ?? '—' }}</p>
                        </div>
                        <span class="shrink-0 font-bold {{ $customer->balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                            {{ number_format((int) $customer->balance, 0) }} د.ع
                        </span>
                    </div>
                    <div class="flex flex-wrap items-center gap-2">
                        <span class="tenant-badge {{ $customer->status->value === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                            {{ $customer->status->label() }}
                        </span>
                        <a href="{{ route('tenant.customers.show', [$tenant, $customer]) }}" class="tenant-btn-primary !px-3 !py-1.5 text-xs">كشف الحساب</a>
                        @can('update', $customer)<a href="{{ route('tenant.customers.edit', [$tenant, $customer]) }}" class="tenant-btn-outline !px-3 !py-1.5 text-xs">تعديل</a>@endcan
                    </div>
                </article>
            @empty
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">
                    @if($customerLimitReached ?? false)
                        لا يوجد عملاء.
                    @else
                        لا يوجد عملاء — <a href="{{ route('tenant.customers.create', $tenant) }}" class="text-brand-600 underline dark:text-brand-accent">أضف أول عميل</a>
                    @endif
                </div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead>
                    <tr>
                        <th>العميل</th>
                        <th>الهاتف</th>
                        <th>المتبقي</th>
                        <th>الحالة</th>
                        <th>الإجراءات</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customers as $customer)
                        <tr class="group">
                            <td>
                                <a href="{{ route('tenant.customers.show', [$tenant, $customer]) }}"
                                   class="font-semibold text-brand-900 hover:text-brand-600 hover:underline dark:text-white dark:hover:text-brand-accent">
                                    {{ $customer->name }}
                                </a>
                            </td>
                            <td dir="ltr">{{ $customer->phone ?? '—' }}</td>
                            <td class="{{ $customer->balance > 0 ? 'font-bold text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                                {{ number_format((int) $customer->balance, 0) }} د.ع
                            </td>
                            <td>
                                <span class="tenant-badge {{ $customer->status->value === 'active' ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">
                                    {{ $customer->status->label() }}
                                </span>
                            </td>
                            <td>
                                <div class="flex flex-wrap gap-2">
                                    <a href="{{ route('tenant.customers.show', [$tenant, $customer]) }}"
                                       class="tenant-btn-primary !px-3 !py-1.5 text-xs">
                                        كشف الحساب
                                    </a>
                                    @can('update', $customer)
                                    <a href="{{ route('tenant.customers.edit', [$tenant, $customer]) }}"
                                       class="tenant-btn-outline !px-3 !py-1.5 text-xs">
                                        تعديل
                                    </a>
                                    @endcan
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="py-12 text-center text-gray-500 dark:text-gray-400">
                                @if($customerLimitReached ?? false)
                                    لا يوجد عملاء.
                                @else
                                    لا يوجد عملاء — <a href="{{ route('tenant.customers.create', $tenant) }}" class="text-brand-600 underline dark:text-brand-accent">أضف أول عميل</a>
                                @endif
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($customers->hasPages())
            <div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $customers->links() }}</div>
        @endif
    </div>
</div>
