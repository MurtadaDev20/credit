<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <x-platform-logo class="mx-auto mb-4 h-16 w-16" />
            <p class="mb-1 text-lg font-bold text-brand-500 dark:text-brand-accent">{{ app(\App\Services\SettingService::class)->platformName() }}</p>
            <h1 class="text-2xl font-bold text-brand-900 dark:text-white">دخول السوق</h1>
            <p class="mt-1 text-sm text-brand-700 dark:text-gray-400">للمالك والموظفين — أدخل رقم هاتفك وكلمة المرور وسيتم توجيهك لسوقك تلقائياً</p>
        </div>

        <div class="tenant-card !p-8">
            @if(session('error'))
                <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:text-red-400 dark:bg-red-950/40">{{ session('error') }}</div>
            @endif

            <form wire:submit="login" class="space-y-5">
                <div>
                    <label class="tenant-label">رقم الهاتف</label>
                    <input type="text" wire:model="phone" class="tenant-input" placeholder="07XXXXXXXXX" dir="ltr" autofocus>
                    @error('phone') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="tenant-label">كلمة المرور</label>
                    <input type="password" wire:model="password" class="tenant-input" placeholder="••••••••">
                    @error('password') <p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p> @enderror
                </div>
                <label class="flex items-center gap-2 text-sm text-brand-800 dark:text-gray-300">
                    <input type="checkbox" wire:model="remember" class="rounded border-brand-200 text-brand-500 focus:ring-brand-500 dark:text-brand-accent dark:border-gray-700">
                    تذكرني
                </label>
                <button type="submit" class="tenant-btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">دخول</span>
                    <span wire:loading wire:target="login">جاري الدخول...</span>
                </button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-600 dark:text-gray-400">
            <a href="{{ route('welcome') }}" class="text-brand-600 hover:underline dark:text-brand-accent">← العودة للرئيسية</a>
        </p>
    </div>
</div>
