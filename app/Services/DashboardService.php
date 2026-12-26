<?php

namespace App\Services;

use App\Enums\ContractStatus;
use App\Enums\PaymentStatus;
use App\Models\Customer;
use App\Models\Installment;
use App\Models\InstallmentContract;
use App\Models\Payment;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;

class DashboardService
{
    public function stats(): array
    {
        return [
            // An old overpaid account must not hide what the other customers owe.
            'total_remaining' => (int) Customer::query()->where('balance', '>', 0)->sum('balance'),
            'due_today' => $this->remaining(Installment::query()->unpaid()->dueBetween(today(), today())),
            'due_this_month' => $this->remaining(Installment::query()->unpaid()->dueBetween(now()->startOfMonth(), now()->endOfMonth())),
            'overdue_amount' => $this->remaining(Installment::query()->overdue()),
            'overdue_count' => Installment::query()->overdue()->count(),
            'collected_today' => $this->collected(now(), now()),
            'collected_this_month' => $this->collected(now()->startOfMonth(), now()->endOfMonth()),
            'active_contracts' => InstallmentContract::query()->where('status', ContractStatus::Active)->count(),
            'total_customers' => Customer::query()->count(),
        ];
    }

    /**
     * Customers owing the most in overdue installments. Each row has the customer,
     * overdue_amount, overdue_count and oldest_due_date.
     *
     * @return Collection<int, Installment>
     */
    public function mostOverdueCustomers(int $limit = 5): Collection
    {
        return Installment::query()
            ->overdue()
            ->selectRaw('customer_id, sum(amount - paid_amount) as overdue_amount, count(*) as overdue_count, min(due_date) as oldest_due_date')
            ->withCasts(['overdue_amount' => 'integer', 'overdue_count' => 'integer', 'oldest_due_date' => 'date'])
            ->groupBy('customer_id')
            ->orderByDesc('overdue_amount')
            ->with('customer')
            ->limit($limit)
            ->get();
    }

    /** @return list<array{month: string, total: int}> */
    public function monthlyCollections(): array
    {
        return collect(range(5, 0))->map(function (int $monthsAgo) {
            $month = now()->startOfMonth()->subMonths($monthsAgo);

            return [
                'month' => $month->translatedFormat('M Y'),
                'total' => $this->collected($month, $month->copy()->endOfMonth()),
            ];
        })->all();
    }

    private function remaining(Builder $installments): int
    {
        return (int) $installments->toBase()->selectRaw('sum(amount - paid_amount) as total')->value('total');
    }

    private function collected(CarbonInterface $from, CarbonInterface $to): int
    {
        return (int) Payment::query()
            ->where('status', PaymentStatus::Completed)
            ->whereBetween('paid_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()])
            ->sum('amount');
    }
}
