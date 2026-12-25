<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Models\Customer;
use App\Models\LedgerEntry;
use Illuminate\Database\Eloquent\Model;

/** Writes the account statement. Every money operation ends here, after its own records are saved. */
class CustomerLedgerService
{
    /**
     * Take this lock first in every money operation, so operations on one customer run one at a time
     * and each reads the figures the previous one saved.
     */
    public function lockCustomer(int $customerId, int $tenantId): Customer
    {
        return Customer::query()
            ->whereKey($customerId)
            ->where('tenant_id', $tenantId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Recalculates the balance, then posts the operation's entries in order. Running balances are
     * worked out backwards from the final one, so the last line always equals the customer's balance.
     *
     * @param  list<array{type: LedgerEntryType, debit?: int, credit?: int, description: string, reference: Model}>  $entries
     */
    public function post(Customer $customer, array $entries): void
    {
        $customer->recalculateBalance();
        $balance = $customer->balance;

        foreach (array_reverse(array_keys($entries)) as $i) {
            $entries[$i]['balance_after'] = $balance;
            $balance -= ($entries[$i]['debit'] ?? 0) - ($entries[$i]['credit'] ?? 0);
        }

        foreach ($entries as $entry) {
            LedgerEntry::query()->create([
                'tenant_id' => $customer->tenant_id,
                'customer_id' => $customer->id,
                'type' => $entry['type'],
                'reference_type' => $entry['reference']->getMorphClass(),
                'reference_id' => $entry['reference']->getKey(),
                'debit' => $entry['debit'] ?? 0,
                'credit' => $entry['credit'] ?? 0,
                'balance_after' => $entry['balance_after'],
                'description' => $entry['description'],
            ]);
        }
    }

    /** Refreshes every running balance after an old entry was changed. */
    public function rebuild(Customer $customer): void
    {
        $customer->recalculateBalance();
        $balance = $customer->balance;

        $entries = LedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->get();

        foreach ($entries as $entry) {
            $entry->update(['balance_after' => $balance]);
            $balance -= (int) $entry->debit - (int) $entry->credit;
        }
    }
}
