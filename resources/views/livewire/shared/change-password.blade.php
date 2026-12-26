<div class="mx-auto max-w-md">
    <div class="tenant-card">
        @if(auth()->user()->mustChangePassword())
            <div class="mb-4 rounded-xl bg-amber-50 px-4 py-3 text-sm text-amber-800 dark:text-amber-300 dark:bg-amber-950/30">
                يجب تغيير كلمة المرور قبل المتابعة.
            </div>
        @endif
        <form wire:submit="save" class="space-y-4">
            <div>
                <label class="tenant-label">كلمة المرور الجديدة</label>
                <input type="password" wire:model="password" class="tenant-input">
                @error('password')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="tenant-label">تأكيد كلمة المرور</label>
                <input type="password" wire:model="password_confirmation" class="tenant-input">
            </div>
            <button type="submit" class="tenant-btn-primary w-full">حفظ</button>
        </form>
    </div>
</div>
