<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Events\PaymentReceived;
use App\Models\Invoice;
use App\Models\Payment;
use App\Repositories\PaymentRepository;
use Illuminate\Support\Facades\DB;

class PaymentService
{
    public function __construct(
        protected PaymentRepository $paymentRepository,
        protected LedgerService $ledgerService
    ) {}

    public function create(array $data): Payment
    {
        return DB::transaction(function () use ($data) {
            $payment = Payment::query()->create([
                ...$data,
                'payment_number' => $this->paymentRepository->nextNumber($data['tenant_id']),
                'status' => PaymentStatus::Completed,
                'created_by' => auth()->id(),
                'paid_at' => $data['paid_at'] ?? now(),
            ]);

            if ($payment->invoice_id) {
                $invoice = Invoice::query()->find($payment->invoice_id);
                if ($invoice) {
                    $newPaid = min($invoice->paid_amount + $payment->amount, $invoice->total);
                    $invoice->update([
                        'paid_amount' => $newPaid,
                        'remaining_amount' => max($invoice->total - $newPaid, 0),
                    ]);
                }
            }

            $this->ledgerService->recordPayment($payment);
            event(new PaymentReceived($payment));

            return $payment->fresh(['customer', 'invoice']);
        });
    }

    public function cancel(Payment $payment): Payment
    {
        return DB::transaction(function () use ($payment) {
            if ($payment->status === PaymentStatus::Cancelled) {
                return $payment;
            }

            $payment->update(['status' => PaymentStatus::Cancelled]);

            $this->ledgerService->recordAdjustment(
                $payment->customer,
                $payment->amount,
                'إلغاء دفعة '.$payment->payment_number,
                $payment
            );

            if ($payment->invoice_id) {
                $invoice = Invoice::query()->find($payment->invoice_id);
                if ($invoice) {
                    $newPaid = max($invoice->paid_amount - $payment->amount, 0);
                    $invoice->update([
                        'paid_amount' => $newPaid,
                        'remaining_amount' => $invoice->total - $newPaid,
                    ]);
                }
            }

            return $payment->fresh();
        });
    }
}
