<?php

namespace App\Services;

use App\Enums\InstallmentFrequency;
use App\Enums\MarkupType;
use App\Exceptions\InvalidInstallmentPlanException;
use App\Support\InstallmentSchedule;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;

/** Pure arithmetic with no database access: the preview and the saved contract both use it. */
class InstallmentScheduleCalculator
{
    public const ROUNDING = 250;

    public const MAX_INSTALLMENTS = 60;

    /**
     * @throws InvalidInstallmentPlanException
     */
    public function calculate(
        int $cashPrice,
        MarkupType $markupType,
        float $markupValue,
        int $downPayment,
        int $installmentsCount,
        InstallmentFrequency $frequency,
        CarbonInterface $contractDate,
        CarbonInterface $firstDueDate,
    ): InstallmentSchedule {
        $contractDate = CarbonImmutable::instance($contractDate)->startOfDay();
        $firstDueDate = CarbonImmutable::instance($firstDueDate)->startOfDay();

        $this->ensure($cashPrice > 0, 'items', 'يجب أن يكون السعر النقدي أكبر من صفر.');
        $this->ensure($markupValue >= 0, 'markup_value', 'لا يمكن أن تكون الزيادة سالبة.');
        $this->ensure($downPayment >= 0, 'down_payment', 'لا يمكن أن تكون المقدمة سالبة.');
        $this->ensure(
            $installmentsCount >= 1 && $installmentsCount <= self::MAX_INSTALLMENTS,
            'installments_count',
            'عدد الأقساط يجب أن يكون بين 1 و'.self::MAX_INSTALLMENTS.'.',
        );
        $this->ensure($firstDueDate->gte($contractDate), 'first_due_date', 'تاريخ أول قسط لا يمكن أن يكون قبل تاريخ العقد.');

        $markupAmount = match ($markupType) {
            MarkupType::None => 0,
            MarkupType::Percent => (int) round($cashPrice * $markupValue / 100),
            MarkupType::Fixed => (int) round($markupValue),
        };
        $totalPrice = $cashPrice + $markupAmount;

        $this->ensure($downPayment < $totalPrice, 'down_payment', 'المقدمة يجب أن تكون أقل من السعر الإجمالي.');

        $financedAmount = $totalPrice - $downPayment;
        $base = intdiv($financedAmount, $installmentsCount * self::ROUNDING) * self::ROUNDING;

        $this->ensure($base > 0, 'installments_count', 'مبلغ القسط أقل من '.self::ROUNDING.' د.ع. قلّل عدد الأقساط أو المقدمة.');

        $installments = [];

        for ($i = 0; $i < $installmentsCount; $i++) {
            $isLast = $i === $installmentsCount - 1;

            $installments[] = [
                'number' => $i + 1,
                // Always counted from the first date, so a short month does not shift the ones after it.
                'due_date' => match ($frequency) {
                    InstallmentFrequency::Monthly => $firstDueDate->addMonthsNoOverflow($i),
                    InstallmentFrequency::Weekly => $firstDueDate->addWeeks($i),
                },
                'amount' => $isLast ? $financedAmount - $base * ($installmentsCount - 1) : $base,
            ];
        }

        return new InstallmentSchedule($cashPrice, $markupAmount, $totalPrice, $downPayment, $financedAmount, $installments);
    }

    private function ensure(bool $condition, string $field, string $message): void
    {
        if (! $condition) {
            throw new InvalidInstallmentPlanException($field, $message);
        }
    }
}
