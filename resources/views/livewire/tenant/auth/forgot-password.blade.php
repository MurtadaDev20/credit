<div class="flex min-h-screen items-center justify-center p-4">
    <div class="tenant-card w-full max-w-md space-y-5 !p-8">
        <h1 class="text-center text-xl font-bold text-brand-900 dark:text-white">نسيت كلمة المرور؟</h1>

        <div class="space-y-3">
            <h2 class="font-bold text-brand-900 dark:text-white">إذا كنت مالك السوق</h2>
            <p class="text-sm text-gray-700 dark:text-gray-300">راسل إدارة المنصة من رقم هاتفك المسجل، وستعطيك كلمة مرور جديدة.</p>
            @if($whatsApp)
                <a href="{{ $whatsApp }}" target="_blank" rel="noopener noreferrer" class="tenant-btn-primary block w-full text-center">راسلنا عبر واتساب</a>
            @endif
            <p class="text-center text-sm text-gray-700 dark:text-gray-300">أو اتصل على <a href="tel:{{ preg_replace('/\s+/', '', $phone) }}" class="font-bold text-brand-600 hover:underline dark:text-brand-accent" dir="ltr">{{ $phone }}</a></p>
        </div>

        <div class="space-y-1 border-t border-brand-100 pt-4 dark:border-gray-700">
            <h2 class="font-bold text-brand-900 dark:text-white">إذا كنت موظفاً</h2>
            <p class="text-sm text-gray-700 dark:text-gray-300">اطلب من صاحب السوق كلمة مرور جديدة، فهو يصدرها لك من صفحة «الموظفون».</p>
        </div>

        <a href="{{ route('tenant.login', $tenant) }}" class="block text-center text-sm text-brand-600 hover:underline dark:text-brand-accent">← العودة لتسجيل الدخول</a>
    </div>
</div>
