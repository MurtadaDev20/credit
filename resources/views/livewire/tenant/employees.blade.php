<div class="mx-auto max-w-3xl space-y-6">
    @if($newPassword !== '')
        <div class="tenant-alert-success" role="status">
            <p class="font-bold">كلمة المرور المؤقتة للموظف {{ $passwordFor }}: <strong dir="ltr" class="select-all">{{ $newPassword }}</strong></p>
            <p class="mt-1 text-sm">أعطها للموظف الآن، فلن تظهر مرة أخرى. يدخل بها من <strong dir="ltr">/app/login</strong> بالهاتف <strong dir="ltr">{{ $passwordPhone }}</strong> ثم يختار كلمة مرور جديدة.</p>
        </div>
    @endif

    @error('limit')
        <div class="rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm font-semibold text-red-800 dark:border-red-900 dark:bg-red-950/40 dark:text-red-200" role="alert">{{ $message }}</div>
    @enderror

    <form data-tour="add-employee" wire:submit="add" class="tenant-card space-y-4">
        <div>
            <h2 class="tenant-section-title">إضافة موظف</h2>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">يضيف العملاء والعقود ويسجل الدفعات ويطبع. لا يلغي عقداً أو دفعة، ولا يرى التقارير والإعدادات.</p>
        </div>
        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="tenant-label" for="name">الاسم *</label>
                <input id="name" type="text" wire:model="name" class="tenant-input">
                @error('name')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="phone">رقم الهاتف (للدخول) *</label>
                <input id="phone" type="tel" wire:model="phone" class="tenant-input" dir="ltr" placeholder="07XXXXXXXXX">
                @error('phone')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        </div>
        <button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled" wire:target="add">إضافة الموظف</button>
    </form>

    <div class="tenant-card overflow-hidden !p-0">
        <div class="flex flex-wrap items-center justify-between gap-2 border-b border-brand-200 px-4 py-3 dark:border-gray-700">
            <h2 class="tenant-section-title">الموظفون</h2>
            <span class="text-xs text-brand-600 dark:text-gray-400">المستخدمون النشطون معك: {{ $usage }}</span>
        </div>
        <div class="divide-y divide-brand-100 dark:divide-gray-700">
            @forelse($employees as $employee)
                <div class="flex flex-wrap items-center justify-between gap-3 px-4 py-3" wire:key="e-{{ $employee->id }}">
                    <div class="min-w-0">
                        <p class="font-semibold text-brand-900 dark:text-white">
                            {{ $employee->name }}
                            <span class="tenant-badge {{ $employee->is_active ? 'bg-green-100 text-green-800 dark:bg-green-900/40 dark:text-green-300' : 'bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-300' }}">{{ $employee->is_active ? 'نشط' : 'موقوف' }}</span>
                        </p>
                        <p class="text-sm text-brand-600 dark:text-gray-400"><bdi>{{ $employee->phone }}</bdi></p>
                    </div>
                    <div class="flex flex-wrap gap-2">
                        @if($employee->is_active)
                            <button type="button" wire:click="resetPassword({{ $employee->id }})" wire:confirm="إنشاء كلمة مرور جديدة لهذا الموظف؟ ستتوقف كلمة مروره الحالية." wire:loading.attr="disabled" class="tenant-btn-outline !px-3 !py-1.5 text-xs">كلمة مرور جديدة</button>
                            <button type="button" wire:click="setActive({{ $employee->id }}, false)" wire:confirm="إيقاف هذا الموظف؟ لن يستطيع استخدام النظام حتى تفعّله." wire:loading.attr="disabled" class="tenant-btn-outline !px-3 !py-1.5 text-xs !text-red-600 dark:!text-red-400">إيقاف</button>
                        @else
                            <button type="button" wire:click="setActive({{ $employee->id }}, true)" wire:loading.attr="disabled" class="tenant-btn-outline !px-3 !py-1.5 text-xs">تفعيل</button>
                        @endif
                    </div>
                </div>
            @empty
                <p class="p-6 text-center text-sm text-gray-500 dark:text-gray-400">لا يوجد موظفون</p>
            @endforelse
        </div>
    </div>
</div>
