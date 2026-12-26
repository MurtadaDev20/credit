<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\LedgerEntry;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use App\Services\ReportExportService;
use App\Support\Money;
use App\Support\ReportPeriod;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;

class ExportController extends Controller
{
    public function customerStatementPrint(Tenant $tenant, Customer $customer, DebtLedgerService $ledger)
    {
        abort_unless($customer->tenant_id === $tenant->id, 404);

        return $this->statementPrint($tenant, $customer, $ledger);
    }

    public function portalStatementPrint(Tenant $tenant, DebtLedgerService $ledger)
    {
        $customer = Auth::user()->customerProfile;
        abort_unless($customer && $customer->tenant_id === $tenant->id, 403);

        return $this->statementPrint($tenant, $customer, $ledger);
    }

    protected function statementPrint(Tenant $tenant, Customer $customer, DebtLedgerService $ledger)
    {
        $customer->refresh();

        return view('prints.statement', [
            'tenant' => $tenant,
            'customer' => $customer,
            'entries' => $ledger->getStatement($customer),
            'balance' => Money::format($customer->balance),
            'printedAt' => now(),
        ]);
    }

    public function contractPrint(Tenant $tenant, InstallmentContract $contract)
    {
        abort_unless($contract->tenant_id === $tenant->id, 404);
        Gate::authorize('view', $contract);

        return view('prints.contract', [
            'tenant' => $tenant,
            'contract' => $contract->load(['customer', 'items', 'installments']),
        ]);
    }

    public function paymentReceipt(Tenant $tenant, Payment $payment)
    {
        abort_unless($payment->tenant_id === $tenant->id, 404);
        Gate::authorize('view', $payment);

        return view('prints.receipt', [
            'tenant' => $tenant,
            'payment' => $payment->load(['customer', 'contract', 'allocations.installment']),
            // The payment's own statement line, not the later line of a cancellation.
            'balanceAfter' => LedgerEntry::query()
                ->where('reference_type', $payment->getMorphClass())
                ->where('reference_id', $payment->id)
                ->oldest('id')
                ->value('balance_after'),
        ]);
    }

    public function reportPdf(Request $request, Tenant $tenant, string $type, ReportExportService $service)
    {
        $period = $this->reportPeriod($request, $type);

        if ($service->query($type, $period)->count() > ReportExportService::MAX_PDF_ROWS) {
            return redirect()
                ->route('tenant.reports.index', ['tenant' => $tenant, 'tab' => $type, ...$request->only(['from', 'to'])])
                ->with('toast', ['type' => 'error', 'message' => 'التقرير أكبر من '.ReportExportService::MAX_PDF_ROWS.' سطر. قلّل الفترة أو استخدم Excel.']);
        }

        return $service->downloadPdf($type, $period, $tenant->name);
    }

    public function reportExcel(Request $request, Tenant $tenant, string $type, ReportExportService $service)
    {
        return $service->downloadExcel($type, $this->reportPeriod($request, $type));
    }

    /** Without dates in the link the report covers the current month. */
    private function reportPeriod(Request $request, string $type): ReportPeriod
    {
        abort_unless(isset(ReportExportService::TYPES[$type]), 404);
        Gate::authorize('viewReports', InstallmentContract::class);

        if (! $request->hasAny(['from', 'to'])) {
            return ReportPeriod::currentMonth();
        }

        $data = $request->validate(ReportPeriod::rules(), [], ReportPeriod::attributes());

        return ReportPeriod::between($data['from'], $data['to']);
    }
}
