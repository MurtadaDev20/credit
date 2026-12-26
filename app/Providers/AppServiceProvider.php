<?php

namespace App\Providers;

use App\Events\CreditLimitExceeded;
use App\Events\InvoiceCreated;
use App\Events\PaymentReceived;
use App\Http\Middleware\EnsureCustomerUser;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\SetPermissionsTeamId;
use App\Listeners\SendTenantNotifications;
use App\Models\Plan;
use App\Services\SettingService;
use App\Support\TenantManager;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Livewire\Livewire;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(TenantManager::class);
    }

    public function boot(): void
    {
        // Livewire updates hit their own endpoint, so the original page's tenant checks must be re-applied there.
        Livewire::addPersistentMiddleware([
            IdentifyTenant::class,
            EnsureTenantUser::class,
            EnsureCustomerUser::class,
            SetPermissionsTeamId::class,
            EnsureTenantIsActive::class,
            ForcePasswordChange::class,
        ]);

        View::composer('landing', function ($view): void {
            $data = $view->getData();

            if (! array_key_exists('landing', $data)) {
                $view->with('landing', app(SettingService::class)->landingData());
            }

            if (! array_key_exists('plans', $data)) {
                $view->with('plans', Plan::query()
                    ->where('is_active', true)
                    ->orderBy('price_monthly')
                    ->get());
            }
        });

        Event::listen(InvoiceCreated::class, [SendTenantNotifications::class, 'handleInvoiceCreated']);
        Event::listen(PaymentReceived::class, [SendTenantNotifications::class, 'handlePaymentReceived']);
        Event::listen(CreditLimitExceeded::class, [SendTenantNotifications::class, 'handleCreditLimitExceeded']);
    }
}
