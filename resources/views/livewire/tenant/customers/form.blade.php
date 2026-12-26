<div class="mx-auto max-w-2xl">
    @if($errorMessage)
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300">
            {{ $errorMessage }}
        </div>
    @endif

    @if($errors->any())
        <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 dark:border-red-800 dark:bg-red-900/30 dark:text-red-300">
            <p class="font-semibold">يرجى تصحيح الأخطاء التالية:</p>
            <ul class="mt-2 list-inside list-disc space-y-1">
                @foreach($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form data-tour="customer-form" wire:submit.prevent="save" class="tenant-card space-y-5">
        <div>
            <label class="tenant-label">الاسم الكامل *</label>
            <input wire:model="name" class="tenant-input" autofocus>
            @error('name')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        <div>
            <label class="tenant-label">رقم الهاتف *</label>
            <input wire:model="phone" class="tenant-input" dir="ltr" @if($customer) readonly @endif placeholder="07XXXXXXXXX">
            @if($customer)<p class="mt-1 text-xs text-gray-500 dark:text-gray-400">لا يمكن تغيير رقم الهاتف</p>@endif
            @error('phone')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>
        @unless($customer)
            <div>
                <label class="tenant-label">كلمة المرور المؤقتة *</label>
                <input wire:model="temporary_password" class="tenant-input" dir="ltr">
                @error('temporary_password')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
        @endunless
        <div>
            <label class="tenant-label">العنوان</label>
            <textarea wire:model="address" class="tenant-input" rows="2"></textarea>
        </div>
        <div>
            <label class="tenant-label">ملاحظات</label>
            <textarea wire:model="notes" class="tenant-input" rows="2"></textarea>
        </div>
        <div class="flex flex-wrap gap-3">
            <button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled" wire:target="save">
                <span wire:loading.remove wire:target="save">{{ $customer ? 'حفظ التعديلات' : 'إنشاء العميل وفتح كشف الحساب' }}</span>
                <span wire:loading wire:target="save">جاري الحفظ...</span>
            </button>
            <a href="{{ route('tenant.customers.index', $tenant) }}" class="tenant-btn-outline">إلغاء</a>
        </div>
        @unless($customer)
            <p class="text-xs text-brand-600 dark:text-gray-400">بعد الإنشاء ستنتقل مباشرة لصفحة العميل، ومنها تنشئ له عقد أقساط.</p>
        @endunless
    </form>
</div>
