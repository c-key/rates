<?php

declare(strict_types=1);

namespace Rates\Tests;

use PHPUnit\Framework\Attributes\TestWith;
use PHPUnit\Framework\TestCase;
use Rates\Domain\Day;
use Rates\Domain\InvalidQuery;

final class DayTest extends TestCase
{
    public function testMovesAcrossMonthsAndYears(): void
    {
        self::assertSame('2027-01-01', Day::parse('2026-12-31')->next()->iso);
        self::assertSame('2028-02-29', Day::parse('2028-03-01')->previous()->iso);
    }

    public function testComparesDays(): void
    {
        self::assertTrue(Day::parse('2026-10-01')->isAfter(Day::parse('2026-09-30')));
        self::assertFalse(Day::parse('2026-10-01')->isAfter(Day::parse('2026-10-01')));
    }

    #[TestWith(['2026-02-29'])]
    #[TestWith(["2026-01-05\n"])]
    #[TestWith(['x2026-01-05'])]
    #[TestWith(['2026-01-05/../x'])]
    #[TestWith(['2026-1-5'])]
    public function testRejectsOtherText(string $text): void
    {
        $this->expectException(InvalidQuery::class);
        Day::parse($text);
    }
}
