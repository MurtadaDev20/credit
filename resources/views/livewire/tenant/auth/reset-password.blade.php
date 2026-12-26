<div class="flex min-h-screen items-center justify-center p-4">
    <div class="tenant-card w-full max-w-md !p-8">
        <h1 class="mb-4 text-center text-xl font-bold text-brand-900 dark:text-white">إعادة تعيين كلمة المرور</h1>
        <form wire:submit="resetPassword" class="space-y-4">
            <input type="text" wire:model="phone" class="tenant-input" placeholder="رقم الهاتف" dir="ltr">
            @error('phone')<p class="text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            <input type="password" wire:model="password" class="tenant-input" placeholder="كلمة المرور الجديدة">
            <input type="password" wire:model="password_confirmation" class="tenant-input" placeholder="تأكيد كلمة المرور">
            <button class="tenant-btn-primary w-full">حفظ</button>
        </form>
    </div>
</div>
