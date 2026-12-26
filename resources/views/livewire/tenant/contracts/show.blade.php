@use('App\Support\Money')
@use('App\Enums\ContractStatus')
@use('App\Enums\PaymentKind')
@use('App\Enums\PaymentStatus')
<div class="space-y-4">
    <div class="flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('tenant.customers.show', [$tenant, $contract->customer]) }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-accent">← {{ $contract->customer->name }}</a>
        <div class="flex flex-wrap gap-2">
            <a href="{{ route('tenant.contracts.print', [$tenant, $contract]) }}" target="_blank" class="tenant-btn-outline !px-3 !py-1.5 text-xs">طباعة العقد</a>
            @if($contract->status !== ContractStatus::Cancelled && auth()->user()->can('cancel', $contract))
                <button type="button" wire:click="openCancelForm" class="tenant-btn-outline !px-3 !py-1.5 text-xs !text-red-600 dark:!text-red-400">إلغاء العقد</button>
            @endif
        </div>
    </div>

    @if($contract->status === ContractStatus::Cancelled)
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200">
            <strong>عقد ملغي</strong> بتاريخ <bdi>{{ $contract->cancelled_at?->format('Y-m-d') }}</bdi>. السبب: {{ $contract->cancel_reason }}
        </div>
    @endif

    @if($showCancelForm && $contract->status !== ContractStatus::Cancelled)
        <form wire:submit="cancelContract" class="tenant-card space-y-3 !border-red-300 dark:!border-red-800">
            <h3 class="tenant-section-title">إلغاء العقد</h3>
            <div class="space-y-2 text-sm text-gray-700 dark:text-gray-300">
                @if($contract->isActive())
                    <label class="flex items-start gap-2"><input type="radio" wire:model="cancel_mode" value="keep" class="mt-1"><span><strong>إبقاء الدفعات:</strong> المبالغ المستلمة تبقى مسجلة، ويُلغى المتبقي فقط.</span></label>
                @endif
                <label class="flex items-start gap-2"><input type="radio" wire:model="cancel_mode" value="reverse" class="mt-1"><span><strong>عقد أُدخل بالخطأ:</strong> تُلغى أيضاً المقدمة وكل دفعات العقد.</span></label>
            </div>
            <div>
                <label class="tenant-label" for="reason">سبب الإلغاء *</label>
                <input id="reason" wire:model="reason" class="tenant-input">
                @error('reason')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                @error('contract')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div class="flex gap-3">
                <button type="submit" class="tenant-btn-danger" wire:confirm="إلغاء العقد نهائي ولا يمكن التراجع عنه. هل تريد المتابعة؟" wire:loading.attr="disabled" wire:target="cancelContract">تأكيد الإلغاء</button>
                <button type="button" wire:click="$set('showCancelForm', false)" class="tenant-btn-outline">رجوع</button>
            </div>
        </form>
    @endif

    <div class="grid gap-4 xl:grid-cols-3">
        <div class="tenant-card space-y-4 xl:col-span-2">
            <div class="flex items-center justify-between gap-2">
                <h3 class="tenant-section-title">ملخص العقد <bdi>{{ $contract->contract_number }}</bdi></h3>
                @include('partials.contract-status', ['status' => $contract->status])
            </div>
            <dl class="grid grid-cols-2 gap-3 sm:grid-cols-3">
                @foreach([
                    'السعر النقدي' => $contract->cash_price,
                    'الزيادة' => $contract->markup_amount,
                    'السعر الإجمالي' => $contract->total_price,
                    'المقدمة' => $contract->down_payment,
                    'المبلغ المقسط' => $contract->financed_amount,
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
                    <li class="flex justify-between gap-3"><span>{{ $item->description }} × {{ number_format($item->quantity) }}</span><strong class="shrink-0">{{ Money::format($item->total) }}</strong></li>
                @endforeach
            </ul>

            <div class="border-t border-brand-100 pt-3 text-sm text-gray-700 dark:border-gray-700 dark:text-gray-300">
                @if($showDetailsForm)
                    <form wire:submit="saveDetails" class="grid gap-3 sm:grid-cols-2">
                        <div><label class="tenant-label" for="guarantor_name">اسم الكفيل</label><input id="guarantor_name" wire:model="guarantor_name" class="tenant-input">@error('guarantor_name')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                        <div><label class="tenant-label" for="guarantor_phone">هاتف الكفيل</label><input id="guarantor_phone" type="tel" dir="ltr" wire:model="guarantor_phone" class="tenant-input">@error('guarantor_phone')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror</div>
                        <div class="sm:col-span-2"><label class="tenant-label" for="guarantor_address">عنوان الكفيل</label><input id="guarantor_address" wire:model="guarantor_address" class="tenant-input"></div>
                        <div class="sm:col-span-2"><label class="tenant-label" for="notes">ملاحظات</label><textarea id="notes" wire:model="notes" class="tenant-input" rows="2"></textarea></div>
                        <div class="flex gap-3 sm:col-span-2"><button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled" wire:target="saveDetails">حفظ</button><button type="button" wire:click="$set('showDetailsForm', false)" class="tenant-btn-outline">إلغاء</button></div>
                    </form>
                @else
                    <p><strong>الكفيل:</strong> {{ $contract->guarantor_name ?: 'لا يوجد' }} @if($contract->guarantor_phone)<bdi>({{ $contract->guarantor_phone }})</bdi>@endif {{ $contract->guarantor_address }}</p>
                    @if($contract->notes)<p class="mt-1"><strong>ملاحظات:</strong> {{ $contract->notes }}</p>@endif
                    @if($contract->creator)<p class="mt-1"><strong>أنشأ العقد:</strong> {{ $contract->creator->name }}</p>@endif
                    @can('update', $contract)<button type="button" wire:click="openDetailsForm" class="mt-2 text-xs font-semibold text-brand-600 hover:underline dark:text-brand-accent">تعديل الكفيل والملاحظات</button>@endcan
                @endif
            </div>
        </div>

        @if($contract->isActive())
            <form wire:submit="pay" id="pay" class="tenant-card h-fit space-y-3">
                <h3 class="tenant-section-title">تسديد</h3>
                <div>
                    <label class="tenant-label" for="amount">المبلغ (د.ع) *</label>
                    <x-money-input model="amount" />
                    <p class="mt-1 text-xs text-brand-600 dark:text-gray-400">المقترح هو أقرب قسط غير مسدد. الحد الأقصى {{ Money::format($contract->remaining()) }}.</p>
                    @error('amount')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="tenant-label" for="method">طريقة الدفع</label>
                    <select id="method" wire:model="method" class="tenant-input">@foreach($methods as $option)<option value="{{ $option->value }}">{{ $option->label() }}</option>@endforeach</select>
                </div>
                <div>
                    <label class="tenant-label" for="paid_at">تاريخ الدفع</label>
                    <input id="paid_at" type="datetime-local" wire:model="paid_at" class="tenant-input">
                    @error('paid_at')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div><label class="tenant-label" for="payment_notes">ملاحظات</label><input id="payment_notes" wire:model="payment_notes" class="tenant-input"></div>
                <button type="submit" class="tenant-btn-primary w-full" wire:loading.attr="disabled" wire:target="pay">
                    <span wire:loading.remove wire:target="pay">تسجيل الدفعة</span><span wire:loading wire:target="pay">جاري الحفظ...</span>
                </button>
            </form>
        @endif
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <h3 class="tenant-section-title border-b border-brand-200 px-4 py-3 dark:border-gray-700">جدول الأقساط</h3>
        <div class="overflow-x-auto">
            <table class="tenant-table">
                <thead><tr><th class="!px-2 sm:!px-4">القسط</th><th class="!px-2 sm:!px-4">الاستحقاق</th><th class="!px-2 sm:!px-4">المبلغ</th><th class="hidden sm:table-cell">المسدد</th><th class="!px-2 sm:!px-4">الحالة</th></tr></thead>
                <tbody>
                    @foreach($contract->installments as $installment)
                        <tr wire:key="i-{{ $installment->id }}">
                            <td class="!px-2 sm:!px-4">{{ $installment->number }}</td>
                            <td class="whitespace-nowrap !px-2 sm:!px-4">{{ $installment->due_date->format('Y-m-d') }}</td>
                            <td class="!px-2 font-semibold sm:!px-4">{{ Money::format($installment->amount) }}@if($installment->paid_amount > 0 && $installment->remaining() > 0)<span class="block text-xs font-normal">باقي {{ Money::format($installment->remaining()) }}</span>@endif</td>
                            <td class="hidden sm:table-cell">{{ Money::format($installment->paid_amount) }}</td>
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
        <h3 class="tenant-section-title border-b border-brand-200 px-4 py-3 dark:border-gray-700">الدفعات</h3>
        <div class="divide-y divide-brand-100 dark:divide-gray-700">
            @forelse($payments as $payment)
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3" wire:key="p-{{ $payment->id }}">
                    <div>
                        <p class="font-semibold text-brand-900 dark:text-white">{{ Money::format($payment->amount) }} @include('partials.payment-status', ['status' => $payment->status])</p>
                        <p class="text-xs text-brand-600 dark:text-gray-400">
                            <bdi>{{ $payment->payment_number }}</bdi> — <bdi>{{ $payment->paid_at->format('Y-m-d H:i') }}</bdi> — {{ $payment->method->label() }} —
                            {{ $payment->kind === PaymentKind::DownPayment ? 'مقدمة' : 'القسط '.$payment->allocations->map(fn ($allocation) => $allocation->installment->number)->join('، ') }}
                            @if($payment->creator) — سجّلها {{ $payment->creator->name }}@endif
                        </p>
                    </div>
                    <div class="flex gap-2">
                        <a href="{{ route('tenant.payments.receipt', [$tenant, $payment]) }}" target="_blank" class="tenant-btn-outline !px-3 !py-1.5 text-xs">طباعة الوصل</a>
                        @if($payment->status === PaymentStatus::Completed && $payment->kind === PaymentKind::Installment && $contract->status !== ContractStatus::Cancelled && auth()->user()->can('cancel', $payment))
                            <button type="button" wire:click="cancelPayment({{ $payment->id }})" wire:confirm="إلغاء الدفعة {{ $payment->payment_number }} بمبلغ {{ Money::format($payment->amount) }}؟" wire:loading.attr="disabled" wire:target="cancelPayment" class="tenant-btn-outline !px-3 !py-1.5 text-xs !text-red-600 dark:!text-red-400">إلغاء الدفعة</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد دفعات</p>
            @endforelse
        </div>
    </div>
</div>
