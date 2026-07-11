<div>
    <div class="mb-6 flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
        <input type="search" wire:model.live.debounce.300ms="search" class="tenant-input max-w-sm" placeholder="بحث...">
        <a href="{{ route('tenant.invoices.create', $tenant) }}" class="tenant-btn-primary">+ فاتورة جديدة</a>
    </div>
    <div class="tenant-card overflow-hidden !p-0">
        <table class="tenant-table">
            <thead><tr><th>الرقم</th><th>العميل</th><th>النوع</th><th>الإجمالي</th><th>المتبقي</th><th>الحالة</th><th></th></tr></thead>
            <tbody>
                @forelse($invoices as $invoice)
                    <tr>
                        <td class="font-mono font-semibold">{{ $invoice->invoice_number }}</td>
                        <td>{{ $invoice->customer->name }}</td>
                        <td><span class="tenant-badge bg-brand-100 text-brand-700">{{ $invoice->type->label() }}</span></td>
                        <td>{{ number_format((float) $invoice->total, 2) }} ر.س</td>
                        <td class="{{ $invoice->remaining_amount > 0 ? 'font-bold text-red-600' : 'text-green-600' }}">{{ number_format((float) $invoice->remaining_amount, 2) }} ر.س</td>
                        <td><span class="tenant-badge {{ $invoice->status->value === 'confirmed' ? 'bg-green-100 text-green-700' : 'bg-gray-100 text-gray-500' }}">{{ $invoice->status->label() }}</span></td>
                        <td><a href="{{ route('tenant.invoices.show', [$tenant, $invoice]) }}" class="text-brand-500 text-xs hover:underline">عرض</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-12 text-center text-gray-400">لا توجد فواتير</td></tr>
                @endforelse
            </tbody>
        </table>
        @if($invoices->hasPages())<div class="border-t px-4 py-3">{{ $invoices->links() }}</div>@endif
    </div>
</div>
