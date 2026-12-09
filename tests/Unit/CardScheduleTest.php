<?php

namespace Tests\Unit;

use App\Services\Finance\CardSchedule;
use PHPUnit\Framework\TestCase;

class CardScheduleTest extends TestCase
{
    public function test_installments_preserve_cents_across_small_and_large_amounts(): void
    {
        $schedule = new CardSchedule;
        foreach ([['0.02', 3], ['10.01', 12], ['9999999999999.99', 36]] as [$amount, $count]) {
            $parts = $schedule->installments($amount, $count);
            $this->assertCount($count, $parts);
            $sum = '0.00';
            foreach ($parts as $part) {
                $this->assertGreaterThanOrEqual(0, bccomp($part, '0.00', 2));
                $sum = bcadd($sum, $part, 2);
            }
            $this->assertSame($amount, $sum);
        }
        $this->assertSame(['0.01', '0.01', '0.00'], $schedule->installments('0.02', 3));
        $this->assertSame(['500.00', '500.00'], $schedule->installments('500.00', 2, true));
    }

    public function test_statement_dates_cross_year_and_honor_configured_offsets(): void
    {
        $schedule = new CardSchedule;
        $this->assertSame(['2027-01-10', '2027-01-20'], $schedule->dates('2026-12-11', 10, 20, 0, false));
        $this->assertSame(['2027-01-10', '2027-03-05'], $schedule->dates('2026-12-11', 10, 5, 2, false));
        $this->assertSame(['2026-12-10', '2027-01-05'], $schedule->dates('2026-12-09', 10, 5, 1, true));
    }

    public function test_installment_remainder_is_allocated_to_first_parts_and_total_is_exact(): void
    {
        $parts = (new CardSchedule)->installments('100.00', 3);
        $this->assertSame(['33.34', '33.33', '33.33'], $parts);
        $sum = '0.00';
        foreach ($parts as $part) {
            $sum = bcadd($sum, $part, 2);
        }$this->assertSame('100.00', $sum);
    }

    public function test_closing_day_and_short_months_follow_explicit_configuration(): void
    {
        $s = new CardSchedule;
        $this->assertSame(['2026-10-10', '2026-11-05'], $s->dates('2026-10-10', 10, 5, 1, false));
        $this->assertSame(['2026-11-10', '2026-12-05'], $s->dates('2026-10-10', 10, 5, 1, true));
        $this->assertSame(['2027-02-28', '2027-03-31'], $s->dates('2027-02-28', 31, 31, 1, false));
        $this->assertSame(['2027-03-31', '2027-04-30'], $s->dates('2027-02-28', 31, 31, 1, false, 1));
        $this->assertSame(['2028-02-29', '2028-03-31'], $s->dates('2028-02-29', 31, 31, 1, false));
    }
}
