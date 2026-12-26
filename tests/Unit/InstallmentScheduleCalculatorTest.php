<?php

namespace Tests\Unit;

use App\Enums\InstallmentFrequency;
use App\Enums\MarkupType;
use App\Exceptions\InvalidInstallmentPlanException;
use App\Services\InstallmentScheduleCalculator;
use App\Support\InstallmentSchedule;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class InstallmentScheduleCalculatorTest extends TestCase
{
    public function test_reference_example(): void
    {
        $schedule = $this->calculate(['markupType' => MarkupType::Percent, 'markupValue' => 20, 'downPayment' => 200000]);
        $amounts = array_column($schedule->installments, 'amount');

        $this->assertSame(200000, $schedule->markupAmount);
        $this->assertSame(1200000, $schedule->totalPrice);
        $this->assertSame(1000000, $schedule->financedAmount);
        $this->assertSame([...array_fill(0, 11, 83250), 84250], $amounts);
    }

    public function test_installments_always_add_up_to_the_financed_amount(): void
    {
        foreach ([1000000, 999999, 750001, 123457] as $price) {
            foreach (range(1, 60) as $count) {
                $schedule = $this->calculate(['cashPrice' => $price, 'downPayment' => 10001, 'installmentsCount' => $count]);
                $amounts = array_column($schedule->installments, 'amount');

                $this->assertCount($count, $amounts);
                $this->assertSame($price - 10001, array_sum($amounts));
                $this->assertSame(range(1, $count), array_column($schedule->installments, 'number'));

                foreach (array_slice($amounts, 0, -1) as $amount) {
                    $this->assertSame(0, $amount % 250);
                }
                $this->assertGreaterThanOrEqual($amounts[0], end($amounts));
            }
        }
    }

    public function test_a_chosen_amount_decides_the_number_of_installments(): void
    {
        $amounts = fn (int $price, int $amount) => array_column(
            $this->calculate(['cashPrice' => $price, 'installmentsCount' => null, 'installmentAmount' => $amount])->installments,
            'amount',
        );

        $this->assertSame(array_fill(0, 20, 50000), $amounts(1000000, 50000));
        $this->assertSame([...array_fill(0, 14, 70000), 20000], $amounts(1000000, 70000));
        $this->assertSame([300000], $amounts(300000, 500000));
        $this->assertCount(60, $amounts(1000000, 16750));

        foreach ([1000000, 999999, 123457] as $price) {
            foreach ([25000, 33333, 50000, 123457] as $amount) {
                $this->assertSame($price, array_sum($amounts($price, $amount)));
                $this->assertGreaterThan(0, min($amounts($price, $amount)));
            }
        }
    }

    public function test_markup_types(): void
    {
        $this->assertSame(0, $this->calculate(['markupValue' => 50])->markupAmount);
        $this->assertSame(75000, $this->calculate(['markupType' => MarkupType::Fixed, 'markupValue' => 75000])->markupAmount);
        // 12.5% of 333,333 = 41,666.625
        $this->assertSame(41667, $this->calculate(['cashPrice' => 333333, 'markupType' => MarkupType::Percent, 'markupValue' => 12.5])->markupAmount);
    }

    public function test_monthly_dates_return_to_the_original_day_after_a_short_month(): void
    {
        $this->assertSame(
            ['2027-01-31', '2027-02-28', '2027-03-31', '2027-04-30'],
            $this->dates(['installmentsCount' => 4, 'firstDueDate' => '2027-01-31']),
        );
        $this->assertSame(
            ['2028-01-31', '2028-02-29', '2028-03-31'],
            $this->dates(['installmentsCount' => 3, 'firstDueDate' => '2028-01-31']),
        );
    }

    public function test_weekly_dates(): void
    {
        $this->assertSame(
            ['2027-02-20', '2027-02-27', '2027-03-06'],
            $this->dates(['installmentsCount' => 3, 'firstDueDate' => '2027-02-20', 'frequency' => InstallmentFrequency::Weekly]),
        );
    }

    public function test_limits_are_accepted(): void
    {
        $this->assertCount(1, $this->calculate(['installmentsCount' => 1])->installments);
        $this->assertCount(60, $this->calculate(['installmentsCount' => 60])->installments);
        $this->assertSame('2027-01-01', $this->dates(['firstDueDate' => '2027-01-01'])[0]);
        $this->assertSame(250, $this->calculate(['cashPrice' => 3000])->installments[0]['amount']);
    }

    #[DataProvider('invalidPlans')]
    public function test_invalid_plans_are_rejected(array $input, string $field): void
    {
        try {
            $this->calculate($input);
            $this->fail('The plan should have been rejected.');
        } catch (InvalidInstallmentPlanException $exception) {
            $this->assertSame($field, $exception->field);
            $this->assertMatchesRegularExpression('/\p{Arabic}/u', $exception->getMessage());
        }
    }

    public static function invalidPlans(): array
    {
        return [
            'no items' => [['cashPrice' => 0], 'items'],
            'negative markup' => [['markupType' => MarkupType::Fixed, 'markupValue' => -1], 'markup_value'],
            'negative down payment' => [['downPayment' => -1], 'down_payment'],
            'down payment equals total' => [['downPayment' => 1000000], 'down_payment'],
            'down payment above total' => [['downPayment' => 1000001], 'down_payment'],
            'zero installments' => [['installmentsCount' => 0], 'installments_count'],
            'too many installments' => [['installmentsCount' => 61], 'installments_count'],
            'installment below 250' => [['cashPrice' => 2999], 'installments_count'],
            'no plan' => [['installmentsCount' => null], 'installments_count'],
            'amount below 250' => [['installmentAmount' => 249], 'installment_amount'],
            'amount needing more than 60 installments' => [['installmentAmount' => 16500], 'installment_amount'],
            'first due date before contract' => [['firstDueDate' => '2026-12-31'], 'first_due_date'],
        ];
    }

    private function calculate(array $overrides = []): InstallmentSchedule
    {
        $input = [
            'cashPrice' => 1000000,
            'markupType' => MarkupType::None,
            'markupValue' => 0,
            'downPayment' => 0,
            'installmentsCount' => 12,
            'frequency' => InstallmentFrequency::Monthly,
            'contractDate' => '2027-01-01',
            'firstDueDate' => '2027-02-01',
            ...$overrides,
        ];
        $input['contractDate'] = CarbonImmutable::parse($input['contractDate']);
        $input['firstDueDate'] = CarbonImmutable::parse($input['firstDueDate']);

        return (new InstallmentScheduleCalculator)->calculate(...$input);
    }

    private function dates(array $overrides): array
    {
        return array_map(
            fn (array $installment) => $installment['due_date']->toDateString(),
            $this->calculate($overrides)->installments,
        );
    }
}
