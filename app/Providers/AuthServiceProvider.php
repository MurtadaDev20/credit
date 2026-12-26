<?php

namespace App\Providers;

use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Policies\CustomerPolicy;
use App\Policies\DebtTransactionPolicy;
use App\Policies\InstallmentContractPolicy;
use App\Policies\PaymentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AuthServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Gate::policy(Customer::class, CustomerPolicy::class);
        Gate::policy(DebtTransaction::class, DebtTransactionPolicy::class);
        Gate::policy(InstallmentContract::class, InstallmentContractPolicy::class);
        Gate::policy(Payment::class, PaymentPolicy::class);
    }
}
