<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\PaymentStatus;
use App\Exports\ReportExport;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Support\Money;
use App\Support\ReportPeriod;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\Response;

class ReportExportService
{
    public const TYPES = [
        'due' => 'الأقساط المستحقة',
        'arrears' => 'المتأخرات',
        'collections' => 'التحصيلات',
        'contracts' => 'العقود',
    ];

    /** Building a PDF takes about 350 MB per 1000 rows; Excel has no such limit. */
    public const MAX_PDF_ROWS = 1000;

    /** Columns holding an amount in dinars, by position. */
    private const MONEY_COLUMNS = [
        'due' => [5, 6],
        'arrears' => [7],
        'collections' => [5],
        'contracts' => [3, 4, 5],
    ];

    public function title(string $type): string
    {
        return 'تقرير '.self::TYPES[$type];
    }

    /** Arrears are always as of today. */
    public function usesPeriod(string $type): bool
    {
        return $type !== 'arrears';
    }

    public function headings(string $type): array
    {
        return match ($type) {
            'due' => ['تاريخ الاستحقاق', 'العميل', 'الهاتف', 'العقد', 'القسط', 'مبلغ القسط', 'المتبقي'],
            'arrears' => ['العميل', 'الهاتف', 'العقد', 'القسط', 'تاريخ الاستحقاق', 'أيام التأخير', 'الفئة', 'المتبقي'],
            'collections' => ['رقم الدفعة', 'التاريخ', 'العميل', 'عن', 'طريقة الدفع', 'المبلغ'],
            'contracts' => ['العقد', 'التاريخ', 'العميل', 'السعر الإجمالي', 'المقدمة', 'المتبقي', 'نسبة السداد', 'الحالة'],
        };
    }

    public function query(string $type, ReportPeriod $period): Builder
    {
        return match ($type) {
            'due' => Installment::query()->unpaid()->dueBetween($period->from, $period->to)
                ->with(['customer', 'contract'])->orderBy('due_date')->orderBy('id'),
            'arrears' => Installment::query()->overdue()
                ->with(['customer', 'contract'])->orderBy('due_date')->orderBy('id'),
            'collections' => Payment::query()->where('status', PaymentStatus::Completed)
                ->whereBetween('paid_at', [$period->from, $period->to])
                ->with(['customer', 'contract'])->latest('paid_at')->latest('id'),
            'contracts' => InstallmentContract::query()
                ->whereBetween('contract_date', [$period->from, $period->to])
                ->with('customer')->withPaid()->latest('contract_date')->latest('id'),
        };
    }

    /** One record with amounts as plain numbers, in the order of headings(). */
    public function row(string $type, Model $record): array
    {
        $customer = $record->customer?->name ?? '—';
        $phone = $record->customer?->phone ?? '—';

        return match ($type) {
            'due' => [
                $record->due_date->format('Y-m-d'), $customer, $phone, $record->contract->contract_number,
                $record->number.'/'.$record->contract->installments_count, $record->amount, $record->remaining(),
            ],
            'arrears' => [
                $customer, $phone, $record->contract->contract_number,
                $record->number.'/'.$record->contract->installments_count, $record->due_date->format('Y-m-d'),
                $days = (int) $record->due_date->diffInDays(today()), $this->bucket($days), $record->remaining(),
            ],
            'collections' => [
                $record->payment_number, $record->paid_at->format('Y-m-d'), $customer,
                $record->contract?->contract_number ?? 'رصيد سابق', $record->method->label(), (int) $record->amount,
            ],
            'contracts' => [
                $record->contract_number, $record->contract_date->format('Y-m-d'), $customer,
                $record->total_price, $record->down_payment, $record->remaining(),
                $record->status === ContractStatus::Cancelled ? '—' : $record->paidPercent().'%', $record->status->label(),
            ],
        };
    }

    /** The same row as text for the screen and PDF. */
    public function displayRow(string $type, Model $record): array
    {
        $row = $this->row($type, $record);

        foreach (self::MONEY_COLUMNS[$type] as $column) {
            $row[$column] = Money::format($row[$column]);
        }

        return $row;
    }

    /** @return array<string, string> Totals of the whole report, not of one page. */
    public function summary(string $type, ReportPeriod $period): array
    {
        $remaining = fn (Builder $query) => (int) $query->toBase()->reorder()->selectRaw('sum(amount - paid_amount) as total')->value('total');

        return match ($type) {
            'due' => ['المتبقي' => Money::format($remaining($this->query($type, $period)))],
            'arrears' => [
                '1-30 يوم' => Money::format($remaining(Installment::query()->overdue()->dueBetween(today()->subDays(30), today()->subDay()))),
                '31-60 يوم' => Money::format($remaining(Installment::query()->overdue()->dueBetween(today()->subDays(60), today()->subDays(31)))),
                'أكثر من 60 يوم' => Money::format($remaining(Installment::query()->overdue()->where('due_date', '<', today()->subDays(60)))),
                'المجموع' => Money::format($remaining(Installment::query()->overdue())),
            ],
            'collections' => ['المجموع' => Money::format($this->query($type, $period)->sum('amount'))],
            'contracts' => $this->contractsSummary($period),
        };
    }

    public function downloadExcel(string $type, ReportPeriod $period): BinaryFileResponse
    {
        $headings = $this->headings($type);

        foreach (self::MONEY_COLUMNS[$type] as $column) {
            $headings[$column] .= ' (د.ع)';
        }

        return Excel::download(
            new ReportExport($this->records($type, $period)->map(fn (Model $record) => $this->row($type, $record)), $headings, $this->title($type)),
            $this->filename($type, $period, 'xlsx'),
        );
    }

    public function downloadPdf(string $type, ReportPeriod $period, string $tenantName): Response
    {
        return Pdf::loadView('pdf.report', [
            'title' => $this->title($type),
            'subtitle' => $this->usesPeriod($type) ? $period->label() : 'لغاية '.today()->format('Y-m-d'),
            'tenantName' => $tenantName,
            'headings' => $this->headings($type),
            'rows' => $this->records($type, $period)->map(fn (Model $record) => $this->displayRow($type, $record)),
            'summary' => $this->summary($type, $period),
        ])->setPaper('a4', 'landscape')->download($this->filename($type, $period, 'pdf'));
    }

    private function records(string $type, ReportPeriod $period): Collection
    {
        return $this->query($type, $period)->get()->toBase();
    }

    private function filename(string $type, ReportPeriod $period, string $extension): string
    {
        $dates = $this->usesPeriod($type)
            ? $period->from->format('Y-m-d').'_'.$period->to->format('Y-m-d')
            : today()->format('Y-m-d');

        return $this->title($type).'-'.$dates.'.'.$extension;
    }

    private function bucket(int $days): string
    {
        return match (true) {
            $days <= 30 => '1-30 يوم',
            $days <= 60 => '31-60 يوم',
            default => 'أكثر من 60 يوم',
        };
    }

    /** Cancelled contracts are listed but not counted. */
    private function contractsSummary(ReportPeriod $period): array
    {
        $contracts = InstallmentContract::query()
            ->whereBetween('contract_date', [$period->from, $period->to])
            ->where('status', '!=', ContractStatus::Cancelled);
        $financed = (int) (clone $contracts)->sum('financed_amount');
        $paid = (int) Installment::query()->whereIn('installment_contract_id', (clone $contracts)->select('id'))->sum('paid_amount');

        return [
            'العقود غير الملغاة' => number_format((clone $contracts)->count()),
            'مجموع الأسعار' => Money::format((int) (clone $contracts)->sum('total_price')),
            'المتبقي' => Money::format($financed - $paid),
        ];
    }
}
