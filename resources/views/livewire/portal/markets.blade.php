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
            <div class="mb-4 rounded-xl bg-red-50 px-4 py-3 text-sm text-red-700 dark:text-red-400 dark:bg-red-950/40">{{ session('error') }}</div>
        @endif
        @if(session('success'))
            <div class="mb-4 rounded-xl bg-green-50 px-4 py-3 text-sm text-green-700 dark:text-green-400 dark:bg-green-900/30" role="status">{{ session('success') }}</div>
        @endif

        <div class="space-y-3">
            @forelse($accounts as $account)
                @php
                    $customer = $account->customerProfile;
                    $balance = (int) ($customer?->balance ?? 0);
                @endphp
                @if(! in_array($account->id, $availableIds, true))
                    <div class="tenant-card flex w-full items-center justify-between gap-4 !p-4 text-right" wire:key="account-{{ $account->id }}">
                        <p class="min-w-0 flex-1 truncate text-lg font-bold text-gray-500 dark:text-gray-400">{{ $account->tenant->name }}</p>
                        <p class="shrink-0 text-sm font-semibold text-amber-700 dark:text-amber-400">غير متاح حالياً</p>
                    </div>
                    @continue
                @endif
                <button type="button"
                        wire:key="account-{{ $account->id }}"
                        wire:click="enter({{ $account->id }})"
                        wire:loading.attr="disabled"
                        wire:target="enter({{ $account->id }})"
                        class="tenant-card flex w-full items-center justify-between gap-4 !p-4 text-right transition hover:shadow-lg dark:hover:border-brand-accent/40 dark:border-gray-700">
                    <div class="min-w-0 flex-1">
                        <p class="truncate text-lg font-bold text-brand-900 dark:text-white">{{ $account->tenant->name }}</p>
                        <p class="text-sm text-brand-600 dark:text-gray-400">{{ $customer->name }}</p>
                        <p class="mt-1 text-xs text-gray-500 dark:text-gray-400" dir="ltr">{{ $account->phone }}</p>
                    </div>
                    <div class="shrink-0 text-left">
                        <p class="text-xs text-gray-500 dark:text-gray-400">المتبقي</p>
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

        @if(! $pickingAfterLogin)
            @if(auth()->user()?->mustChangePassword())
                <p class="mt-6 text-center text-sm text-brand-700 dark:text-gray-400">
                    حتى تربط سوقاً آخر، <a href="{{ route('portal.password', auth()->user()->tenant) }}" class="font-semibold text-brand-600 hover:underline dark:text-brand-accent">غيّر كلمة المرور المؤقتة</a> أولاً.
                </p>
            @else
                <form wire:submit="link" class="tenant-card mt-6 space-y-3">
                    <h2 class="tenant-section-title">ربط سوق آخر</h2>
                    <p class="text-sm text-brand-700 dark:text-gray-400">اكتب كلمة المرور التي أعطاك إياها السوق الآخر، مرة واحدة فقط.</p>
                    <p class="text-sm font-semibold text-amber-700 dark:text-amber-400">بعد الربط تتوقف كلمة مرور السوق الآخر، وتدخل إلى كل أسواقك بكلمة مرورك الحالية فقط.</p>
                    <div>
                        <label class="tenant-label" for="link_password">كلمة مرور السوق الآخر</label>
                        <input id="link_password" type="password" wire:model="link_password" class="tenant-input" autocomplete="off">
                        @error('link_password')<p class="mt-1 text-xs text-red-600 dark:text-red-400">{{ $message }}</p>@enderror
                    </div>
                    <button type="submit" class="tenant-btn-primary w-full" wire:loading.attr="disabled" wire:target="link">ربط السوق</button>
                </form>
            @endif
        @endif

        <p class="mt-6 text-center text-xs text-gray-400 dark:text-gray-400">
            @if($pickingAfterLogin)
                <a href="{{ route('portal.global.login') }}" class="text-brand-600 hover:underline dark:text-brand-accent">← العودة لتسجيل الدخول</a>
            @elseif(auth()->check() && auth()->user()->tenant)
                <a href="{{ route('portal.dashboard', auth()->user()->tenant) }}" class="text-brand-600 hover:underline dark:text-brand-accent">← العودة للوحة العميل</a>
            @endif
        </p>
    </div>
</div>
