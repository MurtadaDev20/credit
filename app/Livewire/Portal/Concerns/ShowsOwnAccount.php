<?php

namespace App\Livewire\Portal\Concerns;

use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;

trait ShowsOwnAccount
{
    use InteractsWithTenant;

    /** Always the signed-in customer; no page takes a customer from the browser. */
    protected function customer(): Customer
    {
        $customer = auth()->user()?->customerProfile;
        abort_unless($customer && $customer->tenant_id === $this->tenant->id, 403);

        return $customer;
    }
}
