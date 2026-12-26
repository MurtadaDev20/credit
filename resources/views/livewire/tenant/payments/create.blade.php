<div class="mx-auto max-w-2xl">
    <form wire:submit="save" class="tenant-card space-y-5">
        <div>
            <label class="tenant-label">العميل *</label>
            <select wire:model.live="customer_id" class="tenant-input">
                <option value="">— اختر —</option>
                @foreach($customers as $c)<option value="{{ $c->id }}">{{ $c->name }} ({{ \App\Support\Money::format($c->balance) }})</option>@endforeach
            </select>
            @error('customer_id')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        @if($customer)
            <div>
                <label class="tenant-label">التسديد على *</label>
                @if($contracts->isEmpty() && $legacyBalance === 0)
                    <p class="text-sm text-amber-700 dark:text-amber-400">لا يوجد مبلغ متبقٍ على هذا العميل.</p>
                @else
                    <select wire:model="target" class="tenant-input" wire:key="target-{{ $customer->id }}">
                        <option value="">— اختر —</option>
                        @foreach($contracts as $contract)<option value="{{ $contract->id }}">عقد {{ $contract->contract_number }} ({{ \App\Support\Money::format($contract->installments->sum(fn ($i) => $i->remaining())) }})</option>@endforeach
                        @if($legacyBalance > 0)<option value="legacy">الرصيد السابق ({{ \App\Support\Money::format($legacyBalance) }})</option>@endif
                    </select>
                @endif
                @error('target')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        @endif
        <div class="grid gap-5 sm:grid-cols-2">
            <div>
                <label class="tenant-label" for="amount">المبلغ (د.ع) *</label>
                <x-money-input model="amount" />
                @error('amount')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label">طريقة الدفع</label>
                <select wire:model="method" class="tenant-input">
                    @foreach($methods as $m)<option value="{{ $m->value }}">{{ $m->label() }}</option>@endforeach
                </select>
                @error('method')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>
        <div class="grid gap-5 sm:grid-cols-2">
            <div><label class="tenant-label">المرجع</label><input wire:model="reference" class="tenant-input"></div>
            <div>
                <label class="tenant-label">تاريخ الدفع</label>
                <input type="datetime-local" wire:model="paid_at" class="tenant-input">
                @error('paid_at')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>
        <div><label class="tenant-label">ملاحظات</label><textarea wire:model="notes" class="tenant-input" rows="2"></textarea></div>
        <div class="flex gap-3">
            <button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled" wire:target="save">حفظ الدفعة</button>
            <a href="{{ route('tenant.payments.index', $tenant) }}" class="tenant-btn-outline">إلغاء</a>
        </div>
    </form>
</div>
