<?php

namespace Tests\Unit;

use App\Services\FineCalculator;
use Carbon\CarbonImmutable;
use PHPUnit\Framework\TestCase;

class FineCalculatorTest extends TestCase
{
    private function calculator(): FineCalculator
    {
        return new FineCalculator(1000, 'Asia/Tashkent');
    }

    private function due(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-13');
    }

    /** T18: muddatdan oldin va muddat kuni qaytarilsa jarima 0 (BR-3). */
    public function test_t18_br3_no_fine_before_or_on_due_date(): void
    {
        $calc = $this->calculator();

        $this->assertSame(0, $calc->overdueDays($this->due(), CarbonImmutable::parse('2026-12-10 14:00', 'Asia/Tashkent')));
        $this->assertSame(0, $calc->overdueDays($this->due(), CarbonImmutable::parse('2026-12-13 23:59', 'Asia/Tashkent')));
        $this->assertSame(0, $calc->amount(0));
    }

    /** T19: 1, 7, 30 kun kechikish: kun x stavka (BR-3). */
    public function test_t19_br3_fine_is_days_times_rate(): void
    {
        $calc = $this->calculator();

        foreach ([['2026-12-14 10:00', 1, 1000], ['2026-12-20 10:00', 7, 7000], ['2027-01-12 09:00', 30, 30000]] as [$returnedAt, $days, $amount]) {
            $returned = CarbonImmutable::parse($returnedAt, 'Asia/Tashkent');

            $this->assertSame($days, $calc->overdueDays($this->due(), $returned));
            $this->assertSame($amount, $calc->amount($days));
        }
    }

    /** T20: Toshkent yarim tuni chegarasi (UTC'da boshqa sana): 1 kun (BR-3). */
    public function test_t20_br3_tashkent_midnight_boundary_counts_as_one_day(): void
    {
        $calc = $this->calculator();

        // 2026-12-14 00:30 Toshkent = 2026-12-13 19:30 UTC: UTC sanasi olinsa jarima 0 chiqadi (xato).
        $returned = CarbonImmutable::parse('2026-12-14 00:30', 'Asia/Tashkent');
        $this->assertSame('2026-12-13', $returned->utc()->format('Y-m-d'));

        $this->assertSame(1, $calc->overdueDays($this->due(), $returned));
        $this->assertSame(1000, $calc->amount(1));
        $this->assertSame(0, $calc->overdueDays($this->due(), CarbonImmutable::parse('2026-12-13 23:59', 'Asia/Tashkent')));
    }
}
