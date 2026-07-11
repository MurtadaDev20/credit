<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\DebtTransaction;
use App\Models\Payment;
use App\Repositories\CustomerRepository;
use Illuminate\Support\Collection;

class DashboardService
{
    public function __construct(
        protected CustomerRepository $customerRepository,
    ) {}

    public function stats(): array
    {
        return [
            'total_debts' => (int) Customer::query()->sum('balance'),
            'total_customers' => Customer::query()->count(),
            'total_debt_accounts' => Customer::query()->where('balance', '>', 0)->count(),
            'daily_purchases' => (int) DebtTransaction::query()->whereDate('transaction_date', today())->sum('total'),
            'monthly_purchases' => (int) DebtTransaction::query()
                ->whereYear('transaction_date', now()->year)
                ->whereMonth('transaction_date', now()->month)
                ->sum('total'),
            'daily_payments' => (int) Payment::query()
                ->whereDate('paid_at', today())
                ->where('status', 'completed')
                ->sum('amount'),
            'monthly_payments' => (int) Payment::query()
                ->whereYear('paid_at', now()->year)
                ->whereMonth('paid_at', now()->month)
                ->where('status', 'completed')
                ->sum('amount'),
            'customers_with_debt' => Customer::query()->where('balance', '>', 0)->count(),
        ];
    }

    public function topDebtors(int $limit = 5): Collection
    {
        return $this->customerRepository->topDebtors($limit);
    }

    public function recentDebts(int $limit = 5): Collection
    {
        return DebtTransaction::query()
            ->with('customer')
            ->latest('transaction_date')
            ->limit($limit)
            ->get();
    }

    public function monthlyDebt(): array
    {
        return collect(range(5, 0))->map(function ($i) {
            $date = now()->subMonths($i);

            return [
                'month' => $date->translatedFormat('M Y'),
                'total' => (int) DebtTransaction::query()
                    ->whereYear('transaction_date', $date->year)
                    ->whereMonth('transaction_date', $date->month)
                    ->sum('total'),
            ];
        })->toArray();
    }

    public function dailyDebt(): array
    {
        return collect(range(6, 0))->map(function ($i) {
            $date = now()->subDays($i);

            return [
                'day' => $date->format('d/m'),
                'total' => (int) DebtTransaction::query()
                    ->whereDate('transaction_date', $date)
                    ->sum('total'),
            ];
        })->toArray();
    }
}
