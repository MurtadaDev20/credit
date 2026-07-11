<?php

namespace App\Repositories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Collection;

class CustomerRepository
{
    public function all(): Collection
    {
        return Customer::query()->latest()->get();
    }

    public function find(int $id): ?Customer
    {
        return Customer::query()->find($id);
    }

    public function create(array $data): Customer
    {
        return Customer::query()->create($data);
    }

    public function update(Customer $customer, array $data): Customer
    {
        $customer->update($data);

        return $customer->fresh();
    }

    public function topDebtors(int $limit = 5): Collection
    {
        return Customer::query()
            ->where('balance', '>', 0)
            ->orderByDesc('balance')
            ->limit($limit)
            ->get();
    }
}
