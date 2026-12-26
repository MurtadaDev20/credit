<?php

use App\Http\Controllers\Auth\LogoutController;
use App\Http\Controllers\LandingPageController;
use App\Http\Controllers\Tenant\ExportController;
use App\Http\Middleware\EnsureCustomerUser;
use App\Http\Middleware\EnsureTenantIsActive;
use App\Http\Middleware\EnsureTenantUser;
use App\Http\Middleware\ForcePasswordChange;
use App\Http\Middleware\IdentifyTenant;
use App\Http\Middleware\PreventBrowserCache;
use App\Http\Middleware\SetPermissionsTeamId;
use App\Livewire\Portal\Auth\GlobalLogin as PortalGlobalLogin;
use App\Livewire\Portal\Auth\Login as PortalLogin;
use App\Livewire\Portal\Contracts\Show as PortalContractShow;
use App\Livewire\Portal\Dashboard as PortalDashboard;
use App\Livewire\Portal\Markets as PortalMarkets;
use App\Livewire\Portal\Statement as PortalStatement;
use App\Livewire\Shared\ChangePassword;
use App\Livewire\Tenant\Auth\ForgotPassword;
use App\Livewire\Tenant\Auth\GlobalLogin as MarketGlobalLogin;
use App\Livewire\Tenant\Auth\Login;
use App\Livewire\Tenant\Auth\ResetPassword;
use App\Livewire\Tenant\Contracts\Create as ContractCreate;
use App\Livewire\Tenant\Contracts\Index as ContractsIndex;
use App\Livewire\Tenant\Contracts\Show as ContractShow;
use App\Livewire\Tenant\Customers\Form as CustomerForm;
use App\Livewire\Tenant\Customers\Index as CustomersIndex;
use App\Livewire\Tenant\Customers\Show as CustomerShow;
use App\Livewire\Tenant\Dashboard;
use App\Livewire\Tenant\Employees as TenantEmployees;
use App\Livewire\Tenant\Installments\Due as DueInstallments;
use App\Livewire\Tenant\Payments\Create as PaymentCreate;
use App\Livewire\Tenant\Payments\Index as PaymentsIndex;
use App\Livewire\Tenant\Reports\Index as ReportsIndex;
use App\Livewire\Tenant\Settings as TenantSettings;
use Illuminate\Support\Facades\Route;

Route::redirect('/', '/welcome');
Route::get('/welcome', LandingPageController::class)->name('welcome');

// Fallback for Laravel/Livewire defaults that call route('login') after session expiry.
Route::get('/login', fn () => redirect()->route('welcome'))->name('login');

Route::middleware('guest')->group(function () {
    Route::get('app/login', MarketGlobalLogin::class)->name('market.login');
    Route::get('portal/login', PortalGlobalLogin::class)->name('portal.global.login');
});

Route::get('portal/markets', PortalMarkets::class)->name('portal.markets');

Route::prefix('app/{tenant:slug}')->middleware([IdentifyTenant::class])->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', Login::class)->name('tenant.login');
        Route::get('forgot-password', ForgotPassword::class)->name('tenant.password.request');
        Route::get('reset-password/{token}', ResetPassword::class)->name('tenant.password.reset');
    });

    Route::post('logout', [LogoutController::class, 'tenant'])
        ->middleware(['auth', PreventBrowserCache::class])
        ->name('tenant.logout');

    Route::middleware(['auth', EnsureTenantUser::class, SetPermissionsTeamId::class, EnsureTenantIsActive::class, PreventBrowserCache::class])->group(function () {
        Route::get('password/change', ChangePassword::class)->name('tenant.password');

        Route::middleware(ForcePasswordChange::class)->group(function () {
            Route::redirect('/', 'dashboard');
            Route::get('dashboard', Dashboard::class)->name('tenant.dashboard');
            Route::get('customers', CustomersIndex::class)->name('tenant.customers.index');
            Route::get('customers/create', CustomerForm::class)->name('tenant.customers.create');
            Route::get('customers/{customer}', CustomerShow::class)->name('tenant.customers.show');
            Route::get('customers/{customer}/edit', CustomerForm::class)->name('tenant.customers.edit');
            Route::get('contracts', ContractsIndex::class)->name('tenant.contracts.index');
            Route::get('contracts/create', ContractCreate::class)->name('tenant.contracts.create');
            Route::get('contracts/{contract}', ContractShow::class)->name('tenant.contracts.show');
            Route::get('contracts/{contract}/print', [ExportController::class, 'contractPrint'])->name('tenant.contracts.print');
            Route::get('installments', DueInstallments::class)->name('tenant.installments.index');
            Route::get('payments', PaymentsIndex::class)->name('tenant.payments.index');
            Route::get('payments/create', PaymentCreate::class)->name('tenant.payments.create');
            Route::get('payments/{payment}/receipt', [ExportController::class, 'paymentReceipt'])->name('tenant.payments.receipt');
            Route::get('employees', TenantEmployees::class)->name('tenant.employees');
            Route::get('settings', TenantSettings::class)->name('tenant.settings');
            Route::get('reports', ReportsIndex::class)->name('tenant.reports.index');
            Route::get('customers/{customer}/statement/print', [ExportController::class, 'customerStatementPrint'])->name('tenant.customers.statement.print');
            Route::get('reports/{type}/pdf', [ExportController::class, 'reportPdf'])->name('tenant.reports.pdf');
            Route::get('reports/{type}/excel', [ExportController::class, 'reportExcel'])->name('tenant.reports.excel');
        });
    });
});

Route::prefix('portal/{tenant:slug}')->middleware([IdentifyTenant::class])->group(function () {
    Route::middleware('guest')->group(function () {
        Route::get('login', PortalLogin::class)->name('portal.login');
    });

    Route::post('logout', [LogoutController::class, 'portal'])
        ->middleware(['auth', PreventBrowserCache::class])
        ->name('portal.logout');

    Route::middleware(['auth', EnsureCustomerUser::class, EnsureTenantIsActive::class, PreventBrowserCache::class])->group(function () {
        Route::get('password/change', ChangePassword::class)->name('portal.password');

        Route::middleware(ForcePasswordChange::class)->group(function () {
            Route::redirect('/', 'dashboard');
            Route::get('dashboard', PortalDashboard::class)->name('portal.dashboard');
            Route::get('contracts/{contract}', PortalContractShow::class)->name('portal.contracts.show');
            Route::get('statement', PortalStatement::class)->name('portal.statement');
            Route::get('statement/print', [ExportController::class, 'portalStatementPrint'])->name('portal.statement.print');
        });
    });
});
