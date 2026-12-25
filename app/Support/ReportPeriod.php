<?php

namespace App\Support;

use Carbon\CarbonImmutable;

final readonly class ReportPeriod
{
    public function __construct(
        public CarbonImmutable $from,
        public CarbonImmutable $to,
    ) {}

    public static function rules(): array
    {
        return [
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ];
    }

    public static function attributes(): array
    {
        return ['from' => 'تاريخ البداية', 'to' => 'تاريخ النهاية'];
    }

    public static function currentMonth(): self
    {
        return new self(CarbonImmutable::today()->startOfMonth(), CarbonImmutable::today()->endOfMonth());
    }

    public static function between(string $from, string $to): self
    {
        return new self(CarbonImmutable::parse($from)->startOfDay(), CarbonImmutable::parse($to)->endOfDay());
    }

    public function label(): string
    {
        return 'من '.$this->from->format('Y-m-d').' إلى '.$this->to->format('Y-m-d');
    }
}
