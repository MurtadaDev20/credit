<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\LedgerEntry;
use Illuminate\Support\Facades\DB;

class DebtLedgerService
{
    public function __construct(
        protected AuditLogService $audit,
        protected CustomerLedgerService $ledger,
    ) {}

    public function addPurchase(array $data): DebtTransaction
    {
        return DB::transaction(function () use ($data) {
            $customer = $this->ledger->lockCustomer($data['customer_id'], $data['tenant_id']);
            $total = (int) round((float) $data['quantity'] * (float) $data['unit_price']);

            $transaction = DebtTransaction::query()->create([
                ...$data,
                'total' => $total,
                'created_by' => auth()->id(),
            ]);

            $this->ledger->post($customer, [[
                'type' => LedgerEntryType::Invoice,
                'debit' => $total,
                'description' => 'شراء: '.$data['description'],
                'reference' => $transaction,
            ]]);
            $this->audit->log('debt.purchase.created', $transaction);

            return $transaction;
        });
    }

    public function updatePurchase(DebtTransaction $transaction, array $data): DebtTransaction
    {
        return DB::transaction(function () use ($transaction, $data) {
            $customer = $this->ledger->lockCustomer($transaction->customer_id, $transaction->tenant_id);
            $old = [
                'description' => $transaction->description,
                'quantity' => (float) $transaction->quantity,
                'unit_price' => (int) $transaction->unit_price,
                'total' => (int) $transaction->total,
                'notes' => $transaction->notes,
            ];

            $quantity = (int) $data['quantity'];
            $unitPrice = (int) $data['unit_price'];
            $total = $quantity * $unitPrice;

            $transaction->update([
                'description' => $data['description'],
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $total,
                'notes' => $data['notes'] ?? $transaction->notes,
            ]);

            LedgerEntry::query()
                ->where('reference_type', $transaction->getMorphClass())
                ->where('reference_id', $transaction->id)
                ->update([
                    'debit' => $total,
                    'description' => 'شراء: '.$data['description'],
                ]);

            $this->ledger->rebuild($customer);

            $this->audit->log('debt.purchase.updated', $transaction, [
                'old' => $old,
                'new' => [
                    'description' => $data['description'],
                    'quantity' => $quantity,
                    'unit_price' => $unitPrice,
                    'total' => $total,
                    'notes' => $data['notes'] ?? $transaction->notes,
                ],
            ]);

            return $transaction->fresh();
        });
    }

    public function getStatement(Customer $customer)
    {
        return LedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get();
    }

    public function getPurchaseEditHistory(Customer $customer, int $limit = 50)
    {
        $purchaseIds = DebtTransaction::query()
            ->where('customer_id', $customer->id)
            ->pluck('id');

        if ($purchaseIds->isEmpty()) {
            return collect();
        }

        return \App\Models\ActivityLog::query()
            ->where('action', 'debt.purchase.updated')
            ->where('subject_type', (new DebtTransaction)->getMorphClass())
            ->whereIn('subject_id', $purchaseIds)
            ->with('user')
            ->latest()
            ->limit($limit)
            ->get();
    }
}
