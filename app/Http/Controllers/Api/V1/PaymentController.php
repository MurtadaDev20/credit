<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\PaymentResource;
use App\Models\Payment;
use App\Models\Tenant;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class PaymentController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return PaymentResource::collection(
            Payment::query()->with('customer')->latest()->paginate(20)
        );
    }

    public function store(Request $request, PaymentService $paymentService): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', auth()->user()->tenant_id)],
            'invoice_id' => ['nullable', Rule::exists('invoices', 'id')->where('tenant_id', auth()->user()->tenant_id)],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'method' => ['required', Rule::enum(PaymentMethod::class)],
            'reference' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
            'paid_at' => ['nullable', 'date'],
        ]);

        $data['tenant_id'] = auth()->user()->tenant_id;

        $payment = $paymentService->create($data);

        return (new PaymentResource($payment))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tenant $tenant, Payment $payment): PaymentResource
    {
        return new PaymentResource($payment->load(['customer', 'invoice']));
    }

    public function destroy(Tenant $tenant, Payment $payment, PaymentService $paymentService): JsonResponse
    {
        $paymentService->cancel($payment);

        return response()->json(['message' => 'تم إلغاء الدفعة']);
    }
}
