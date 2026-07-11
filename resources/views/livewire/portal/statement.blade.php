<div>
    <div class="mb-4 flex justify-stretch sm:justify-end">
        <a href="{{ route('portal.statement.print', $tenant) }}" target="_blank" class="tenant-btn-primary w-full text-center text-sm sm:w-auto">طباعة الكشف</a>
    </div>

    @include('partials.purchase-edit-history', [
        'editHistory' => $editHistory,
        'title' => 'تعديلات على مشترياتك',
        'wrapperClass' => 'mb-4',
    ])

    <div class="tenant-card overflow-hidden !p-0 dark:bg-gray-800">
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
                            <span class="text-red-600">شراء: {{ number_format($entry->debit, 0) }} د.ع</span>
                        @endif
                        @if($entry->credit > 0)
                            <span class="text-green-600">دفعة: {{ number_format($entry->credit, 0) }} د.ع</span>
                        @endif
                    </div>
                </article>
            @empty
                <div class="p-8 text-center text-gray-400">لا توجد حركات</div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr><th>التاريخ</th><th>الوصف</th><th>شراء</th><th>دفعة</th><th>الرصيد</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('Y-m-d') }}</td>
                            <td>{{ $entry->description }}</td>
                            <td class="text-red-600">{{ $entry->debit > 0 ? number_format($entry->debit, 0).' د.ع' : '—' }}</td>
                            <td class="text-green-600">{{ $entry->credit > 0 ? number_format($entry->credit, 0).' د.ع' : '—' }}</td>
                            <td class="font-bold">{{ number_format($entry->balance_after, 0) }} د.ع</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-gray-400">لا توجد حركات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
