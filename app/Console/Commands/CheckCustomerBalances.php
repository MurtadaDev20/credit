<?php

namespace App\Console\Commands;

use App\Models\Customer;
use Illuminate\Console\Command;

class CheckCustomerBalances extends Command
{
    protected $signature = 'balances:check';

    protected $description = 'Read-only: list customers whose stored balance or statement differs from the calculated balance';

    public function handle(): int
    {
        $rows = [];
        $checked = 0;

        foreach (Customer::query()->withTrashed()->with('tenant')->lazyById() as $customer) {
            $checked++;
            $calculated = $customer->calculatedBalance();
            $last = $customer->ledgerEntries()->orderByDesc('created_at')->orderByDesc('id')->value('balance_after');
            $statement = (int) $last;

            if ($customer->balance !== $calculated || $statement !== $calculated) {
                $rows[] = [
                    $customer->id,
                    $customer->name,
                    $customer->tenant?->name ?? '-',
                    number_format($customer->balance),
                    number_format($statement),
                    number_format($calculated),
                    number_format($calculated - $customer->balance),
                ];
            }
        }

        $different = count($rows);
        $this->info("Checked {$checked} customers, {$different} differ. Nothing was changed.");

        if ($rows !== []) {
            $this->table(['ID', 'Customer', 'Market', 'Stored', 'Statement', 'Calculated', 'Difference'], $rows);
        }

        return self::SUCCESS;
    }
}
