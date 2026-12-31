<?php

declare(strict_types=1);

namespace Rates\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Rates\Application\Feed;
use Rates\Application\UpdateRates;
use Rates\Domain\Day;
use Rates\Presentation\Console;

final class ConsoleTest extends StoreTestCase
{
    public function testWritesOnlyChangedDays(): void
    {
        $this->store('2026-01-02', ['USD' => '1.10']);
        $this->store('2026-01-05', ['USD' => '1.19']);
        $source = new MemoryRateSource([
            '2026-01-06' => ['USD' => '1.30'],
            '2026-01-05' => ['USD' => '1.20'],
            '2026-01-02' => ['USD' => '1.10'],
        ]);
        $console = new Console(new UpdateRates($source, $this->store));

        self::assertSame('3 Tage gelesen, 2 neu oder geändert.', $console->run(['update']));
        self::assertSame(Feed::Recent, $source->fetched);
        self::assertSame(['USD' => '1.20'], $this->store->read(Day::parse('2026-01-05')));
        self::assertSame(['USD' => '1.30'], $this->store->read(Day::parse('2026-01-06')));
        self::assertSame([], glob($this->directory . '/2026/01/*.tmp'));

        self::assertSame('3 Tage gelesen, 0 neu oder geändert.', $console->run(['update', 'history']));
        self::assertSame(Feed::History, $source->fetched);
    }

    public function testReportsAnUnusableDirectory(): void
    {
        file_put_contents($this->directory, '');
        try {
            $this->expectException(\RuntimeException::class);
            $this->store('2026-01-05', ['USD' => '1.20']);
        } finally {
            unlink($this->directory);
        }
    }

    /** @param list<string> $arguments */
    #[DataProvider('wrongCalls')]
    public function testExplainsWrongCalls(array $arguments): void
    {
        $this->expectExceptionMessage(Console::USAGE);
        new Console(new UpdateRates(new MemoryRateSource([]), $this->store))->run($arguments);
    }

    /** @return iterable<array{list<string>}> */
    public static function wrongCalls(): iterable
    {
        yield [[]];
        yield [['delete']];
        yield [['update', '30']];
        yield [['update', '90', 'x']];
    }
}
