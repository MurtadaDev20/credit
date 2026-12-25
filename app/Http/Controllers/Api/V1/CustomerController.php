<?php

namespace App\Http\Controllers\Api\V1;

use App\Enums\CustomerStatus;
use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Tenant;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

class CustomerController extends Controller
{
    public function index(): AnonymousResourceCollection
    {
        return \App\Http\Resources\CustomerResource::collection(
            Customer::query()->latest()->paginate(20)
        );
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('customers', 'phone')->where('tenant_id', auth()->user()->tenant_id)],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ]);

        $customer = Customer::query()->create($data);

        return (new \App\Http\Resources\CustomerResource($customer))
            ->response()
            ->setStatusCode(201);
    }

    public function show(Tenant $tenant, Customer $customer): \App\Http\Resources\CustomerResource
    {
        return new \App\Http\Resources\CustomerResource($customer->load('ledgerEntries'));
    }

    public function update(Request $request, Tenant $tenant, Customer $customer): \App\Http\Resources\CustomerResource
    {
        $data = $request->validate([
            'name' => ['sometimes', 'string', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50', Rule::unique('customers', 'phone')->where('tenant_id', $tenant->id)->ignore($customer->id)],
            'email' => ['nullable', 'email'],
            'address' => ['nullable', 'string'],
            'credit_limit' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
            'status' => ['sometimes', Rule::enum(CustomerStatus::class)],
        ]);

        $customer->update($data);

        return new \App\Http\Resources\CustomerResource($customer);
    }

    public function destroy(Tenant $tenant, Customer $customer): JsonResponse
    {
        // Reports and statements still need customers that have financial history.
        if ($customer->ledgerEntries()->exists() || $customer->invoices()->exists() || $customer->payments()->exists()) {
            throw ValidationException::withMessages([
                'customer' => 'لا يمكن حذف عميل لديه حركات مالية. يمكنك أرشفته بدلاً من ذلك.',
            ]);
        }

        $customer->delete();

        return response()->json(['message' => 'تم حذف العميل']);
    }
}
