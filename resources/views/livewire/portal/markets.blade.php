<div class="flex min-h-screen items-center justify-center p-4">
    <div class="w-full max-w-lg">
        <div class="mb-8 text-center">
            <div class="mx-auto mb-4 flex h-16 w-16 items-center justify-center rounded-2xl bg-brand-accent text-2xl font-bold text-white shadow-card">🏪</div>
            <h1 class="text-2xl font-bold text-brand-900 dark:text-white">
                {{ $pickingAfterLogin ? 'اختر السوق' : 'أسواقي' }}
            </h1>
            <p class="mt-1 text-sm text-brand-700 dark:text-gray-400">
                {{ $pickingAfterLogin
                    ? 'حسابك مسجّل في أكثر من سوق — اختر السوق لعرض رصيدك وكشف حسابك'
                    : 'الأسواق المرتبطة برقم هاتفك' }}
            </p>
        </div>

        @if(session('error'))
            <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700">{{ session('error') }}</div>
        @endif

        <div class="space-y-3">
            @forelse($accounts as $account)
                @php
                    $customer = $account->customerProfile;
                    $balance = (int) ($customer?->balance ?? 0);
                @endphp
                <button type="button"
                        wire:click="enter({{ $account->id }})"
                        wire:loading.attr="disabled"
                        wire:target="enter({{ $account->id }})"
                        class="tenant-card flex w-full items-center justify-between gap-4 !p-4 text-right transition hover:shadow-lg dark:hover:border-brand-accent/40">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-lg font-bold text-brand-900 dark:text-white">{{ $account->tenant->name }}</p>
                        <p class="text-sm text-brand-600 dark:text-gray-400">{{ $account->name }}</p>
                        <p class="mt-1 text-xs text-gray-500" dir="ltr">{{ $account->phone }}</p>
                    </div>
                    <div class="shrink-0 text-left">
                        <p class="text-xs text-gray-500">المتبقي</p>
                        <p class="text-lg font-bold {{ $balance > 0 ? 'text-red-600 dark:text-red-400' : 'text-green-700 dark:text-green-400' }}">
                            {{ number_format($balance, 0) }} د.ع
                        </p>
                    </div>
                </button>
            @empty
                <div class="tenant-card text-center text-sm text-gray-500 dark:text-gray-400">
                    لا توجد أسواق مرتبطة بحسابك.
                </div>
            @endforelse
        </div>

        <p class="mt-6 text-center text-xs text-gray-400">
            @if($pickingAfterLogin)
                <a href="{{ route('portal.global.login') }}" class="text-brand-600 hover:underline dark:text-brand-accent">← العودة لتسجيل الدخول</a>
            @elseif(auth()->check() && auth()->user()->tenant)
                <a href="{{ route('portal.dashboard', auth()->user()->tenant) }}" class="text-brand-600 hover:underline dark:text-brand-accent">← العودة للوحة العميل</a>
            @endif
        </p>
    </div>
</div>
