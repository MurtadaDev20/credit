@use('App\Support\Money')
<div>
    <div class="mb-4 flex items-center justify-between gap-3">
        <a href="{{ route('portal.dashboard', $tenant) }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-accent">← الرئيسية</a>
        <a href="{{ route('portal.statement.print', $tenant) }}" target="_blank" class="tenant-btn-primary text-center text-sm">طباعة الكشف</a>
    </div>

    @include('partials.purchase-edit-history', [
        'editHistory' => $editHistory,
        'title' => 'تعديلات على مشترياتك',
        'wrapperClass' => 'mb-4',
    ])

    <div class="tenant-card overflow-hidden !p-0">
        <div class="tenant-mobile-list">
            @forelse($entries as $entry)
                <article class="tenant-mobile-list-item">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <p class="tenant-mobile-label">{{ $entry->created_at->format('Y-m-d') }}</p>
                            <p class="mt-1 text-sm text-brand-900 dark:text-white">{{ $entry->description }}</p>
                        </div>
                        <p class="shrink-0 font-bold text-brand-900 dark:text-white">{{ Money::format($entry->balance_after) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-4 text-sm">
                        @if($entry->debit > 0)<span class="text-red-600 dark:text-red-400">عليك: {{ Money::format($entry->debit) }}</span>@endif
                        @if($entry->credit > 0)<span class="text-green-700 dark:text-green-400">لك: {{ Money::format($entry->credit) }}</span>@endif
                    </div>
                </article>
            @empty
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد حركات</div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr><th>التاريخ</th><th>الوصف</th><th>عليك</th><th>لك</th><th>المتبقي</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr>
                            <td>{{ $entry->created_at->format('Y-m-d') }}</td>
                            <td>{{ $entry->description }}</td>
                            <td class="text-red-600 dark:text-red-400">{{ $entry->debit > 0 ? Money::format($entry->debit) : '—' }}</td>
                            <td class="text-green-700 dark:text-green-400">{{ $entry->credit > 0 ? Money::format($entry->credit) : '—' }}</td>
                            <td class="font-bold">{{ Money::format($entry->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="py-8 text-center text-gray-500 dark:text-gray-400">لا توجد حركات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($entries->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $entries->links() }}</div>@endif
    </div>
</div>
