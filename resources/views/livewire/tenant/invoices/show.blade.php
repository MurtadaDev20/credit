<div>
    <div class="mb-6 flex flex-wrap gap-3">
        <a href="{{ route('tenant.invoices.pdf', [$tenant, $invoice]) }}" target="_blank" class="tenant-btn-outline text-sm">طباعة PDF</a>
        @if($invoice->remaining_amount > 0)
            <a href="{{ route('tenant.payments.create', $tenant) }}?invoice={{ $invoice->id }}&customer={{ $invoice->customer_id }}" class="tenant-btn-secondary text-sm">تسجيل دفعة</a>
        @endif
        @if($invoice->status->value === 'confirmed')
            <button wire:click="cancel" wire:confirm="هل أنت متأكد من إلغاء الفاتورة؟" class="tenant-btn-danger text-sm">إلغاء الفاتورة</button>
        @endif
    </div>

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="tenant-card lg:col-span-2">
            <div class="mb-4 flex items-start justify-between border-b border-brand-100 pb-4">
                <div>
                    <p class="text-sm text-gray-500">فاتورة</p>
                    <p class="text-2xl font-bold text-brand-700">{{ $invoice->invoice_number }}</p>
                </div>
                <span class="tenant-badge {{ $invoice->status->value === 'confirmed' ? 'bg-green-100 text-green-700' : 'bg-gray-100' }}">{{ $invoice->status->label() }}</span>
            </div>
            <p class="mb-4 text-sm"><strong>العميل:</strong> {{ $invoice->customer->name }} · <strong>النوع:</strong> {{ $invoice->type->label() }}</p>
            <table class="tenant-table">
                <thead><tr><th>الوصف</th><th>الكمية</th><th>السعر</th><th>الإجمالي</th></tr></thead>
                <tbody>
                    @foreach($invoice->items as $item)
                        <tr>
                            <td>{{ $item->description }}</td>
                            <td>{{ number_format((float) $item->quantity, 2) }}</td>
                            <td>{{ number_format((float) $item->unit_price, 2) }}</td>
                            <td>{{ number_format((float) $item->total, 2) }} ر.س</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="tenant-card space-y-3">
            <h3 class="font-bold text-brand-700">الملخص</h3>
            <div class="flex justify-between text-sm"><span>المجموع الفرعي</span><span>{{ number_format((float) $invoice->subtotal, 2) }} ر.س</span></div>
            <div class="flex justify-between text-sm"><span>الخصم</span><span>{{ number_format((float) $invoice->discount_amount, 2) }} ر.س</span></div>
            <div class="flex justify-between text-sm"><span>الضريبة</span><span>{{ number_format((float) $invoice->tax_amount, 2) }} ر.س</span></div>
            <div class="flex justify-between border-t border-brand-100 pt-3 text-lg font-bold text-brand-700"><span>الإجمالي</span><span>{{ number_format((float) $invoice->total, 2) }} ر.س</span></div>
            <div class="flex justify-between text-sm text-green-600"><span>المدفوع</span><span>{{ number_format((float) $invoice->paid_amount, 2) }} ر.س</span></div>
            <div class="flex justify-between text-sm font-bold text-red-600"><span>المتبقي</span><span>{{ number_format((float) $invoice->remaining_amount, 2) }} ر.س</span></div>
        </div>
    </div>
</div>
