<div>
    <div class="mb-6 grid gap-4 sm:grid-cols-2">
        <div class="tenant-card !p-5 text-center dark:bg-gray-800">
            <p class="text-xs text-gray-500">الرصيد المتبقي</p>
            <p class="text-2xl font-bold text-red-600 sm:text-3xl">{{ $balance }}</p>
        </div>
        <div class="tenant-card !p-5 dark:bg-gray-800">
            <p class="text-sm text-gray-600 dark:text-gray-300">{{ $customer->name }}</p>
            <p class="text-sm text-gray-500" dir="ltr">{{ $customer->phone }}</p>
        </div>
    </div>

    @include('partials.purchase-edit-history', [
        'editHistory' => $editHistory,
        'title' => 'آخر تعديلات على مشترياتك',
        'wrapperClass' => 'mb-4',
    ])

    <div class="tenant-card overflow-hidden !p-0 dark:bg-gray-800">
        <div class="border-b px-4 py-3 font-bold text-brand-700 dark:text-white">آخر الحركات</div>

        <div class="tenant-mobile-list">
            @forelse($entries as $entry)
                <article class="tenant-mobile-list-item">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <p class="tenant-mobile-label">{{ $entry->created_at->format('Y-m-d') }}</p>
                            <p class="mt-1 text-sm text-brand-900 dark:text-white">{{ $entry->description }}</p>
                        </div>
                        <p class="shrink-0 font-bold">{{ number_format($entry->balance_after, 0) }} د.ع</p>
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm">
                        @if($entry->debit > 0)
                            <span class="text-red-600">مدين: {{ number_format($entry->debit, 0) }} د.ع</span>
                        @endif
                        @if($entry->credit > 0)
                            <span class="text-green-600">دائن: {{ number_format($entry->credit, 0) }} د.ع</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="p-8 text-center text-gray-400">لا توجد حركات</div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr><th>التاريخ</th><th>الوصف</th><th>مدين</th><th>دائن</th><th>الرصيد</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('Y-m-d') }}</td>
                            <td>{{ $entry->description }}</td>
                            <td>{{ $entry->debit > 0 ? number_format($entry->debit, 0).' د.ع' : '—' }}</td>
                            <td>{{ $entry->credit > 0 ? number_format($entry->credit, 0).' د.ع' : '—' }}</td>
                            <td>{{ number_format($entry->balance_after, 0) }} د.ع</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-gray-400">لا توجد حركات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
