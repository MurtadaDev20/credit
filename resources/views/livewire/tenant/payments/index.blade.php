<div>
    <div class="mb-6 flex justify-stretch sm:justify-end">
        <a href="{{ route('tenant.payments.create', $tenant) }}" data-tour="add-payment" class="tenant-btn-primary w-full text-center sm:w-auto">+ تسجيل دفعة</a>
    </div>
    <div class="tenant-card overflow-hidden !p-0">
        <div class="tenant-mobile-list">
            @forelse($payments as $payment)
                <article class="tenant-mobile-list-item">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <p class="font-semibold text-brand-900 dark:text-white">{{ $payment->customer->name }}</p>
                            <p class="text-xs text-brand-600 dark:text-gray-400" dir="ltr">{{ $payment->payment_number }}</p>
                        </div>
                        <span class="shrink-0 font-bold text-green-600 dark:text-green-400">{{ number_format((int) $payment->amount, 0) }} د.ع</span>
                    </div>
                    <div class="flex flex-wrap gap-3 text-sm text-brand-700 dark:text-gray-300">
                        <span>{{ $payment->method->label() }}</span>
                        <span>{{ $payment->paid_at->format('Y-m-d H:i') }}</span>
                        <span>{{ $payment->contract?->contract_number ?? 'رصيد سابق' }}</span>
                        @if($payment->creator)<span>سجّلها {{ $payment->creator->name }}</span>@endif
                        @include('partials.payment-status', ['status' => $payment->status])
                        <a href="{{ route('tenant.payments.receipt', [$tenant, $payment]) }}" target="_blank" class="font-semibold text-brand-600 hover:underline dark:text-brand-accent">طباعة الوصل</a>
                    </div>
                </article>
            @empty
                <div class="p-8 text-center text-gray-400 dark:text-gray-400">لا توجد مدفوعات</div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll whitespace-nowrap">
                <thead><tr><th>الرقم</th><th>العميل</th><th>عن</th><th>المبلغ</th><th>الطريقة</th><th>التاريخ</th><th>سجّلها</th><th>الحالة</th><th><span class="sr-only">الوصل</span></th></tr></thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td class="font-mono">{{ $payment->payment_number }}</td>
                            <td>{{ $payment->customer->name }}</td>
                            <td>@if($payment->contract)<a href="{{ route('tenant.contracts.show', [$tenant, $payment->contract]) }}" class="hover:underline"><bdi>{{ $payment->contract->contract_number }}</bdi></a>@else رصيد سابق @endif</td>
                            <td class="font-bold text-green-600 dark:text-green-400">{{ number_format((int) $payment->amount, 0) }} د.ع</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td>{{ $payment->paid_at->format('Y-m-d H:i') }}</td>
                            <td>{{ $payment->creator?->name ?? '—' }}</td>
                            <td>@include('partials.payment-status', ['status' => $payment->status])</td>
                            <td><a href="{{ route('tenant.payments.receipt', [$tenant, $payment]) }}" target="_blank" class="tenant-btn-outline !px-3 !py-1.5 text-xs">طباعة الوصل</a></td>
                        </tr>
                    @empty
                        <tr><td colspan="9" class="py-12 text-center text-gray-400 dark:text-gray-400">لا توجد مدفوعات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="border-t px-4 py-3">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
