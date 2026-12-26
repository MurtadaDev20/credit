@use('App\Support\Money')
<div class="grid items-start gap-4 xl:grid-cols-2">
    <div class="space-y-4">
        <div class="tenant-card grid gap-4 sm:grid-cols-2">
            <div>
                <label class="tenant-label" for="customer_id">العميل *</label>
                <select id="customer_id" wire:model="customer_id" class="tenant-input">
                    <option value="">— اختر —</option>
                    @foreach($customers as $customer)<option value="{{ $customer->id }}">{{ $customer->name }}{{ $customer->phone ? ' — '.$customer->phone : '' }}</option>@endforeach
                </select>
                @error('customer_id')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="contract_date">تاريخ العقد *</label>
                <input id="contract_date" type="date" wire:model.live="contract_date" class="tenant-input">
                @error('contract_date')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="tenant-card space-y-3" data-tour="contract-items">
            <h3 class="tenant-section-title">المواد</h3>
            <div>
                <label class="tenant-label" for="description">وصف المادة *</label>
                <input id="description" wire:model="description" class="tenant-input" placeholder="مثال: ثلاجة 16 قدم" wire:keydown.enter.prevent="addItem">
                @error('description')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="grid grid-cols-2 gap-3">
                <div>
                    <label class="tenant-label" for="quantity">الكمية *</label>
                    <input id="quantity" type="number" wire:model="quantity" class="tenant-input" step="1" min="1" inputmode="numeric">
                    @error('quantity')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="tenant-label" for="unit_price">السعر النقدي (د.ع) *</label>
                    <x-money-input model="unit_price" wire:keydown.enter.prevent="addItem" />
                    @error('unit_price')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
            </div>
            <button type="button" wire:click="addItem" class="tenant-btn-outline w-full" wire:loading.attr="disabled" wire:target="addItem">+ إضافة مادة</button>
            @error('items')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror

            @if($items !== [])
                <ul class="space-y-1.5">
                    @foreach($items as $index => $item)
                        <li class="flex items-center justify-between gap-2 rounded-lg bg-brand-50/80 px-2.5 py-2 text-sm dark:bg-gray-700/50" wire:key="item-{{ $index }}">
                            <div class="min-w-0 flex-1">
                                <p class="truncate font-semibold text-brand-900 dark:text-white">{{ $item['description'] }}</p>
                                <p class="text-xs text-brand-600 dark:text-gray-400">{{ number_format($item['quantity']) }} × {{ number_format($item['unit_price']) }} = {{ Money::format($item['quantity'] * $item['unit_price']) }}</p>
                            </div>
                            <button type="button" wire:click="removeItem({{ $index }})" class="shrink-0 rounded-md px-2 py-1 text-xs font-semibold text-red-600 hover:bg-red-50 dark:hover:bg-red-900/30 dark:text-red-400" aria-label="حذف {{ $item['description'] }}">✕</button>
                        </li>
                    @endforeach
                </ul>
                <div class="flex items-center justify-between rounded-lg bg-brand-100 px-3 py-2 text-sm font-bold text-brand-900 dark:bg-gray-700 dark:text-white">
                    <span>السعر النقدي</span><span>{{ Money::format($cashPrice) }}</span>
                </div>
            @endif
        </div>

        <div class="tenant-card grid gap-4 sm:grid-cols-2" data-tour="contract-plan">
            <h3 class="tenant-section-title sm:col-span-2">شروط التقسيط</h3>
            <div>
                <label class="tenant-label" for="markup_type">الزيادة</label>
                <select id="markup_type" wire:model.live="markup_type" class="tenant-input">
                    @foreach($markupTypes as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                </select>
            </div>
            @if($markup_type !== 'none')
                <div wire:key="markup-value-{{ $markup_type }}">
                    <label class="tenant-label" for="markup_value">{{ $markup_type === 'percent' ? 'النسبة (%) *' : 'مبلغ الزيادة (د.ع) *' }}</label>
                    @if($markup_type === 'percent')
                        <input id="markup_value" type="number" wire:model.live.debounce.400ms="markup_value" class="tenant-input" min="0" step="0.01" inputmode="decimal">
                    @else
                        <x-money-input model="markup_value" live />
                    @endif
                    @error('markup_value')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label class="tenant-label" for="down_payment">المقدمة (د.ع)</label>
                <x-money-input model="down_payment" live placeholder="0" />
                @error('down_payment')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="frequency">الدورية *</label>
                <select id="frequency" wire:model.live="frequency" class="tenant-input">
                    @foreach($frequencies as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="tenant-label" for="plan_by">طريقة التقسيط *</label>
                <select id="plan_by" wire:model.live="plan_by" class="tenant-input">
                    <option value="amount">أحدد مبلغ القسط</option>
                    <option value="count">أحدد عدد الأقساط</option>
                </select>
                @error('plan_by')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            @if($plan_by === 'amount')
                <div wire:key="installment-amount">
                    <label class="tenant-label" for="installment_amount">{{ $frequency === 'weekly' ? 'مبلغ القسط الأسبوعي' : 'مبلغ القسط الشهري' }} (د.ع) *</label>
                    <x-money-input model="installment_amount" live placeholder="مثال: 50,000" />
                    @error('installment_amount')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
            @else
                <div wire:key="installments-count">
                    <label class="tenant-label" for="installments_count">عدد الأقساط *</label>
                    <input id="installments_count" type="number" wire:model.live.debounce.400ms="installments_count" class="tenant-input" min="1" max="60" step="1" inputmode="numeric">
                    @error('installments_count')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
            @endif
            <div>
                <label class="tenant-label" for="first_due_date">تاريخ أول قسط *</label>
                <input id="first_due_date" type="date" wire:model.live="first_due_date" class="tenant-input">
                @error('first_due_date')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>

        <div class="tenant-card grid gap-4 sm:grid-cols-2">
            <h3 class="tenant-section-title sm:col-span-2">الكفيل (اختياري)</h3>
            <div>
                <label class="tenant-label" for="guarantor_name">الاسم</label>
                <input id="guarantor_name" wire:model="guarantor_name" class="tenant-input">
                @error('guarantor_name')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="guarantor_phone">الهاتف</label>
                <input id="guarantor_phone" type="tel" dir="ltr" wire:model="guarantor_phone" class="tenant-input">
                @error('guarantor_phone')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="tenant-label" for="guarantor_address">العنوان</label>
                <input id="guarantor_address" wire:model="guarantor_address" class="tenant-input">
                @error('guarantor_address')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="sm:col-span-2">
                <label class="tenant-label" for="notes">ملاحظات</label>
                <textarea id="notes" wire:model="notes" class="tenant-input" rows="2"></textarea>
                @error('notes')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>
    </div>

    <div class="tenant-card space-y-4" data-tour="contract-save">
        <h3 class="tenant-section-title">معاينة الجدول</h3>
        @if($schedule)
            <dl class="grid grid-cols-2 gap-3 text-sm">
                <div><dt class="tenant-stat-muted">السعر النقدي</dt><dd class="tenant-mobile-value">{{ Money::format($schedule->cashPrice) }}</dd></div>
                <div><dt class="tenant-stat-muted">الزيادة</dt><dd class="tenant-mobile-value">{{ Money::format($schedule->markupAmount) }}</dd></div>
                <div><dt class="tenant-stat-muted">السعر الإجمالي</dt><dd class="tenant-mobile-value">{{ Money::format($schedule->totalPrice) }}</dd></div>
                <div><dt class="tenant-stat-muted">المقدمة</dt><dd class="tenant-mobile-value">{{ Money::format($schedule->downPayment) }}</dd></div>
                <div class="col-span-2 rounded-lg bg-brand-100 px-3 py-2 dark:bg-gray-700"><dt class="tenant-stat-muted">المبلغ المقسط</dt><dd class="text-lg font-bold text-brand-900 dark:text-white">{{ Money::format($schedule->financedAmount) }}</dd></div>
                <div><dt class="tenant-stat-muted">{{ $frequency === 'weekly' ? 'عدد الأسابيع' : 'عدد الأشهر' }}</dt><dd class="tenant-mobile-value">{{ count($schedule->installments) }}</dd></div>
                <div><dt class="tenant-stat-muted">القسط الأخير</dt><dd class="tenant-mobile-value">{{ Money::format(last($schedule->installments)['amount']) }}</dd></div>
            </dl>
            <div class="max-h-96 overflow-y-auto">
                <table class="tenant-table">
                    <thead><tr><th class="!px-2">القسط</th><th class="!px-2">التاريخ</th><th class="!px-2">المبلغ</th></tr></thead>
                    <tbody>
                        @foreach($schedule->installments as $row)
                            <tr><td class="!px-2 !py-2">{{ $row['number'] }}</td><td class="!px-2 !py-2">{{ $row['due_date']->format('Y-m-d') }}</td><td class="!px-2 !py-2 font-semibold">{{ Money::format($row['amount']) }}</td></tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @elseif($previewError)
            <p class="text-sm font-semibold text-red-600 dark:text-red-400">{{ $previewError }}</p>
        @else
            <p class="text-sm text-brand-600 dark:text-gray-400">{{ $items === [] ? 'أضف مادة لعرض جدول الأقساط.' : 'اكتب مبلغ القسط لعرض عدد الأقساط والجدول.' }}</p>
        @endif

        <div class="flex gap-3">
            <button type="button" wire:click="save" class="tenant-btn-primary flex-1" wire:loading.attr="disabled" wire:target="save, addItem">
                <span wire:loading.remove wire:target="save">حفظ العقد</span>
                <span wire:loading wire:target="save">جاري الحفظ...</span>
            </button>
            <a href="{{ route('tenant.contracts.index', $tenant) }}" class="tenant-btn-outline">إلغاء</a>
        </div>
    </div>
</div>
