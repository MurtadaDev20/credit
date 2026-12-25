<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\InstallmentContractResource;
use App\Models\InstallmentContract;
use App\Models\Tenant;
use App\Services\InstallmentContractService;
use App\Support\ContractRules;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class InstallmentContractController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        Gate::authorize('viewAny', InstallmentContract::class);

        return InstallmentContractResource::collection(
            InstallmentContract::query()->with('customer')->withPaid()->latest('id')->paginate(20)
        );
    }

    public function store(Request $request, Tenant $tenant, InstallmentContractService $service): JsonResponse
    {
        Gate::authorize('create', InstallmentContract::class);

        $data = $request->validate([
            ...ContractRules::for($tenant->id, $request->input('markup_type')),
            'down_payment_method' => ['sometimes', Rule::enum(PaymentMethod::class)],
        ], [], ContractRules::attributes());

        $contract = $service->create([...$data, 'tenant_id' => $tenant->id, 'customer_id' => (int) $data['customer_id']]);

        return $this->details($contract)->response()->setStatusCode(201);
    }

    public function show(Tenant $tenant, InstallmentContract $installmentContract): InstallmentContractResource
    {
        Gate::authorize('view', $installmentContract);

        return $this->details($installmentContract);
    }

    /** Payments stay recorded unless reverse_payments is true, which is for a contract entered by mistake. */
    public function cancel(Request $request, Tenant $tenant, InstallmentContract $installmentContract, InstallmentContractService $service): InstallmentContractResource
    {
        Gate::authorize('cancel', $installmentContract);

        $data = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
            'reverse_payments' => ['sometimes', 'boolean'],
        ], [], ['reason' => 'سبب الإلغاء']);

        return $this->details($service->cancel($installmentContract, $data['reason'], (bool) ($data['reverse_payments'] ?? false)));
    }

    private function details(InstallmentContract $contract): InstallmentContractResource
    {
        return new InstallmentContractResource($contract->load(['customer', 'items', 'installments']));
    }
}
