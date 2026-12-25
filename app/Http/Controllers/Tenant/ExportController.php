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
use Barryvdh\DomPDF\Facade\Pdf;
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

    public function reportPdf(Tenant $tenant, string $type, ReportExportService $service)
    {
        abort_unless(in_array($type, ['debts', 'collections', 'purchases'], true), 404);

        return $service->downloadPdf($type, $tenant->name);
    }

    public function reportExcel(Tenant $tenant, string $type, ReportExportService $service)
    {
        abort_unless(in_array($type, ['debts', 'collections', 'purchases'], true), 404);

        return $service->downloadExcel($type);
    }
}
