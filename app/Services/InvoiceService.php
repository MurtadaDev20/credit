<?php

namespace App\Services;

use App\Enums\InvoiceStatus;
use App\Enums\InvoiceType;
use App\Enums\LedgerEntryType;
use App\Events\CreditLimitExceeded;
use App\Events\InvoiceCreated;
use App\Models\Customer;
use App\Models\Invoice;
use App\Models\InvoiceItem;
use App\Repositories\InvoiceRepository;
use Illuminate\Support\Facades\DB;

class InvoiceService
{
    public function __construct(protected InvoiceRepository $invoiceRepository) {}

    public function create(array $data, array $items): Invoice
    {
        return DB::transaction(function () use ($data, $items) {
            $invoice = Invoice::query()->create([
                ...$data,
                'invoice_number' => $this->invoiceRepository->nextNumber($data['tenant_id']),
                'status' => InvoiceStatus::Confirmed,
                'issued_by' => auth()->id(),
            ]);

            $subtotal = 0;
            $taxAmount = 0;

            foreach ($items as $item) {
                $lineSubtotal = ($item['quantity'] * $item['unit_price']) - ($item['discount'] ?? 0);
                $lineTax = $lineSubtotal * (($item['tax_rate'] ?? 0) / 100);
                $lineTotal = $lineSubtotal + $lineTax;

                InvoiceItem::query()->create([
                    'invoice_id' => $invoice->id,
                    'product_id' => $item['product_id'] ?? null,
                    'description' => $item['description'],
                    'quantity' => $item['quantity'],
                    'unit_price' => $item['unit_price'],
                    'discount' => $item['discount'] ?? 0,
                    'tax_rate' => $item['tax_rate'] ?? 0,
                    'total' => $lineTotal,
                ]);

                $subtotal += $lineSubtotal;
                $taxAmount += $lineTax;
            }

            $discountAmount = $data['discount_amount'] ?? 0;
            $total = $subtotal + $taxAmount - $discountAmount;
            $paidAmount = $data['paid_amount'] ?? 0;

            if ($data['type'] === InvoiceType::Cash->value) {
                $paidAmount = $total;
            }

            $remaining = max($total - $paidAmount, 0);

            $invoice->update([
                'subtotal' => $subtotal,
                'tax_amount' => $taxAmount,
                'discount_amount' => $discountAmount,
                'total' => $total,
                'paid_amount' => $paidAmount,
                'remaining_amount' => $remaining,
            ]);

            if ($remaining > 0) {
                app(LedgerService::class)->recordInvoice($invoice);
            }

            event(new InvoiceCreated($invoice));

            $customer = Customer::query()->find($invoice->customer_id);
            if ($customer?->isOverCreditLimit()) {
                event(new CreditLimitExceeded($customer));
            }

            return $invoice->fresh(['items', 'customer']);
        });
    }

    public function cancel(Invoice $invoice): Invoice
    {
        return DB::transaction(function () use ($invoice) {
            if ($invoice->status === InvoiceStatus::Cancelled) {
                return $invoice;
            }

            $invoice->update([
                'status' => InvoiceStatus::Cancelled,
                'cancelled_at' => now(),
            ]);

            if ($invoice->remaining_amount > 0) {
                app(LedgerService::class)->recordAdjustment(
                    $invoice->customer,
                    -$invoice->remaining_amount,
                    'إلغاء فاتورة '.$invoice->invoice_number,
                    $invoice
                );
            }

            return $invoice->fresh();
        });
    }
}
