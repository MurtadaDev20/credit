<div class="mx-auto max-w-4xl">
    <form wire:submit="save" class="space-y-6">
        <div class="tenant-card grid gap-5 sm:grid-cols-2">
            <div>
                <label class="tenant-label">العميل *</label>
                <select wire:model="customer_id" class="tenant-input">
                    <option value="">— اختر العميل —</option>
                    @foreach($customers as $c)
                        <option value="{{ $c->id }}">{{ $c->name }}</option>
                    @endforeach
                </select>
                @error('customer_id')<p class="mt-1 text-xs text-red-600">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label">نوع الفاتورة</label>
                <select wire:model.live="type" class="tenant-input">
                    @foreach($types as $t)<option value="{{ $t->value }}">{{ $t->label() }}</option>@endforeach
                </select>
            </div>
            @if(in_array($type, ['credit','mixed']))
                <div><label class="tenant-label">تاريخ الاستحقاق</label><input type="date" wire:model="due_date" class="tenant-input"></div>
            @endif
            @if(in_array($type, ['cash','mixed']))
                <div><label class="tenant-label">المبلغ المدفوع</label><input type="number" wire:model="paid_amount" class="tenant-input" step="0.01"></div>
            @endif
            <div><label class="tenant-label">خصم إضافي</label><input type="number" wire:model="discount_amount" class="tenant-input" step="0.01"></div>
            <div class="sm:col-span-2"><label class="tenant-label">ملاحظات</label><textarea wire:model="notes" class="tenant-input" rows="2"></textarea></div>
        </div>

        <div class="tenant-card">
            <div class="mb-4 flex items-center justify-between">
                <h3 class="font-bold text-brand-700">بنود الفاتورة</h3>
                <button type="button" wire:click="addItem" class="tenant-btn-outline text-xs">+ بند</button>
            </div>
            <div class="space-y-4">
                @foreach($items as $index => $item)
                    <div class="rounded-xl border border-brand-100 bg-brand-50/30 p-4" wire:key="item-{{ $index }}">
                        <div class="grid gap-3 sm:grid-cols-6">
                            <div class="sm:col-span-2">
                                <label class="tenant-label text-xs">منتج</label>
                                <select wire:model.live="items.{{ $index }}.product_id" class="tenant-input text-xs">
                                    <option value="">— يدوي —</option>
                                    @foreach($products as $p)<option value="{{ $p->id }}">{{ $p->name }}</option>@endforeach
                                </select>
                            </div>
                            <div class="sm:col-span-2">
                                <label class="tenant-label text-xs">الوصف *</label>
                                <input wire:model="items.{{ $index }}.description" class="tenant-input text-xs">
                            </div>
                            <div><label class="tenant-label text-xs">الكمية</label><input type="number" wire:model="items.{{ $index }}.quantity" class="tenant-input text-xs" step="0.01"></div>
                            <div><label class="tenant-label text-xs">السعر</label><input type="number" wire:model="items.{{ $index }}.unit_price" class="tenant-input text-xs" step="0.01"></div>
                        </div>
                        @if(count($items) > 1)
                            <button type="button" wire:click="removeItem({{ $index }})" class="mt-2 text-xs text-red-500 hover:underline">حذف البند</button>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>

        <div class="flex gap-3">
            <button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled">إنشاء الفاتورة</button>
            <a href="{{ route('tenant.invoices.index', $tenant) }}" class="tenant-btn-outline">إلغاء</a>
        </div>
    </form>
</div>
