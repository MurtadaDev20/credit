<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <x-platform-logo class="mx-auto mb-4 h-16 w-16" />
            <p class="mb-1 text-lg font-bold text-brand-500 dark:text-brand-accent">{{ app(\App\Services\SettingService::class)->platformName() }}</p>
            <h1 class="text-2xl font-bold text-brand-700 dark:text-white">دخول العميل</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">أدخل رقم هاتفك وكلمة المرور — سيتم توجيهك لسوقك تلقائياً</p>
        </div>

        <div class="tenant-card !p-8">
            <form wire:submit="login" class="space-y-5">
                <div>
                    <label class="tenant-label">رقم الهاتف</label>
                    <input type="text" wire:model="phone" class="tenant-input" placeholder="07XXXXXXXXX" dir="ltr" autofocus>
                    @error('phone') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="tenant-label">كلمة المرور</label>
                    <input type="password" wire:model="password" class="tenant-input">
                </div>
                <button type="submit" class="tenant-btn-primary w-full">دخول</button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-600 dark:text-gray-400">
            <a href="{{ route('welcome') }}" class="text-brand-500 hover:underline dark:text-brand-accent">← العودة للرئيسية</a>
        </p>
    </div>
</div>
