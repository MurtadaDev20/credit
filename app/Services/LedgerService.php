<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\LedgerEntry;
use App\Models\Payment;
use Illuminate\Database\Eloquent\Model;

class LedgerService
{
    public function recordInvoice(Invoice $invoice): LedgerEntry
    {
        return $this->createEntry(
            $invoice->customer,
            LedgerEntryType::Invoice,
            debit: $invoice->remaining_amount,
            description: 'فاتورة '.$invoice->invoice_number,
            reference: $invoice
        );
    }

    public function recordPayment(Payment $payment): LedgerEntry
    {
        return $this->createEntry(
            $payment->customer,
            LedgerEntryType::Payment,
            credit: $payment->amount,
            description: 'دفعة '.$payment->payment_number,
            reference: $payment
        );
    }

    public function recordAdjustment(Customer $customer, float $amount, string $description, ?Model $reference = null): LedgerEntry
    {
        if ($amount >= 0) {
            return $this->createEntry($customer, LedgerEntryType::Adjustment, debit: $amount, description: $description, reference: $reference);
        }

        return $this->createEntry($customer, LedgerEntryType::Adjustment, credit: abs($amount), description: $description, reference: $reference);
    }

    /** Posts an entry and brings the customer's balance in line with the ledger. */
    public function createEntry(
        Customer $customer,
        LedgerEntryType $type,
        float $debit = 0,
        float $credit = 0,
        ?string $description = null,
        ?Model $reference = null
    ): LedgerEntry {
        $entry = LedgerEntry::query()->create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'type' => $type,
            'reference_type' => $reference ? $reference->getMorphClass() : null,
            'reference_id' => $reference?->getKey(),
            'debit' => $debit,
            'credit' => $credit,
            'description' => $description,
        ]);

        $customer->recalculateBalance();
        $entry->update(['balance_after' => $customer->balance]);

        return $entry;
    }
}
