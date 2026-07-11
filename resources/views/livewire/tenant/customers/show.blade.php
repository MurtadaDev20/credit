<div>
    @if($isNewCustomer)
        <div class="tenant-alert-success mb-4">
            <p class="font-bold">تم إنشاء حساب العميل بنجاح</p>
            <p class="mt-1 text-sm">يمكن للعميل الدخول من <strong>/portal/login</strong> بالهاتف <strong dir="ltr">{{ $customer->phone }}</strong> وكلمة المرور <strong dir="ltr">{{ $tempPassword }}</strong></p>
        </div>
    @endif

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('tenant.customers.index', $tenant) }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-accent">← العودة للعملاء</a>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="toggleEditHistory" class="tenant-btn-outline !px-3 !py-1.5 text-xs">
                {{ $showEditHistory ? 'إخفاء سجل التعديلات' : 'سجل التعديلات' }}
            </button>
            <a href="{{ route('tenant.customers.statement.print', [$tenant, $customer]) }}" target="_blank" class="tenant-btn-outline !px-3 !py-1.5 text-xs">طباعة الكشف</a>
        </div>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="tenant-card !p-3 text-center" wire:key="balance-card-{{ $displayBalance }}">
            <p class="tenant-stat-muted">الرصيد المتبقي</p>
            <p class="text-xl font-bold text-red-600 dark:text-red-400">{{ number_format($displayBalance, 0) }} د.ع</p>
        </div>
        <div class="tenant-card !p-3 sm:col-span-2">
            <p class="font-bold text-brand-900 dark:text-white">{{ $customer->name }}</p>
            <p class="text-sm text-brand-600 dark:text-gray-400" dir="ltr">{{ $customer->phone }}</p>
        </div>
    </div>

    @if($showEditHistory)
        <div class="tenant-card mb-4 !p-3 sm:!p-4">
            <h3 class="tenant-section-title mb-3 text-sm sm:text-base">سجل تعديلات المشتريات</h3>
            @forelse($editHistory as $log)
                @php
                    $old = $log->properties['old'] ?? [];
                    $new = $log->properties['new'] ?? [];
                @endphp
                <article class="mb-2 rounded-xl border border-brand-100 bg-brand-50/60 p-3 text-sm dark:border-gray-700 dark:bg-gray-700/40">
                    <div class="mb-2 flex flex-wrap items-center justify-between gap-2">
                        <p class="font-semibold text-brand-900 dark:text-white">
                            {{ $log->user?->name ?? 'مستخدم محذوف' }}
                        </p>
                        <p class="text-xs text-brand-600 dark:text-gray-400">{{ $log->created_at->format('Y-m-d H:i') }}</p>
                    </div>
                    <p class="mb-1 text-xs text-brand-700 dark:text-gray-300">
                        المنتج: <strong>{{ $new['description'] ?? $old['description'] ?? '—' }}</strong>
                    </p>
                    <div class="grid gap-1 text-xs text-gray-600 dark:text-gray-300 sm:grid-cols-2">
                        <div>
                            <span class="font-semibold text-red-600">قبل:</span>
                            {{ $old['description'] ?? '—' }} —
                            كمية {{ (int) ($old['quantity'] ?? 0) }} ×
                            {{ number_format((int) ($old['unit_price'] ?? 0), 0) }} =
                            {{ number_format((int) ($old['total'] ?? 0), 0) }} د.ع
                        </div>
                        <div>
                            <span class="font-semibold text-green-700">بعد:</span>
                            {{ $new['description'] ?? '—' }} —
                            كمية {{ (int) ($new['quantity'] ?? 0) }} ×
                            {{ number_format((int) ($new['unit_price'] ?? 0), 0) }} =
                            {{ number_format((int) ($new['total'] ?? 0), 0) }} د.ع
                        </div>
                    </div>
                </article>
            @empty
                <p class="py-4 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد تعديلات مسجّلة بعد.</p>
            @endforelse
        </div>
    @endif

    <div class="mb-4 grid gap-4 lg:grid-cols-2">
        {{-- شراء بالأجل --}}
        <div class="tenant-card !p-3 border-brand-300 dark:border-brand-accent/30 sm:!p-4">
            <div class="mb-3 flex items-start justify-between gap-2">
                <div>
                    <h3 class="tenant-section-title text-sm sm:text-base">تسجيل شراء بالأجل</h3>
                    <p class="text-xs text-brand-600 dark:text-gray-400">أضف المنتجات ثم احفظها للكشف دفعة واحدة</p>
                </div>
                <span class="shrink-0 rounded-lg bg-brand-50 px-2 py-1 text-[11px] font-semibold text-brand-700 dark:bg-gray-700 dark:text-gray-200">
                    اليوم {{ now()->format('Y-m-d') }}
                </span>
            </div>

            <div class="space-y-2">
                <div>
                    <label class="tenant-label !mb-1 text-xs">وصف المنتج *</label>
                    <input wire:model="description" class="tenant-input !py-2 text-sm" placeholder="مثال: رز بسمتي" wire:keydown.enter.prevent="addItem">
                    @error('description')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="tenant-label !mb-1 text-xs">الكمية *</label>
                        <input type="number" wire:model.live="quantity" class="tenant-input !py-2 text-sm" placeholder="1" step="1" min="1" inputmode="numeric">
                        @error('quantity')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="tenant-label !mb-1 text-xs">السعر (د.ع) *</label>
                        <input type="number" wire:model.live="unit_price" class="tenant-input !py-2 text-sm" placeholder="25000" step="1" min="1" wire:keydown.enter.prevent="addItem">
                        @error('unit_price')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>

                @if($this->lineTotal > 0)
                    <p class="text-xs font-semibold text-brand-700 dark:text-gray-300">
                        إجمالي السطر: {{ number_format($this->lineTotal, 0) }} د.ع
                    </p>
                @endif

                <button type="button" wire:click="addItem" class="tenant-btn-outline w-full !py-2 text-sm" wire:loading.attr="disabled" wire:target="addItem">
                    <span wire:loading.remove wire:target="addItem">+ إضافة منتج</span>
                    <span wire:loading wire:target="addItem">جاري الإضافة...</span>
                </button>
            </div>

            @if(count($items) > 0)
                <div class="mt-3 space-y-2 border-t border-brand-100 pt-3 dark:border-gray-700">
                    <p class="text-xs font-bold text-brand-800 dark:text-gray-200">المنتجات ({{ count($items) }})</p>
                    <ul class="max-h-48 space-y-1.5 overflow-y-auto">
                        @foreach($items as $index => $item)
                            <li class="flex items-center justify-between gap-2 rounded-lg bg-brand-50/80 px-2.5 py-2 text-sm dark:bg-gray-700/50">
                                <div class="min-w-0 flex-1">
                                    <p class="truncate font-semibold text-brand-900 dark:text-white">{{ $item['description'] }}</p>
                                    <p class="text-[11px] text-brand-600 dark:text-gray-400">
                                        {{ (int) $item['quantity'] }} × {{ number_format((int) $item['unit_price'], 0) }} =
                                        <span class="font-bold text-red-600 dark:text-red-400">{{ number_format($item['total'], 0) }} د.ع</span>
                                    </p>
                                </div>
                                <button type="button" wire:click="removeItem({{ $index }})" class="shrink-0 rounded-md px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30" title="حذف">✕</button>
                            </li>
                        @endforeach
                    </ul>

                    <div class="flex items-center justify-between rounded-lg bg-brand-100 px-3 py-2 text-sm font-bold text-brand-900 dark:bg-gray-700 dark:text-white">
                        <span>الإجمالي</span>
                        <span>{{ number_format($this->cartTotal, 0) }} د.ع</span>
                    </div>

                    <div>
                        <label class="tenant-label !mb-1 text-xs">ملاحظات (اختياري)</label>
                        <input wire:model="purchase_notes" class="tenant-input !py-2 text-sm" placeholder="ملاحظة عامة لهذه الفاتورة">
                    </div>

                    <button type="button" wire:click="submitPurchases" class="tenant-btn-primary w-full !py-2.5 text-sm" wire:loading.attr="disabled" wire:target="submitPurchases">
                        <span wire:loading.remove wire:target="submitPurchases">حفظ {{ count($items) }} منتج للكشف</span>
                        <span wire:loading wire:target="submitPurchases">جاري الحفظ...</span>
                    </button>
                </div>
            @endif
        </div>

        {{-- دفعة --}}
        <div class="tenant-card !p-3 sm:!p-4">
            <h3 class="tenant-section-title mb-2 text-sm sm:text-base">تسجيل دفعة</h3>
            @if($displayBalance > 0)
                <p class="mb-2 text-xs text-brand-600 dark:text-gray-400">الحد الأقصى: <strong>{{ number_format($displayBalance, 0) }} د.ع</strong></p>
            @else
                <p class="mb-2 text-xs text-amber-700 dark:text-amber-400">لا يوجد رصيد متبقي لتسجيل دفعة.</p>
            @endif
            <form wire:submit.prevent="addPayment" class="space-y-2">
                <div>
                    <label class="tenant-label !mb-1 text-xs">المبلغ (د.ع) *</label>
                    <input type="number" wire:model="payment_amount" class="tenant-input !py-2 text-sm" placeholder="50000" step="1" min="1" @if($displayBalance > 0) max="{{ $displayBalance }}" @endif>
                    @error('payment_amount')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="tenant-label !mb-1 text-xs">ملاحظات</label>
                    <input wire:model="payment_notes" class="tenant-input !py-2 text-sm" placeholder="اختياري">
                </div>
                <button type="submit" class="tenant-btn-secondary w-full !py-2.5 text-sm" wire:loading.attr="disabled" wire:target="addPayment">
                    <span wire:loading.remove wire:target="addPayment">تسجيل الدفعة</span>
                    <span wire:loading wire:target="addPayment">جاري الحفظ...</span>
                </button>
            </form>
        </div>
    </div>

    {{-- تعديل شراء --}}
    @if($editingTransactionId)
        <div class="tenant-card mb-4 !p-3 border-amber-300 dark:border-amber-700 sm:!p-4">
            <div class="mb-3 flex items-center justify-between gap-2">
                <h3 class="tenant-section-title text-sm sm:text-base">تعديل شراء</h3>
                <button type="button" wire:click="cancelEditPurchase" class="text-xs font-semibold text-gray-500 hover:text-red-600">إلغاء</button>
            </div>
            <div class="space-y-2">
                <div>
                    <label class="tenant-label !mb-1 text-xs">الوصف *</label>
                    <input wire:model="edit_description" class="tenant-input !py-2 text-sm">
                    @error('edit_description')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                </div>
                <div class="grid grid-cols-2 gap-2">
                    <div>
                        <label class="tenant-label !mb-1 text-xs">الكمية *</label>
                        <input type="number" wire:model="edit_quantity" class="tenant-input !py-2 text-sm" step="1" min="1" inputmode="numeric">
                        @error('edit_quantity')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                    <div>
                        <label class="tenant-label !mb-1 text-xs">السعر (د.ع) *</label>
                        <input type="number" wire:model="edit_unit_price" class="tenant-input !py-2 text-sm" step="1" min="1">
                        @error('edit_unit_price')<p class="text-xs text-red-600">{{ $message }}</p>@enderror
                    </div>
                </div>
                <div>
                    <label class="tenant-label !mb-1 text-xs">ملاحظات</label>
                    <input wire:model="edit_notes" class="tenant-input !py-2 text-sm" placeholder="اختياري">
                </div>
                <button type="button" wire:click="saveEditPurchase" class="tenant-btn-primary w-full !py-2.5 text-sm" wire:loading.attr="disabled" wire:target="saveEditPurchase">
                    <span wire:loading.remove wire:target="saveEditPurchase">حفظ التعديل</span>
                    <span wire:loading wire:target="saveEditPurchase">جاري الحفظ...</span>
                </button>
            </div>
        </div>
    @endif

    <div class="tenant-card overflow-hidden !p-0" wire:key="ledger-table-{{ $customer->ledgerEntries->count() }}-{{ $displayBalance }}">
        <div class="border-b border-brand-200 px-3 py-2.5 dark:border-gray-700 sm:px-4">
            <h3 class="tenant-section-title text-sm sm:text-base">كشف الحساب</h3>
        </div>

        <div class="tenant-mobile-list">
            @forelse($customer->ledgerEntries as $entry)
                @php
                    $purchase = $entry->type->value === 'invoice' && $entry->reference_type
                        ? $purchases->firstWhere('id', $entry->reference_id)
                        : null;
                @endphp
                <article class="tenant-mobile-list-item !space-y-2 !p-3">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <p class="tenant-mobile-label">{{ $entry->created_at->format('Y-m-d') }} — {{ $entry->type->label() }}</p>
                            <p class="mt-0.5 text-sm text-brand-900 dark:text-white">{{ $entry->description }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-bold text-brand-900 dark:text-white">{{ number_format($entry->balance_after, 0) }} د.ع</p>
                    </div>
                    <div class="flex flex-wrap items-center gap-2 text-xs">
                        @if($entry->debit > 0)
                            <span class="font-semibold text-red-600 dark:text-red-400">شراء: {{ number_format($entry->debit, 0) }} د.ع</span>
                        @endif
                        @if($entry->credit > 0)
                            <span class="font-semibold text-green-700 dark:text-green-400">دفعة: {{ number_format($entry->credit, 0) }} د.ع</span>
                        @endif
                        @if($purchase)
                            <button type="button" wire:click="startEditPurchase({{ $purchase->id }})" class="rounded-md bg-amber-100 px-2 py-1 font-semibold text-amber-800 dark:bg-amber-900/40 dark:text-amber-200">تعديل</button>
                        @endif
                    </div>
                </article>
            @empty
                <div class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">
                    لا توجد حركات بعد — أضف منتجات من النموذج أعلاه
                </div>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead>
                    <tr>
                        <th>التاريخ</th>
                        <th>النوع</th>
                        <th>الوصف</th>
                        <th>شراء (مدين)</th>
                        <th>دفعة (دائن)</th>
                        <th>الرصيد</th>
                        <th></th>
                    </tr>
                </thead>
                <tbody>
                    @forelse($customer->ledgerEntries as $entry)
                        @php
                            $purchase = $entry->type->value === 'invoice' && $entry->reference_type
                                ? $purchases->firstWhere('id', $entry->reference_id)
                                : null;
                        @endphp
                        <tr>
                            <td>{{ $entry->created_at->format('Y-m-d') }}</td>
                            <td>{{ $entry->type->label() }}</td>
                            <td>{{ $entry->description }}</td>
                            <td class="font-semibold text-red-600 dark:text-red-400">
                                {{ $entry->debit > 0 ? number_format($entry->debit, 0).' د.ع' : '—' }}
                            </td>
                            <td class="font-semibold text-green-700 dark:text-green-400">
                                {{ $entry->credit > 0 ? number_format($entry->credit, 0).' د.ع' : '—' }}
                            </td>
                            <td class="font-bold">{{ number_format($entry->balance_after, 0) }} د.ع</td>
                            <td>
                                @if($purchase)
                                    <button type="button" wire:click="startEditPurchase({{ $purchase->id }})" class="text-xs font-semibold text-amber-700 hover:underline dark:text-amber-300">تعديل</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="py-10 text-center text-gray-500 dark:text-gray-400">
                                لا توجد حركات بعد — أضف منتجات من النموذج أعلاه
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
