@if($editHistory->isNotEmpty())
    <div class="tenant-card {{ $wrapperClass ?? 'mb-4' }} !p-3 dark:bg-gray-800 sm:!p-4">
        <h3 class="mb-3 text-sm font-bold text-brand-800 dark:text-white sm:text-base">
            {{ $title ?? 'تعديلات على مشترياتك' }}
        </h3>
        <p class="mb-3 text-xs text-brand-600 dark:text-gray-400">
            يعرض هذا القسم أي تعديل أجراه السوق على مشترياتك بعد تسجيلها.
        </p>
        <div class="space-y-2">
            @foreach($editHistory as $log)
                @php
                    $old = $log->properties['old'] ?? [];
                    $new = $log->properties['new'] ?? [];
                @endphp
                <article class="rounded-xl border border-amber-200 bg-amber-50/70 p-3 text-sm dark:border-amber-900/50 dark:bg-amber-950/30">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-brand-900 dark:text-white">
                            عدّلها: {{ $log->user?->name ?? 'موظف السوق' }}
                        </p>
                        <p class="text-xs text-brand-600 dark:text-gray-400">{{ $log->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <div class="space-y-1 text-xs text-gray-700 dark:text-gray-300">
                        <p>
                            <span class="font-semibold text-red-600 dark:text-red-400">قبل:</span>
                            {{ $old['description'] ?? '—' }} —
                            كمية {{ (int) ($old['quantity'] ?? 0) }} ×
                            {{ number_format((int) ($old['unit_price'] ?? 0), 0) }} =
                            {{ number_format((int) ($old['total'] ?? 0), 0) }} د.ع
                        </p>
                        <p>
                            <span class="font-semibold text-green-700 dark:text-green-400">بعد:</span>
                            {{ $new['description'] ?? '—' }} —
                            كمية {{ (int) ($new['quantity'] ?? 0) }} ×
                            {{ number_format((int) ($new['unit_price'] ?? 0), 0) }} =
                            {{ number_format((int) ($new['total'] ?? 0), 0) }} د.ع
                        </p>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
@endif
