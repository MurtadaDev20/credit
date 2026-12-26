<div>
    <div class="mb-4 flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
        <div class="tenant-tabs w-full sm:w-fit" role="tablist" data-tour="reports">
            @foreach($types as $key => $label)
                <button type="button" role="tab" aria-selected="{{ $type === $key ? 'true' : 'false' }}" wire:click="$set('tab', '{{ $key }}')" class="tenant-tab {{ $type === $key ? 'tenant-tab-active' : '' }}">{{ $label }}</button>
            @endforeach
        </div>
        @if($rows)
            <div class="flex w-full gap-2 sm:w-auto">
                <a href="{{ route('tenant.reports.pdf', $exportParameters) }}" class="tenant-btn-outline flex-1 text-center text-sm sm:flex-none">PDF</a>
                <a href="{{ route('tenant.reports.excel', $exportParameters) }}" class="tenant-btn-secondary flex-1 text-center text-sm sm:flex-none">Excel</a>
            </div>
        @endif
    </div>

    @if($usesPeriod)
        <div class="mb-4 grid grid-cols-2 gap-3 sm:max-w-md">
            <div><label class="tenant-label" for="from">من</label><input id="from" type="date" wire:model.live="from" class="tenant-input"></div>
            <div><label class="tenant-label" for="to">إلى</label><input id="to" type="date" wire:model.live="to" class="tenant-input"></div>
            @if($periodError !== '')<p class="col-span-2 text-xs text-red-600 dark:text-red-400">{{ $periodError }}</p>@endif
        </div>
    @endif

    @if($summary !== [])
        <dl class="mb-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach($summary as $label => $value)
                <div class="tenant-card !p-3"><dt class="tenant-stat-muted">{{ $label }}</dt><dd class="font-bold text-brand-900 dark:text-white">{{ $value }}</dd></div>
            @endforeach
        </dl>
    @endif

    @if($rows)
        <div class="tenant-card overflow-hidden !p-0">
            <div class="tenant-mobile-list">
                @forelse($rows as $row)
                    <article class="tenant-mobile-list-item !space-y-1.5">
                        @foreach($headings as $index => $heading)
                            <div class="flex items-start justify-between gap-3 text-sm">
                                <span class="tenant-mobile-label">{{ $heading }}</span>
                                <bdi class="tenant-mobile-value text-left">{{ $row[$index] }}</bdi>
                            </div>
                        @endforeach
                    </article>
                @empty
                    <div class="p-8 text-center text-gray-500 dark:text-gray-400">لا توجد بيانات</div>
                @endforelse
            </div>

            <div class="tenant-desktop-only tenant-table-wrap">
                <table class="tenant-table tenant-table-scroll whitespace-nowrap">
                    <thead><tr>@foreach($headings as $heading)<th>{{ $heading }}</th>@endforeach</tr></thead>
                    <tbody>
                        @forelse($rows as $row)
                            <tr>@foreach($row as $cell)<td><bdi>{{ $cell }}</bdi></td>@endforeach</tr>
                        @empty
                            <tr><td colspan="{{ count($headings) }}" class="py-12 text-center text-gray-500 dark:text-gray-400">لا توجد بيانات</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            @if($rows->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $rows->links() }}</div>@endif
        </div>
    @endif
</div>
