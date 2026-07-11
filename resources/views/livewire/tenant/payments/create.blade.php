<div class="mx-auto max-w-2xl">
    <form wire:submit="save" class="tenant-card space-y-5">
        <div>
            <label class="tenant-label">العميل *</label>
            <select wire:model="customer_id" class="tenant-input">
                <option value="">— اختر —</option>
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ number_format((float)$c->balance, 2) }} ر.س)</option>@endforeach
            </select>
            @error('customer_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="tenant-label">ربط بفاتورة (اختياري)</label>
            <select wire:model="invoice_id" class="tenant-input">
                <option value="">— بدون —</option>
                @foreach($invoices as $inv)<option value="{{ $inv->id }}">{{ $inv->invoice_number }} — {{ $inv->customer->name }} ({{ number_format((float)$inv->remaining_amount, 2) }} ر.س)</option>@endforeach
            </select>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="tenant-label">المبلغ *</label><input type="number" wire:model="amount" class="tenant-input" step="0.01"></div>
            <div>
                <label class="tenant-label">طريقة الدفع</label>
                <select wire:model="method" class="tenant-input">
                    @foreach($methods as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach
                </select>
            </div>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="tenant-label">المرجع</label><input wire:model="reference" class="tenant-input"></div>
            <div><label class="tenant-label">تاريخ الدفع</label><input type="datetime-local" wire:model="paid_at" class="tenant-input"></div>
        </div>
        <div><label class="tenant-label">ملاحظات</label><textarea wire:model="notes" class="tenant-input" rows="2"></textarea></div>
        <div class="flex gap-3"><button type="submit" class="tenant-btn-primary">حفظ الدفعة</button><a href="{{ route('tenant.payments.index', $tenant) }}" class="tenant-btn-outline">إلغاء</a></div>
    </form>
</div>
