<?php

namespace App\Livewire\Tenant\Customers;

use App\Enums\CustomerStatus;
use App\Livewire\Concerns\DispatchesToast;
use App\Livewire\Tenant\Concerns\InteractsWithTenant;
use App\Models\Customer;
use App\Models\Tenant;
use App\Models\User;
use App\Services\UserAccountService;
use App\Services\TenantQuotaService;
use App\Support\TenantManager;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('layouts.tenant')]
class Form extends Component
{
    use AuthorizesRequests, DispatchesToast, InteractsWithTenant;

    public ?Customer $customer = null;

    public string $name = '';

    public string $phone = '';

    public string $address = '';

    public string $notes = '';

    public string $temporary_password = '';

    public ?string $errorMessage = null;

    public function mount(Tenant $tenant, ?Customer $customer = null): void
    {
        $this->mountTenant($tenant);
        $this->customer = $customer;

        if ($customer) {
            $this->authorize('update', $customer);
            $this->name = $customer->name;
            $this->phone = $customer->phone ?? '';
            $this->address = $customer->address ?? '';
            $this->notes = $customer->notes ?? '';
        } else {
            $this->authorize('create', Customer::class);

            if (! app(TenantQuotaService::class)->canAddCustomer($this->tenant)) {
                session()->flash('toast', [
                    'type' => 'error',
                    'message' => app(TenantQuotaService::class)->limitMessage($this->tenant),
                ]);
                $this->redirectRoute('tenant.customers.index', ['tenant' => $this->tenant], navigate: false);

                return;
            }

            $this->temporary_password = UserAccountService::temporaryPassword();
        }
    }

    public function save(UserAccountService $accounts): void
    {
        $this->errorMessage = null;
        app(TenantManager::class)->set($this->tenant);
        $this->authorize($this->customer ? 'update' : 'create', $this->customer ?? Customer::class);

        $this->phone = $accounts->normalizePhone($this->phone) ?? '';
        $phone = $this->phone;

        $rules = [
            'name' => ['required', 'string', 'max:255'],
            'phone' => [
                'required',
                'string',
                'max:20',
                Rule::unique('customers', 'phone')
                    ->where('tenant_id', $this->tenant->id)
                    ->ignore($this->customer?->id),
            ],
            'address' => ['nullable', 'string'],
            'notes' => ['nullable', 'string'],
        ];

        if (! $this->customer) {
            $rules['temporary_password'] = ['required', 'string', 'min:6'];
        }

        $this->validate($rules, [], [
            'name' => 'الاسم',
            'phone' => 'رقم الهاتف',
            'temporary_password' => 'كلمة المرور المؤقتة',
        ]);

        if (
            ! $this->customer
            && User::query()
                ->where('tenant_id', $this->tenant->id)
                ->where('phone', $phone)
                ->exists()
        ) {
            throw ValidationException::withMessages([
                'phone' => 'رقم الهاتف مستخدم بالفعل في هذا السوق.',
            ]);
        }

        try {
            if ($this->customer) {
                $this->customer->update([
                    'name' => $this->name,
                    'address' => $this->address ?: null,
                    'notes' => $this->notes ?: null,
                ]);

                $this->toastRedirect('تم تحديث بيانات العميل.');
                $this->redirectRoute('tenant.customers.show', [
                    'tenant' => $this->tenant,
                    'customer' => $this->customer,
                ], navigate: false);

                return;
            }

            $quota = app(TenantQuotaService::class);
            if (! $quota->canAddCustomer($this->tenant)) {
                $this->toastError($quota->limitMessage($this->tenant));

                return;
            }

            $customer = DB::transaction(function () use ($accounts, $phone) {
                $customer = Customer::query()->create([
                    'tenant_id' => $this->tenant->id,
                    'name' => $this->name,
                    'phone' => $phone,
                    'address' => $this->address ?: null,
                    'notes' => $this->notes ?: null,
                    'status' => CustomerStatus::Active,
                    'credit_limit' => 0,
                    'balance' => 0,
                ]);

                $accounts->createCustomerUser($customer, $this->temporary_password);

                return $customer;
            });

            session()->flash('new_customer_id', $customer->id);
            session()->flash('customer_temp_password', $this->temporary_password);
            $this->toastRedirect('تم إنشاء العميل. يمكنك الآن إنشاء عقد أقساط له.');

            $this->redirectRoute('tenant.customers.show', [
                'tenant' => $this->tenant,
                'customer' => $customer,
            ], navigate: false);
        } catch (ValidationException $e) {
            throw $e;
        } catch (Throwable $e) {
            report($e);
            $this->toastError('تعذّر إنشاء العميل: '.$e->getMessage());
        }
    }

    public function render()
    {
        return view('livewire.tenant.customers.form')
            ->layoutData([
                'tenant' => $this->tenant,
                'header' => $this->customer ? 'تعديل عميل' : 'إضافة عميل',
            ]);
    }
}
