<?php

namespace App\Livewire\Portal;

use App\Models\User;
use App\Services\CustomerAuthService;
use App\Support\TenantManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Markets extends Component
{
    /** @var Collection<int, User> */
    public Collection $accounts;

    public bool $pickingAfterLogin = false;

    public string $link_password = '';

    public function mount(CustomerAuthService $auth): void
    {
        $pickerIds = session('portal_picker_user_ids', []);

        if (is_array($pickerIds) && $pickerIds !== []) {
            $allowed = collect($pickerIds)->map(fn ($id) => (int) $id)->all();
            $this->accounts = User::query()
                ->whereIn('id', $allowed)
                ->with(['tenant', 'customerProfile'])
                ->get()
                ->filter(fn (User $user): bool => $user->tenant !== null && $user->customerProfile !== null)
                ->values();
            $this->pickingAfterLogin = true;
            $available = $this->accounts->filter(fn (User $user): bool => $auth->tenantAllowsPortalAccess($user));

            if ($available->isEmpty()) {
                session()->forget('portal_picker_user_ids');
                $this->redirect(route('portal.global.login'), navigate: true);

                return;
            }

            if ($available->count() === 1) {
                $this->enter($available->first()->id, $auth);
            }

            return;
        }

        $user = Auth::user();

        if (! $user?->isCustomer()) {
            $this->redirect(route('portal.global.login'), navigate: true);

            return;
        }

        $this->accounts = $auth->verifiedAccounts($user);
        $this->pickingAfterLogin = false;
    }

    /** Adds another market by the password that market gave the customer. */
    public function link(CustomerAuthService $auth): void
    {
        $user = Auth::user();
        abort_unless(! $this->pickingAfterLogin && $user?->isCustomer(), 403);

        $this->validate(['link_password' => ['required', 'string']], [], ['link_password' => 'كلمة المرور']);

        $key = 'portal-link:'.$user->phone;
        if (RateLimiter::tooManyAttempts($key, 5)) {
            throw ValidationException::withMessages(['link_password' => 'محاولات كثيرة. حاول لاحقاً.']);
        }

        $added = $auth->link($user, $this->link_password);

        if ($added->isEmpty()) {
            RateLimiter::hit($key, 60);
            throw ValidationException::withMessages([
                'link_password' => 'لم نجد سوقاً آخر مسجلاً برقم هاتفك بهذه كلمة المرور.',
            ]);
        }

        RateLimiter::clear($key);
        $this->reset('link_password');
        $this->accounts = $auth->verifiedAccounts($user);
        session()->now('success', 'تم ربط '.$added->map(fn (User $account): string => $account->tenant->name)->join('، ').'. من الآن ادخل إلى كل أسواقك بكلمة مرورك الحالية فقط، وكلمة مرور السوق الذي ربطته توقفت.');
    }

    public function enter(int $userId, CustomerAuthService $auth): void
    {
        if ($this->pickingAfterLogin) {
            $allowed = collect(session('portal_picker_user_ids', []))->map(fn ($id) => (int) $id);
            if (! $allowed->contains($userId)) {
                abort(403);
            }
        } else {
            $user = Auth::user();
            if (! $user?->isCustomer()) {
                abort(403);
            }

            $allowed = $auth->switchableAccounts($user)->pluck('id');
            if (! $allowed->contains($userId)) {
                abort(403);
            }
        }

        $account = User::query()
            ->with(['tenant', 'customerProfile'])
            ->findOrFail($userId);

        if (! $auth->tenantAllowsPortalAccess($account)) {
            session()->flash('error', 'هذا السوق غير متاح حالياً.');

            return;
        }

        Auth::login($account, $this->pickingAfterLogin
            ? (bool) session('portal_picker_remember', false)
            : Auth::check());
        app(TenantManager::class)->set($account->tenant);
        session()->forget(['portal_picker_user_ids', 'portal_picker_remember']);

        $this->redirect(route('portal.dashboard', ['tenant' => $account->tenant]), navigate: true);
    }

    public function render(CustomerAuthService $auth)
    {
        return view('livewire.portal.markets', [
            'availableIds' => $this->accounts->filter(fn (User $user): bool => $auth->tenantAllowsPortalAccess($user))->pluck('id')->all(),
        ])
            ->layoutData(['title' => 'اختيار السوق']);
    }
}
