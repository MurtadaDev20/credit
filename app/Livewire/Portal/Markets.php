<?php

namespace App\Livewire\Portal;

use App\Models\User;
use App\Services\CustomerAuthService;
use App\Support\TenantManager;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.guest')]
class Markets extends Component
{
    /** @var Collection<int, User> */
    public Collection $accounts;

    public bool $pickingAfterLogin = false;

    public function mount(CustomerAuthService $auth): void
    {
        $pickerIds = session('portal_picker_user_ids', []);

        if (is_array($pickerIds) && $pickerIds !== []) {
            $allowed = collect($pickerIds)->map(fn ($id) => (int) $id)->all();
            $this->accounts = User::query()
                ->whereIn('id', $allowed)
                ->with(['tenant', 'customerProfile'])
                ->get()
                ->filter(fn (User $user): bool => $auth->tenantAllowsPortalAccess($user))
                ->values();
            $this->pickingAfterLogin = true;

            if ($this->accounts->isEmpty()) {
                session()->forget('portal_picker_user_ids');
                $this->redirect(route('portal.global.login'), navigate: true);

                return;
            }

            if ($this->accounts->count() === 1) {
                $this->enter($this->accounts->first()->id);

                return;
            }

            return;
        }

        $user = Auth::user();

        if (! $user?->isCustomer()) {
            $this->redirect(route('portal.global.login'), navigate: true);

            return;
        }

        $this->accounts = $auth->accessibleAccountsForPhone($user->phone);
        $this->pickingAfterLogin = false;

        if ($this->accounts->count() === 1 && $user->tenant_id === $this->accounts->first()->tenant_id) {
            $this->redirect(route('portal.dashboard', ['tenant' => $user->tenant]), navigate: true);
        }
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

            $allowed = $auth->accessibleAccountsForPhone($user->phone)->pluck('id');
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

    public function render()
    {
        return view('livewire.portal.markets')
            ->layoutData(['title' => 'اختيار السوق']);
    }
}
