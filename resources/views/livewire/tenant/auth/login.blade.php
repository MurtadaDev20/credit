<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <x-market-logo :tenant="$tenant" class="mx-auto mb-4 h-16 w-16 shadow-card">
                <x-platform-logo class="mx-auto mb-4 h-16 w-16" />
            </x-market-logo>
            <h1 class="text-2xl font-bold text-brand-700 dark:text-white">{{ $tenant->name }}</h1>
            <p class="mt-1 text-sm text-gray-600 dark:text-gray-400">سجّل دخولك برقم الهاتف وكلمة المرور</p>
            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400">السوق: {{ $tenant->slug }}</p>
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
                <label class="flex items-center gap-2 text-sm text-gray-600 dark:text-gray-300">
                    <input type="checkbox" wire:model="remember" class="rounded border-brand-200 text-brand-500 focus:ring-brand-500 dark:text-brand-accent dark:border-gray-700">
                    تذكرني
                </label>
                <button type="submit" class="tenant-btn-primary w-full" wire:loading.attr="disabled">
                    <span wire:loading.remove wire:target="login">دخول</span>
                    <span wire:loading wire:target="login">جاري الدخول...</span>
                </button>
                <a href="{{ route('tenant.password.request', $tenant) }}" class="block text-center text-xs text-brand-500 hover:underline dark:text-brand-accent">نسيت كلمة المرور؟</a>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-600 dark:text-gray-400">
            <a href="{{ route('welcome') }}" class="text-brand-500 hover:underline dark:text-brand-accent">← العودة للرئيسية</a>
        </p>
    </div>
</div>
