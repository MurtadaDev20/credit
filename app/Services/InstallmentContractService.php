<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\InstallmentFrequency;
use App\Enums\LedgerEntryType;
use App\Enums\MarkupType;
use App\Enums\PaymentKind;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidInstallmentPlanException;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Repositories\PaymentRepository;
use App\Support\InstallmentSchedule;
use App\Support\SequenceNumber;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class InstallmentContractService
{
    public function __construct(
        protected InstallmentScheduleCalculator $calculator,
        protected CustomerLedgerService $ledger,
        protected PaymentRepository $payments,
        protected AuditLogService $audit,
    ) {}

    /**
     * Every total is computed here from the items and terms; totals sent by the client are ignored.
     * The plan needs installments_count, or installment_amount to have the number worked out.
     *
     * @param  array{
     *     tenant_id: int, customer_id: int, contract_date: mixed, first_due_date: mixed,
     *     installments_count?: ?int, installment_amount?: ?int,
     *     items: list<array{description: string, quantity: int, unit_price: int}>,
     *     markup_type?: MarkupType|string, markup_value?: float|int|string|null, down_payment?: int|null,
     *     down_payment_method?: PaymentMethod|string, frequency?: InstallmentFrequency|string,
     *     guarantor_name?: ?string, guarantor_phone?: ?string, guarantor_address?: ?string, notes?: ?string
     * }  $data
     *
     * @throws ValidationException
     */
    public function create(array $data): InstallmentContract
    {
        $items = $this->normalizeItems($data['items']);
        $markupType = $this->enum(MarkupType::class, $data['markup_type'] ?? MarkupType::None);
        $markupValue = $markupType === MarkupType::None ? 0.0 : (float) ($data['markup_value'] ?? 0);
        $frequency = $this->enum(InstallmentFrequency::class, $data['frequency'] ?? InstallmentFrequency::Monthly);
        $contractDate = CarbonImmutable::parse($data['contract_date'])->startOfDay();
        $schedule = $this->schedule($items, $markupType, $markupValue, $frequency, $contractDate, $data);

        return DB::transaction(function () use ($data, $items, $markupType, $markupValue, $frequency, $contractDate, $schedule) {
            $customer = $this->ledger->lockCustomer($data['customer_id'], $data['tenant_id']);

            $contract = InstallmentContract::query()->create([
                'tenant_id' => $customer->tenant_id,
                'customer_id' => $customer->id,
                'created_by' => auth()->id(),
                'contract_number' => SequenceNumber::next(InstallmentContract::class, 'contract_number', 'CON-', $customer->tenant_id),
                'contract_date' => $contractDate,
                'cash_price' => $schedule->cashPrice,
                'markup_type' => $markupType,
                'markup_value' => $markupValue,
                'markup_amount' => $schedule->markupAmount,
                'total_price' => $schedule->totalPrice,
                'down_payment' => $schedule->downPayment,
                'financed_amount' => $schedule->financedAmount,
                'installments_count' => count($schedule->installments),
                'frequency' => $frequency,
                'first_due_date' => $schedule->installments[0]['due_date'],
                'status' => ContractStatus::Active,
                'guarantor_name' => $data['guarantor_name'] ?? null,
                'guarantor_phone' => $data['guarantor_phone'] ?? null,
                'guarantor_address' => $data['guarantor_address'] ?? null,
                'notes' => $data['notes'] ?? null,
            ]);

            $contract->items()->createMany($items);
            $contract->installments()->createMany(array_map(fn (array $installment) => [
                ...$installment,
                'tenant_id' => $customer->tenant_id,
                'customer_id' => $customer->id,
            ], $schedule->installments));

            $entries = [[
                'type' => LedgerEntryType::Contract,
                'debit' => $schedule->totalPrice,
                'description' => 'عقد أقساط: '.$contract->contract_number,
                'reference' => $contract,
            ]];

            if ($schedule->downPayment > 0) {
                $payment = $this->recordDownPayment($contract, $data['down_payment_method'] ?? PaymentMethod::Cash);
                $entries[] = [
                    'type' => LedgerEntryType::DownPayment,
                    'credit' => $schedule->downPayment,
                    'description' => 'مقدمة العقد '.$contract->contract_number.': '.$payment->payment_number,
                    'reference' => $payment,
                ];
            }

            $this->ledger->post($customer, $entries);
            $this->audit->log('contract.created', $contract, [
                'contract_number' => $contract->contract_number,
                'total_price' => $contract->total_price,
                'down_payment' => $contract->down_payment,
            ]);

            return $contract;
        }, 3);
    }

    /**
     * Without $reversePayments the money already collected stays and only the remainder is written off.
     * With it (a contract entered by mistake) the contract's payments are cancelled too.
     *
     * @throws ValidationException
     */
    public function cancel(InstallmentContract $contract, string $reason, bool $reversePayments = false): InstallmentContract
    {
        $reason = trim($reason);

        if ($reason === '') {
            throw ValidationException::withMessages(['reason' => 'اكتب سبب إلغاء العقد.']);
        }

        return DB::transaction(function () use ($contract, $reason, $reversePayments) {
            $customer = $this->ledger->lockCustomer($contract->customer_id, $contract->tenant_id);
            $contract = InstallmentContract::query()->whereKey($contract->id)->lockForUpdate()->firstOrFail();

            if ($contract->status === ContractStatus::Cancelled) {
                throw ValidationException::withMessages(['contract' => 'هذا العقد ملغي مسبقاً.']);
            }

            if ($contract->status === ContractStatus::Completed && ! $reversePayments) {
                throw ValidationException::withMessages(['contract' => 'العقد مسدد بالكامل ولا يوجد متبقٍ لإلغائه.']);
            }

            $entries = $reversePayments
                ? $this->reverseEverything($contract)
                : [$this->writeOffEntry($contract, $this->remaining($contract))];

            $contract->update([
                'status' => ContractStatus::Cancelled,
                'completed_at' => null,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ]);

            $this->ledger->post($customer, $entries);
            $this->audit->log('contract.cancelled', $contract, [
                'contract_number' => $contract->contract_number,
                'reason' => $reason,
                'reverse_payments' => $reversePayments,
            ]);

            return $contract;
        }, 3);
    }

    /** Amounts and dates never change after saving; only the notes and guarantor can be edited. */
    public function updateDetails(InstallmentContract $contract, array $data): InstallmentContract
    {
        $fields = ['guarantor_name', 'guarantor_phone', 'guarantor_address', 'notes'];
        $old = $contract->only($fields);

        $contract->update(array_intersect_key($data, array_flip($fields)));
        $this->audit->log('contract.updated', $contract, ['old' => $old, 'new' => $contract->only($fields)]);

        return $contract;
    }

    /** @return list<array<string, mixed>> */
    private function reverseEverything(InstallmentContract $contract): array
    {
        $payments = $contract->payments()
            ->where('status', PaymentStatus::Completed)
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $entries = [];

        foreach ($payments as $payment) {
            $payment->update(['status' => PaymentStatus::Cancelled]);
            $entries[] = [
                'type' => LedgerEntryType::Adjustment,
                'debit' => (int) $payment->amount,
                'description' => 'إلغاء دفعة '.$payment->payment_number,
                'reference' => $payment,
            ];
        }

        // Allocation rows stay as history; the payment's status says they no longer count.
        $contract->installments()->update(['paid_amount' => 0, 'paid_at' => null]);
        $entries[] = $this->writeOffEntry($contract, $contract->total_price);

        return $entries;
    }

    private function writeOffEntry(InstallmentContract $contract, int $amount): array
    {
        return [
            'type' => LedgerEntryType::Adjustment,
            'credit' => $amount,
            'description' => 'إلغاء عقد '.$contract->contract_number,
            'reference' => $contract,
        ];
    }

    private function remaining(InstallmentContract $contract): int
    {
        return $contract->installments()->lockForUpdate()->get()->sum(fn ($installment) => $installment->remaining());
    }

    private function recordDownPayment(InstallmentContract $contract, PaymentMethod|string $method): Payment
    {
        return Payment::query()->create([
            'tenant_id' => $contract->tenant_id,
            'customer_id' => $contract->customer_id,
            'installment_contract_id' => $contract->id,
            'kind' => PaymentKind::DownPayment,
            'created_by' => auth()->id(),
            'payment_number' => $this->payments->nextNumber($contract->tenant_id),
            'amount' => $contract->down_payment,
            'method' => $method,
            'status' => PaymentStatus::Completed,
            'paid_at' => $contract->contract_date->isToday() ? now() : $contract->contract_date,
        ]);
    }

    /** @return list<array{description: string, quantity: int, unit_price: int, total: int}> */
    private function normalizeItems(array $items): array
    {
        return array_values(array_map(function (array $item) {
            $description = trim((string) ($item['description'] ?? ''));
            $quantity = (int) ($item['quantity'] ?? 0);
            $unitPrice = (int) ($item['unit_price'] ?? 0);

            if ($description === '' || $quantity < 1 || $unitPrice < 1) {
                throw ValidationException::withMessages(['items' => 'كل مادة تحتاج وصفاً وكمية وسعراً أكبر من صفر.']);
            }

            return [
                'description' => $description,
                'quantity' => $quantity,
                'unit_price' => $unitPrice,
                'total' => $quantity * $unitPrice,
            ];
        }, $items));
    }

    private function schedule(
        array $items,
        MarkupType $markupType,
        float $markupValue,
        InstallmentFrequency $frequency,
        CarbonImmutable $contractDate,
        array $data,
    ): InstallmentSchedule {
        try {
            return $this->calculator->calculate(
                cashPrice: array_sum(array_column($items, 'total')),
                markupType: $markupType,
                markupValue: $markupValue,
                downPayment: (int) ($data['down_payment'] ?? 0),
                installmentsCount: isset($data['installments_count']) ? (int) $data['installments_count'] : null,
                frequency: $frequency,
                contractDate: $contractDate,
                firstDueDate: CarbonImmutable::parse($data['first_due_date']),
                installmentAmount: isset($data['installment_amount']) ? (int) $data['installment_amount'] : null,
            );
        } catch (InvalidInstallmentPlanException $exception) {
            throw ValidationException::withMessages([$exception->field => $exception->getMessage()]);
        }
    }

    /**
     * @template T of \BackedEnum
     *
     * @param  class-string<T>  $class
     * @return T
     */
    private function enum(string $class, \BackedEnum|string $value): \BackedEnum
    {
        return $value instanceof $class ? $value : $class::from($value);
    }
}
