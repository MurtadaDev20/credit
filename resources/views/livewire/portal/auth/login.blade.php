<div class="flex min-h-screen items-center justify-center p-4 bg-brand-100 dark:bg-gray-900">
    <div class="w-full max-w-md tenant-card dark:bg-gray-800 dark:border-gray-700">
        <h1 class="mb-2 text-center text-xl font-bold text-brand-900 dark:text-white">{{ $tenant->name }}</h1>
        <p class="mb-6 text-center text-sm text-gray-600 dark:text-gray-400">بوابة العميل</p>
        <form wire:submit="login" class="space-y-4">
            <div>
                <label class="tenant-label dark:text-gray-200">رقم الهاتف</label>
                <input type="text" wire:model="phone" class="tenant-input" placeholder="07XXXXXXXXX" dir="ltr">
                @error('phone')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label dark:text-gray-200">كلمة المرور</label>
                <input type="password" wire:model="password" class="tenant-input">
            </div>
            <button type="submit" class="tenant-btn-primary w-full">دخول</button>
        </form>
    </div>
</div>
