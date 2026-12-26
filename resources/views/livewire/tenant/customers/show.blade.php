@use('App\Support\Money')
<div>
    @if($isNewCustomer)
        <div class="tenant-alert-success mb-4">
            <p class="font-bold">تم إنشاء حساب العميل بنجاح</p>
            <p class="mt-1 text-sm">يمكن للعميل الدخول من <strong>/portal/login</strong> بالهاتف <strong dir="ltr">{{ $customer->phone }}</strong> وكلمة المرور <strong dir="ltr">{{ $tempPassword }}</strong></p>
        </div>
    @endif
    @if($newPassword !== '')
        <div class="tenant-alert-success mb-4" role="status">
            <p class="font-bold">كلمة المرور المؤقتة الجديدة: <strong dir="ltr" class="select-all">{{ $newPassword }}</strong></p>
            <p class="mt-1 text-sm">أعطها للعميل الآن، فلن تظهر مرة أخرى بعد مغادرة الصفحة. يدخل بها من <strong>/portal/login</strong> بالهاتف <strong dir="ltr">{{ $customer->phone }}</strong> ثم يختار كلمة مرور جديدة.</p>
        </div>
    @endif

    <div class="mb-3 flex flex-wrap items-center justify-between gap-2">
        <a href="{{ route('tenant.customers.index', $tenant) }}" class="text-sm font-semibold text-brand-600 hover:underline dark:text-brand-accent">← العودة للعملاء</a>
        <div class="flex flex-wrap gap-2">
            <button type="button" wire:click="toggleEditHistory" class="tenant-btn-outline !px-3 !py-1.5 text-xs">
                {{ $showEditHistory ? 'إخفاء سجل التعديلات' : 'سجل التعديلات' }}
            </button>
            @if($customer->user && auth()->user()->can('resetPassword', $customer))
                <button type="button" wire:click="resetPassword" wire:confirm="إنشاء كلمة مرور جديدة لهذا العميل؟ ستتوقف كلمة مروره الحالية في سوقك فقط." wire:loading.attr="disabled" wire:target="resetPassword" class="tenant-btn-outline !px-3 !py-1.5 text-xs">كلمة مرور جديدة</button>
            @endif
            <a href="{{ route('tenant.contracts.create', $tenant) }}?customer={{ $customer->id }}" class="tenant-btn-primary !px-3 !py-1.5 text-xs">+ عقد أقساط جديد</a>
            <a href="{{ route('tenant.customers.statement.print', [$tenant, $customer]) }}" target="_blank" class="tenant-btn-outline !px-3 !py-1.5 text-xs">طباعة الكشف</a>
        </div>
    </div>

    <div class="mb-4 tenant-card !p-3">
        <p class="font-bold text-brand-900 dark:text-white">{{ $customer->name }}</p>
        <p class="text-sm text-brand-600 dark:text-gray-400"><bdi>{{ $customer->phone ?? '—' }}</bdi></p>
    </div>

    <div class="mb-4 grid gap-3 sm:grid-cols-3">
        <div class="tenant-card !p-3 text-center">
            <p class="tenant-stat-muted">المتبقي الكلي</p>
            <p class="text-xl font-bold text-brand-900 dark:text-white">{{ Money::format($customer->balance) }}</p>
        </div>
        <div class="tenant-card !p-3 text-center">
            <p class="tenant-stat-muted">المتأخر{{ $overdueCount > 0 ? ' ('.$overdueCount.' قسط)' : '' }}</p>
            <p class="text-xl font-bold {{ $overdueAmount > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">{{ Money::format($overdueAmount) }}</p>
        </div>
        <div class="tenant-card !p-3 text-center">
            <p class="tenant-stat-muted">القسط القادم @if($nextInstallment)<bdi>({{ $nextInstallment->due_date->format('Y-m-d') }})</bdi>@endif</p>
            <p class="text-xl font-bold text-brand-900 dark:text-white">{{ $nextInstallment ? Money::format($nextInstallment->remaining()) : '—' }}</p>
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
                            <span class="font-semibold text-red-600 dark:text-red-400">قبل:</span>
                            {{ $old['description'] ?? '—' }} —
                            كمية {{ (int) ($old['quantity'] ?? 0) }} ×
                            {{ number_format((int) ($old['unit_price'] ?? 0), 0) }} =
                            {{ number_format((int) ($old['total'] ?? 0), 0) }} د.ع
                        </div>
                        <div>
                            <span class="font-semibold text-green-700 dark:text-green-400">بعد:</span>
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

    @if($legacyBalance > 0)
        <form wire:submit="addPayment" class="tenant-card mb-4 space-y-3 !p-3 sm:!p-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <h3 class="tenant-section-title text-sm sm:text-base">الرصيد السابق</h3>
                <strong class="text-red-600 dark:text-red-400">{{ Money::format($legacyBalance) }}</strong>
            </div>
            <div class="grid gap-3 sm:grid-cols-3 sm:items-start">
                <div>
                    <label class="tenant-label !mb-1 text-xs" for="payment_amount">المبلغ (د.ع) *</label>
                    <x-money-input model="payment_amount" class="!py-2 text-sm" />
                    @error('payment_amount')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="tenant-label !mb-1 text-xs" for="payment_notes">ملاحظات</label>
                    <input id="payment_notes" wire:model="payment_notes" class="tenant-input !py-2 text-sm" placeholder="اختياري">
                </div>
                <button type="submit" class="tenant-btn-secondary w-full !py-2.5 text-sm sm:mt-5" wire:loading.attr="disabled" wire:target="addPayment">
                    <span wire:loading.remove wire:target="addPayment">تسديد الرصيد السابق</span>
                    <span wire:loading wire:target="addPayment">جاري الحفظ...</span>
                </button>
            </div>
        </form>
    @endif

    <div class="tenant-card mb-4 overflow-hidden !p-0">
        <h3 class="tenant-section-title border-b border-brand-200 px-3 py-2.5 text-sm dark:border-gray-700 sm:px-4 sm:text-base">العقود</h3>
        <div class="divide-y divide-brand-100 dark:divide-gray-700">
            @forelse($contracts as $contract)
                <a href="{{ route('tenant.contracts.show', [$tenant, $contract]) }}" class="grid gap-2 px-3 py-3 hover:bg-brand-50/80 dark:hover:bg-gray-700/40 sm:grid-cols-3 sm:items-center sm:px-4" wire:key="c-{{ $contract->id }}">
                    <div class="flex items-center justify-between gap-2 sm:justify-start">
                        <span class="font-semibold text-brand-900 dark:text-white"><bdi>{{ $contract->contract_number }}</bdi></span>
                        @include('partials.contract-status', ['status' => $contract->status])
                    </div>
                    <p class="text-sm text-gray-700 dark:text-gray-300">المتبقي <strong>{{ Money::format($contract->remaining()) }}</strong> من {{ Money::format($contract->total_price) }}</p>
                    @if($contract->status !== \App\Enums\ContractStatus::Cancelled)@include('partials.paid-progress', ['percent' => $contract->paidPercent()])@endif
                </a>
            @empty
                <p class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد عقود</p>
            @endforelse
        </div>
        @if($contracts->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $contracts->links() }}</div>@endif
    </div>

    <div class="tenant-card overflow-hidden !p-0">
        <h3 class="tenant-section-title border-b border-brand-200 px-3 py-2.5 text-sm dark:border-gray-700 sm:px-4 sm:text-base">كشف الحساب</h3>

        <div class="tenant-mobile-list">
            @forelse($entries as $entry)
                <article class="tenant-mobile-list-item !space-y-2 !p-3" wire:key="lm-{{ $entry->id }}">
                    <div class="tenant-mobile-row">
                        <div class="min-w-0">
                            <p class="tenant-mobile-label">{{ $entry->created_at->format('Y-m-d') }} — {{ $entry->type->label() }}</p>
                            <p class="mt-0.5 text-sm text-brand-900 dark:text-white">{{ $entry->description }}</p>
                        </div>
                        <p class="shrink-0 text-sm font-bold text-brand-900 dark:text-white">{{ Money::format($entry->balance_after) }}</p>
                    </div>
                    <div class="flex flex-wrap gap-2 text-xs font-semibold">
                        @if($entry->debit > 0)<span class="text-red-600 dark:text-red-400">عليه: {{ Money::format($entry->debit) }}</span>@endif
                        @if($entry->credit > 0)<span class="text-green-700 dark:text-green-400">له: {{ Money::format($entry->credit) }}</span>@endif
                    </div>
                </article>
            @empty
                <p class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">لا توجد حركات بعد</p>
            @endforelse
        </div>

        <div class="tenant-desktop-only tenant-table-wrap">
            <table class="tenant-table tenant-table-scroll">
                <thead><tr><th>التاريخ</th><th>النوع</th><th>الوصف</th><th>عليه</th><th>له</th><th>الرصيد</th></tr></thead>
                <tbody>
                    @forelse($entries as $entry)
                        <tr wire:key="ld-{{ $entry->id }}">
                            <td>{{ $entry->created_at->format('Y-m-d') }}</td>
                            <td>{{ $entry->type->label() }}</td>
                            <td>{{ $entry->description }}</td>
                            <td class="font-semibold text-red-600 dark:text-red-400">{{ $entry->debit > 0 ? Money::format($entry->debit) : '—' }}</td>
                            <td class="font-semibold text-green-700 dark:text-green-400">{{ $entry->credit > 0 ? Money::format($entry->credit) : '—' }}</td>
                            <td class="font-bold">{{ Money::format($entry->balance_after) }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-10 text-center text-gray-500 dark:text-gray-400">لا توجد حركات بعد</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($entries->hasPages())<div class="border-t border-brand-200 px-4 py-3 dark:border-gray-700">{{ $entries->links() }}</div>@endif
    </div>
</div>
