<?php

namespace App\Services;

use App\Enums\PaymentStatus;
use App\Exports\ReportExport;
use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Payment;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportExportService
{
    public function debtsData(): Collection
    {
        return Customer::query()
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->get()
            ->map(fn (Customer $c) => [
                $c->name,
                $c->phone ?? '-',
                Money::format($c->balance),
            ]);
    }

    public function collectionsData(): Collection
    {
        return Payment::query()
            ->where('status', PaymentStatus::Completed)
            ->with('customer')
            ->latest('paid_at')
            ->get()
            ->map(fn (Payment $p) => [
                $p->payment_number,
                $p->customer->name,
                Money::format($p->amount),
                $p->method->label(),
                $p->paid_at->format('Y-m-d'),
            ]);
    }

    public function purchasesData(): Collection
    {
        return DebtTransaction::query()
            ->with('customer')
            ->latest('transaction_date')
            ->get()
            ->map(fn (DebtTransaction $d) => [
                $d->transaction_date->format('Y-m-d'),
                $d->customer->name,
                $d->description,
                number_format((float) $d->quantity, 2),
                Money::format($d->unit_price),
                Money::format($d->total),
            ]);
    }

    public function headings(string $type): array
    {
        return match ($type) {
            'collections' => ['رقم الدفعة', 'العميل', 'المبلغ', 'طريقة الدفع', 'التاريخ'],
            'purchases' => ['التاريخ', 'العميل', 'الوصف', 'الكمية', 'سعر الوحدة', 'الإجمالي'],
            default => ['العميل', 'الهاتف', 'الرصيد المتبقي'],
        };
    }

    public function title(string $type): string
    {
        return match ($type) {
            'collections' => 'تقرير التحصيلات',
            'purchases' => 'تقرير المشتريات',
            default => 'تقرير الديون',
        };
    }

    public function data(string $type): Collection
    {
        return match ($type) {
            'collections' => $this->collectionsData(),
            'purchases' => $this->purchasesData(),
            default => $this->debtsData(),
        };
    }

    public function downloadExcel(string $type): BinaryFileResponse
    {
        $filename = $this->title($type).'-'.now()->format('Y-m-d').'.xlsx';

        return Excel::download(
            new ReportExport($this->data($type), $this->headings($type), $this->title($type)),
            $filename
        );
    }

    public function downloadPdf(string $type, ?string $tenantName = null): Response
    {
        $title = $this->title($type);
        $headings = $this->headings($type);
        $rows = $this->data($type);

        $pdf = Pdf::loadView('pdf.report', compact('title', 'headings', 'rows', 'tenantName'))
            ->setPaper('a4', 'landscape');

        return $pdf->download($title.'-'.now()->format('Y-m-d').'.pdf');
    }
}
