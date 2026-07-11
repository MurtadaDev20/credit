<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <div class="tenant-tabs w-full sm:w-auto">
            @foreach(['debts' => 'الديون', 'collections' => 'التحصيل', 'purchases' => 'المشتريات'] as $key => $label)
                <button wire:click="$set('tab', '{{ $key }}')"
                        class="tenant-tab {{ $tab === $key ? 'tenant-tab-active' : '' }}">
                    {{ $label }}
                </button>
            @endforeach
        </div>
        <div class="flex w-full gap-2 sm:w-auto">
            <a href="{{ route('tenant.reports.pdf', [$tenant, $tab]) }}" target="_blank" class="tenant-btn-outline flex-1 text-center text-sm sm:flex-none">PDF</a>
            <a href="{{ route('tenant.reports.excel', [$tenant, $tab]) }}" class="tenant-btn-secondary flex-1 text-center text-sm sm:flex-none">Excel</a>
        </div>
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <div class="tenant-mobile-list">
            @forelse($rows as $row)
                <article class="tenant-mobile-list-item">
                    @foreach($headings as $index => $heading)
                        <div class="flex items-start justify-between gap-3 text-sm">
                            <span class="tenant-mobile-label">{{ $heading }}</span>
                            <span class="tenant-mobile-value text-left">{{ $row[$index] ?? '—' }}</span>
                        </div>
                    @endforeach
                </article>
            @empty
                <div class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد بيانات</div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr>@foreach($headings as $h)<th>{{ $h }}</th>@endforeach</tr></thead>
                <tbody>
                    @forelse($rows as $row)
                        <tr>@foreach($row as $cell)<td>{{ $cell }}</td>@endforeach</tr>
                    @empty
                        <tr><td colspan="{{ count($headings) }}" class="py-12 text-center text-gray-500 dark:text-gray-400">لا توجد بيانات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
