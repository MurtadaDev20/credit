<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final readonly class InstallmentSchedule
{
    /**
     * @param  list<array{number: int, due_date: CarbonImmutable, amount: int}>  $installments
     */
    public function __construct(
        public int $cashPrice,
        public int $markupAmount,
        public int $totalPrice,
        public int $downPayment,
        public int $financedAmount,
        public array $installments,
    ) {}
}
