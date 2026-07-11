<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-md">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-accent text-2xl font-bold text-white shadow-card">👤</div>
            <h1 class="text-2xl font-bold text-brand-700">دخول العميل</h1>
            <p class="mt-1 text-sm text-gray-500">أدخل رقم هاتفك وكلمة المرور — سيتم توجيهك لسوقك تلقائياً</p>
        </div>

        <div class="tenant-card !p-8">
            <form wire:submit="login" class="space-y-5">
                <div>
                    <label class="tenant-label">رقم الهاتف</label>
                    <input type="text" wire:model="phone" class="tenant-input" placeholder="07XXXXXXXXX" dir="ltr" autofocus>
                    @error('phone') <p class="mt-1 text-xs text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label class="tenant-label">كلمة المرور</label>
                    <input type="password" wire:model="password" class="tenant-input">
                </div>
                <button type="submit" class="tenant-btn-primary w-full">دخول</button>
            </form>
        </div>

        <p class="mt-6 text-center text-xs text-gray-400">
            <a href="{{ route('welcome') }}" class="text-brand-500 hover:underline">← العودة للرئيسية</a>
        </p>
    </div>
</div>
