<?php

namespace App\Services;

use App\Enums\LedgerEntryType;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class DebtLedgerService
{
    public function __construct(protected AuditLogService $audit) {}

    public function addPurchase(array $data): DebtTransaction
    {
        return DB::transaction(function () use ($data) {
            $total = (int) round((float) $data['quantity'] * (float) $data['unit_price']);

            $transaction = DebtTransaction::query()->create([
                ...$data,
                'total' => $total,
                'created_by' => auth()->id(),
            ]);

            $customer = Customer::query()->findOrFail($data['customer_id']);
            $customer->recalculateBalance();

            $this->recordLedger($customer, LedgerEntryType::Invoice, $total, 0, 'شراء: '.$data['description'], $transaction);
            $this->audit->log('debt.purchase.created', $transaction);

            return $transaction;
        });
    }

    public function addPayment(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $customer = Customer::query()->findOrFail($data['customer_id']);
            $amount = (int) $data['amount'];
            $balance = (int) $customer->fresh()->balance;

            if ($balance <= 0) {
                throw ValidationException::withMessages([
                    'amount' => 'لا يوجد رصيد متبقي لتسجيل دفعة.',
                ]);
            }

            if ($amount > $balance) {
                throw ValidationException::withMessages([
                    'amount' => 'المبلغ ('.number_format($amount, 0).' د.ع) أكبر من الرصيد المتبقي ('.number_format($balance, 0).' د.ع).',
                ]);
            }

            $payment = Payment::query()->create([
                ...$data,
                'payment_number' => app(PaymentRepository::class)->nextNumber($data['tenant_id']),
                'status' => 'completed',
                'created_by' => auth()->id(),
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            $customer->recalculateBalance();

            $this->recordLedger($customer, LedgerEntryType::Payment, 0, $amount, 'دفعة: '.$payment->payment_number, $payment);
            $this->audit->log('payment.created', $payment);

            return $payment;
        });
    }

    public function updatePurchase(DebtTransaction $transaction, array $data): DebtTransaction
    {
        return DB::transaction(function () use ($transaction, $data) {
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

            $customer = Customer::query()->findOrFail($transaction->customer_id);

            LedgerEntry::query()
                ->where('reference_type', $transaction->getMorphClass())
                ->where('reference_id', $transaction->id)
                ->update([
                    'debit' => $total,
                    'description' => 'شراء: '.$data['description'],
                ]);

            $customer->recalculateBalance();
            $this->rebuildLedgerBalances($customer);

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

    public function rebuildLedgerBalances(Customer $customer): void
    {
        $running = 0;

        LedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->orderBy('created_at')
            ->orderBy('id')
            ->get()
            ->each(function (LedgerEntry $entry) use (&$running) {
                $running += (int) $entry->debit - (int) $entry->credit;
                $entry->update(['balance_after' => max($running, 0)]);
            });
    }

    protected function recordLedger(Customer $customer, LedgerEntryType $type, int $debit, int $credit, string $description, $reference): LedgerEntry
    {
        return LedgerEntry::query()->create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'type' => $type,
            'reference_type' => $reference->getMorphClass(),
            'reference_id' => $reference->id,
            'debit' => $debit,
            'credit' => $credit,
            'balance_after' => (int) $customer->fresh()->balance,
            'description' => $description,
        ]);
    }

    public function getStatement(Customer $customer)
    {
        return LedgerEntry::query()
            ->where('customer_id', $customer->id)
            ->orderBy('created_at')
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
