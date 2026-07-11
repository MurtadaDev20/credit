<?php

namespace App\Repositories;

use App\Models\Invoice;
use Illuminate\Database\Eloquent\Collection;

class InvoiceRepository
{
    public function find(int $id): ?Invoice
    {
        return Invoice::query()->with(['items', 'customer'])->find($id);
    }

    public function getOverdue(): Collection
    {
        return Invoice::query()
            ->where('status', 'confirmed')
            ->where('remaining_amount', '>', 0)
            ->whereDate('due_date', '<', now())
            ->with('customer')
            ->get();
    }

    public function nextNumber(int $tenantId): string
    {
        $last = Invoice::withoutGlobalScopes()
            ->where('tenant_id', $tenantId)
            ->count();

        return 'INV-'.str_pad((string) ($last + 1), 6, '0', STR_PAD_LEFT);
    }
}
