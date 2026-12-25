<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\LedgerEntryType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Repositories\PaymentRepository;
use App\Support\Money;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallmentPaymentService
{
    public function __construct(
        protected CustomerLedgerService $ledger,
        protected PaymentRepository $payments,
        protected AuditLogService $audit,
    ) {}

    /**
     * Pays the oldest unpaid installments first; partial and multi-installment amounts are fine.
     *
     * @throws ValidationException
     */
    public function pay(
        InstallmentContract $contract,
        int $amount,
        PaymentMethod $method = PaymentMethod::Cash,
        ?CarbonInterface $paidAt = null,
        ?string $notes = null,
        ?string $reference = null,
    ): Payment {
        return DB::transaction(function () use ($contract, $amount, $method, $paidAt, $notes, $reference) {
            $customer = $this->ledger->lockCustomer($contract->customer_id, $contract->tenant_id);
            $contract = InstallmentContract::query()->whereKey($contract->id)->lockForUpdate()->firstOrFail();
            $installments = $contract->installments()->lockForUpdate()->get();

            if (! $contract->isActive()) {
                throw ValidationException::withMessages(['amount' => 'لا يمكن التسديد على عقد '.$contract->status->label().'.']);
            }

            $remaining = $installments->sum(fn (Installment $installment) => $installment->remaining());
            $this->ensurePayable($amount, $remaining, 'متبقي العقد');

            $payment = $this->record($customer, PaymentKind::Installment, $amount, $method, $paidAt, $notes, $reference, $contract);
            $this->allocate($payment, $installments, $amount);

            if ($amount === $remaining) {
                $contract->update(['status' => ContractStatus::Completed, 'completed_at' => now()]);
            }

            $this->ledger->post($customer, [[
                'type' => LedgerEntryType::Payment,
                'credit' => $amount,
                'description' => 'دفعة: '.$payment->payment_number.' — عقد '.$contract->contract_number,
                'reference' => $payment,
            ]]);
            $this->audit->log('payment.created', $payment, ['contract_number' => $contract->contract_number, 'amount' => $amount]);

            return $payment;
        }, 3);
    }

    /**
     * Pays the old open debt only, never an installment.
     *
     * @throws ValidationException
     */
    public function payLegacy(
        Customer $customer,
        int $amount,
        PaymentMethod $method = PaymentMethod::Cash,
        ?CarbonInterface $paidAt = null,
        ?string $notes = null,
        ?string $reference = null,
    ): Payment {
        return DB::transaction(function () use ($customer, $amount, $method, $paidAt, $notes, $reference) {
            $customer = $this->ledger->lockCustomer($customer->id, $customer->tenant_id);
            $this->ensurePayable($amount, $customer->legacyBalance(), 'الرصيد السابق');

            $payment = $this->record($customer, PaymentKind::Legacy, $amount, $method, $paidAt, $notes, $reference);

            $this->ledger->post($customer, [[
                'type' => LedgerEntryType::Payment,
                'credit' => $amount,
                'description' => 'دفعة: '.$payment->payment_number.' — رصيد سابق',
                'reference' => $payment,
            ]]);
            $this->audit->log('payment.created', $payment, ['amount' => $amount]);

            return $payment;
        }, 3);
    }

    /**
     * @throws ValidationException
     */
    public function cancel(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment) {
            $customer = $this->ledger->lockCustomer($payment->customer_id, $payment->tenant_id);
            $payment = Payment::query()->whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $contract = $payment->installment_contract_id
                ? InstallmentContract::query()->whereKey($payment->installment_contract_id)->lockForUpdate()->firstOrFail()
                : null;

            $this->ensureCancellable($payment, $contract);

            $payment->update(['status' => PaymentStatus::Cancelled]);

            foreach ($payment->allocations()->get() as $allocation) {
                $installment = Installment::query()->whereKey($allocation->installment_id)->lockForUpdate()->firstOrFail();
                $installment->update([
                    'paid_amount' => $installment->paid_amount - $allocation->amount,
                    'paid_at' => null,
                ]);
            }

            if ($contract?->status === ContractStatus::Completed) {
                $contract->update(['status' => ContractStatus::Active, 'completed_at' => null]);
            }

            $this->ledger->post($customer, [[
                'type' => LedgerEntryType::Adjustment,
                'debit' => (int) $payment->amount,
                'description' => 'إلغاء دفعة '.$payment->payment_number,
                'reference' => $payment,
            ]]);
            $this->audit->log('payment.cancelled', $payment, ['amount' => (int) $payment->amount]);

            return $payment;
        }, 3);
    }

    private function ensurePayable(int $amount, int $limit, string $label): void
    {
        $message = match (true) {
            $amount < 1 => 'المبلغ يجب أن يكون أكبر من صفر.',
            $limit === 0 => 'لا يوجد '.$label.' لتسديده.',
            $amount > $limit => 'المبلغ ('.Money::format($amount).') أكبر من '.$label.' ('.Money::format($limit).').',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['amount' => $message]);
        }
    }

    private function ensureCancellable(Payment $payment, ?InstallmentContract $contract): void
    {
        $message = match (true) {
            $payment->status !== PaymentStatus::Completed => 'هذه الدفعة ملغاة مسبقاً.',
            $payment->kind === PaymentKind::DownPayment => 'لا يمكن إلغاء المقدمة وحدها. ألغِ العقد بدلاً من ذلك.',
            $contract?->status === ContractStatus::Cancelled => 'لا يمكن إلغاء دفعة تابعة لعقد ملغي.',
            // Old invoices are outside the balance, so undoing their payments here would corrupt the statement.
            $payment->invoice_id !== null => 'هذه الدفعة مرتبطة بفاتورة قديمة ولا يمكن إلغاؤها من هنا.',
            default => null,
        };

        if ($message) {
            throw ValidationException::withMessages(['payment' => $message]);
        }
    }

    /** @param  Collection<int, Installment>  $installments */
    private function allocate(Payment $payment, Collection $installments, int $amount): void
    {
        foreach ($installments as $installment) {
            $share = min($amount, $installment->remaining());

            if ($share === 0) {
                continue;
            }

            $payment->allocations()->create(['installment_id' => $installment->id, 'amount' => $share]);
            $installment->paid_amount += $share;
            $installment->paid_at = $installment->remaining() === 0 ? $payment->paid_at : null;
            $installment->save();
            $amount -= $share;
        }
    }

    private function record(
        Customer $customer,
        PaymentKind $kind,
        int $amount,
        PaymentMethod $method,
        ?CarbonInterface $paidAt,
        ?string $notes,
        ?string $reference,
        ?InstallmentContract $contract = null,
    ): Payment {
        return Payment::query()->create([
            'tenant_id' => $customer->tenant_id,
            'customer_id' => $customer->id,
            'installment_contract_id' => $contract?->id,
            'kind' => $kind,
            'created_by' => auth()->id(),
            'payment_number' => $this->payments->nextNumber($customer->tenant_id),
            'amount' => $amount,
            'method' => $method,
            'reference' => $reference ?: null,
            'status' => PaymentStatus::Completed,
            'notes' => $notes ?: null,
            'paid_at' => $paidAt ?? now(),
        ]);
    }
}
