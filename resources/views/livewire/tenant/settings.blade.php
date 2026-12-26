<div class="mx-auto max-w-3xl space-y-6">
    <form data-tour="settings" wire:submit="save" class="tenant-card space-y-5">
        <h2 class="tenant-section-title">بيانات السوق</h2>

        <div>
            <span class="tenant-label">الشعار</span>
            <div class="flex flex-wrap items-center gap-4">
                @if($logo && $logo->isPreviewable())
                    <img src="{{ $logo->temporaryUrl() }}" alt="الشعار الجديد" class="h-20 w-20 shrink-0 rounded-xl border border-brand-200 bg-white object-contain dark:border-gray-600 dark:bg-gray-800">
                @else
                    <x-market-logo :tenant="$tenant" class="h-20 w-20 border border-brand-200 dark:border-gray-600">
                        <div class="flex h-20 w-20 shrink-0 items-center justify-center rounded-xl border border-dashed border-brand-200 text-xs text-gray-500 dark:border-gray-600 dark:text-gray-400">بدون شعار</div>
                    </x-market-logo>
                @endif
                <div class="flex flex-wrap gap-2">
                    <label class="tenant-btn-outline cursor-pointer !px-3 !py-1.5 text-xs focus-within:ring-2 focus-within:ring-brand-500">
                        اختر صورة
                        <input type="file" wire:model="logo" accept="image/jpeg,image/png,image/webp" class="sr-only">
                    </label>
                    @if($tenant->logo && ! $logo)
                        <button type="button" wire:click="removeLogo" wire:confirm="حذف شعار السوق؟" class="tenant-btn-outline !px-3 !py-1.5 text-xs">حذف الشعار</button>
                    @endif
                </div>
            </div>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400" wire:loading.remove wire:target="logo">
                {{ $logo ? 'اضغط «حفظ البيانات» لاعتماد الشعار.' : 'JPG أو PNG أو WEBP، حتى 2 ميغابايت. يظهر في القائمة وبوابة العميل والعقود والوصولات.' }}
            </p>
            <p class="mt-2 text-xs text-gray-500 dark:text-gray-400" wire:loading wire:target="logo">جاري رفع الصورة...</p>
            @error('logo')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <div class="grid gap-4 sm:grid-cols-2">
            <div>
                <label class="tenant-label" for="name">اسم السوق *</label>
                <input id="name" type="text" wire:model="name" class="tenant-input">
                @error('name')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="owner_name">اسم المالك *</label>
                <input id="owner_name" type="text" wire:model="owner_name" class="tenant-input">
                @error('owner_name')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="email">البريد الإلكتروني</label>
                <input id="email" type="email" wire:model="email" class="tenant-input" dir="ltr">
                @error('email')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="login_phone">رقم الهاتف (للدخول)</label>
                <input id="login_phone" type="text" value="{{ $loginPhone }}" class="tenant-input opacity-70" dir="ltr" disabled>
                <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">لتغيير الرقم راجع إدارة المنصة.</p>
            </div>
        </div>

        <div>
            <label class="tenant-label" for="address">العنوان</label>
            <textarea id="address" wire:model="address" rows="2" class="tenant-input"></textarea>
            @error('address')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled" wire:target="save,logo">حفظ البيانات</button>
    </form>

    <form wire:submit="changePassword" class="tenant-card space-y-5">
        <h2 class="tenant-section-title">تغيير كلمة المرور</h2>
        <div class="grid gap-4 sm:grid-cols-3">
            <div>
                <label class="tenant-label" for="current_password">كلمة المرور الحالية</label>
                <input id="current_password" type="password" wire:model="current_password" class="tenant-input" autocomplete="current-password">
                @error('current_password')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="password">كلمة المرور الجديدة</label>
                <input id="password" type="password" wire:model="password" class="tenant-input" autocomplete="new-password">
                @error('password')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label" for="password_confirmation">تأكيد كلمة المرور</label>
                <input id="password_confirmation" type="password" wire:model="password_confirmation" class="tenant-input" autocomplete="new-password">
            </div>
        </div>
        <button type="submit" class="tenant-btn-primary" wire:loading.attr="disabled" wire:target="changePassword">تغيير كلمة المرور</button>
    </form>
</div>
