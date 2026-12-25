<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Customer;
use App\Models\InstallmentContract;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\InstallmentPaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PaymentResource::collection(
            Payment::query()->with('customer')->latest()->paginate(20)
        );
    }

    /** Without contract_id the payment goes to the customer's old open debt. */
    public function store(Request $request, Tenant $tenant, InstallmentPaymentService $service): JsonResponse
    {
        Gate::authorize('create', Payment::class);

        $data = $request->validate([
            'customer_id' => ['required', 'integer', Rule::exists('customers', 'id')->where('tenant_id', $tenant->id)],
            'contract_id' => [
                'nullable',
                'integer',
                Rule::exists('installment_contracts', 'id')
                    ->where('tenant_id', $tenant->id)
                    ->where('customer_id', $request->integer('customer_id')),
            ],
            'amount' => ['required', 'integer', 'min:1'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $details = [
            'amount' => (int) $data['amount'],
            'method' => PaymentMethod::from($data['method']),
            'paidAt' => isset($data['paid_at']) ? Carbon::parse($data['paid_at']) : null,
            'notes' => $data['notes'] ?? null,
            'reference' => $data['reference'] ?? null,
        ];

        $payment = isset($data['contract_id'])
            ? $service->pay(InstallmentContract::query()->findOrFail($data['contract_id']), ...$details)
            : $service->payLegacy(Customer::query()->findOrFail($data['customer_id']), ...$details);

        return (new PaymentResource($payment->load('customer')))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tenant $tenant, Payment $payment): PaymentResource
    {
        return new PaymentResource($payment->load('customer'));
    }

    public function destroy(Tenant $tenant, Payment $payment, InstallmentPaymentService $service): JsonResponse
    {
        Gate::authorize('cancel', $payment);

        $service->cancel($payment);

        return response()->json(['message' => 'تم إلغاء الدفعة']);
    }
}
