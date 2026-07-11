<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Tenant;
use App\Services\DebtLedgerService;
use App\Services\ReportExportService;
use App\Support\Money;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Auth;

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
