<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\InvoiceType;
use App\Http\Controllers\Controller;
use App\Http\Resources\InvoiceResource;
use App\Models\Invoice;
use App\Models\Tenant;
use App\Services\InvoiceService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;

class InvoiceController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return InvoiceResource::collection(
            Invoice::query()->with('customer')->latest()->paginate(20)
        );
    }

    public function store(Request $request, InvoiceService $invoiceService): JsonResponse
    {
        $data = $request->validate([
            'customer_id' => ['required', Rule::exists('customers', 'id')->where('tenant_id', auth()->user()->tenant_id)],
            'type' => ['required', Rule::enum(InvoiceType::class)],
            'discount_amount' => ['nullable', 'numeric', 'min:0'],
            'paid_amount' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.description' => ['required', 'string'],
            'items.*.quantity' => ['required', 'numeric', 'min:0.01'],
            'items.*.unit_price' => ['required', 'numeric', 'min:0'],
        ]);

        $data['tenant_id'] = auth()->user()->tenant_id;
        $items = $data['items'];
        unset($data['items']);

        $invoice = $invoiceService->create($data, $items);

        return (new InvoiceResource($invoice))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tenant $tenant, Invoice $invoice): InvoiceResource
    {
        return new InvoiceResource($invoice->load(['customer', 'items']));
    }

    public function destroy(Tenant $tenant, Invoice $invoice, InvoiceService $invoiceService): JsonResponse
    {
        $invoiceService->cancel($invoice);

        return response()->json(['message' => 'تم إلغاء الفاتورة']);
    }
}
