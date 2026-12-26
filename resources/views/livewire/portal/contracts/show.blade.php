@use('App\Support\Money')
@use('App\Enums\ContractStatus')
@use('App\Enums\PaymentKind')
{{-- The market's notes, guarantor and cancel reason are not shown to the customer. --}}
<div class="space-y-4">
    <a href="{{ route('portal.dashboard', $tenant) }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-accent">← الرئيسية</a>

    <div class="tenant-card space-y-4">
        <div class="flex items-center justify-between gap-2">
            <h2 class="tenant-section-title">العقد <bdi>{{ $contract->contract_number }}</bdi></h2>
            @include('partials.contract-status', ['status' => $contract->status])
        </div>
        <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
            @foreach([
                'السعر الإجمالي' => $contract->total_price,
                'المقدمة' => $contract->down_payment,
                'المتبقي' => $contract->remaining(),
            ] as $label => $value)
                <div><dt class="tenant-stat-muted">{{ $label }}</dt><dd class="tenant-mobile-value">{{ Money::format($value) }}</dd></div>
            @endforeach
            <div><dt class="tenant-stat-muted">تاريخ العقد</dt><dd class="tenant-mobile-value">{{ $contract->contract_date->format('Y-m-d') }}</dd></div>
            <div><dt class="tenant-stat-muted">الأقساط</dt><dd class="tenant-mobile-value">{{ $contract->installments_count }} ({{ $contract->frequency->label() }})</dd></div>
        </dl>
        @if($contract->status !== ContractStatus::Cancelled)@include('partials.paid-progress', ['percent' => $contract->paidPercent()])@endif
        <ul class="space-y-1.5 border-t border-brand-100 pt-3 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
            @foreach($contract->items as $item)
                <li>{{ $item->description }} × {{ number_format($item->quantity) }}</li>
            @endforeach
        </ul>
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <h3 class="tenant-section-title border-b border-brand-200 px-4 py-3 dark:border-gray-700">جدول الأقساط</h3>
        <div class="overflow-x-auto">
            <table class="tenant-table">
                <thead><tr><th class="!px-2 sm:!px-4">القسط</th><th class="!px-2 sm:!px-4">الاستحقاق</th><th class="!px-2 sm:!px-4">المبلغ</th><th class="!px-2 sm:!px-4">الحالة</th></tr></thead>
                <tbody>
                    @foreach($contract->installments as $installment)
                        <tr>
                            <td class="!px-2 sm:!px-4">{{ $installment->number }}</td>
                            <td class="whitespace-nowrap !px-2 sm:!px-4">{{ $installment->due_date->format('Y-m-d') }}</td>
                            <td class="!px-2 font-semibold sm:!px-4">{{ Money::format($installment->amount) }}@if($installment->paid_amount > 0 && $installment->remaining() > 0)<span class="block text-xs font-normal">باقي {{ Money::format($installment->remaining()) }}</span>@endif</td>
                            <td class="!px-2 sm:!px-4">
                                @if($contract->status === ContractStatus::Cancelled && $installment->remaining() > 0)
                                    @include('partials.contract-status', ['status' => $contract->status])
                                @else
                                    @include('partials.installment-status', ['status' => $installment->status()])
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <h3 class="tenant-section-title border-b border-brand-200 px-4 py-3 dark:border-gray-700">دفعاتك</h3>
        <div class="divide-y divide-brand-100 dark:divide-gray-700">
            @forelse($payments as $payment)
                <div class="px-4 py-3">
                    <p class="font-semibold text-brand-900 dark:text-white">{{ Money::format($payment->amount) }} @include('partials.payment-status', ['status' => $payment->status])</p>
                    <p class="text-xs text-brand-600 dark:text-gray-400"><bdi>{{ $payment->payment_number }}</bdi>، <bdi>{{ $payment->paid_at->format('Y-m-d') }}</bdi>، {{ $payment->method->label() }}@if($payment->kind === PaymentKind::DownPayment)، مقدمة@endif</p>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد دفعات</p>
            @endforelse
        </div>
    </div>
</div>
