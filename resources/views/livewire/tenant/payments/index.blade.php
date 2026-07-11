<div>
    <div class="mb-6 flex justify-stretch sm:justify-end">
        <a href="{{ route('tenant.payments.create', $tenant) }}" class="tenant-btn-primary w-full text-center sm:w-auto">+ تسجيل دفعة</a>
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
                        <span class="tenant-badge bg-green-100 text-green-700 dark:bg-green-900/40 dark:text-green-300">{{ $payment->status->label() }}</span>
                    </div>
                </article>
            @empty
                <div class="p-8 text-center text-gray-400">لا توجد مدفوعات</div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr><th>الرقم</th><th>العميل</th><th>المبلغ</th><th>الطريقة</th><th>التاريخ</th><th>الحالة</th></tr></thead>
                <tbody>
                    @forelse($payments as $payment)
                        <tr>
                            <td class="font-mono">{{ $payment->payment_number }}</td>
                            <td>{{ $payment->customer->name }}</td>
                            <td class="font-bold text-green-600">{{ number_format((int) $payment->amount, 0) }} د.ع</td>
                            <td>{{ $payment->method->label() }}</td>
                            <td>{{ $payment->paid_at->format('Y-m-d H:i') }}</td>
                            <td><span class="tenant-badge bg-green-100 text-green-700">{{ $payment->status->label() }}</span></td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-12 text-center text-gray-400">لا توجد مدفوعات</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if($payments->hasPages())
            <div class="border-t px-4 py-3">{{ $payments->links() }}</div>
        @endif
    </div>
</div>
