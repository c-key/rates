<?php

declare(strict_types=1);

namespace Rates\Tests;

use Rates\Application\FindRates;
use Rates\Domain\Day;
use Rates\Infrastructure\FileRequestLimit;
use Rates\Presentation\Api;

final class RequestLimitTest extends StoreTestCase
{
    /** Ten seconds after a full minute. */
    private const int NOW = 1_800_000_010;

    public function testRefusesOnlyTheCallerAboveTheLimit(): void
    {
        $limit = $this->limit();
        self::assertSame(0, $limit->secondsToWait('192.0.2.1', self::NOW));
        self::assertSame(0, $limit->secondsToWait('192.0.2.1', self::NOW + 1));
        self::assertSame(48, $limit->secondsToWait('192.0.2.1', self::NOW + 2));
        self::assertSame(1, $limit->secondsToWait('192.0.2.1', self::NOW + 49));
        self::assertSame(0, $limit->secondsToWait('192.0.2.2', self::NOW + 49));
        self::assertSame(0, $limit->secondsToWait('192.0.2.1', self::NOW + 50));
    }

    public function testCountsAnIpv6NetworkAsOneCaller(): void
    {
        $limit = $this->limit();
        $limit->secondsToWait('2001:db8:0:1::1', self::NOW);
        $limit->secondsToWait('2001:db8:0:1:ffff::2', self::NOW);
        self::assertSame(50, $limit->secondsToWait('2001:db8:0:1::3', self::NOW));
        self::assertSame(0, $limit->secondsToWait('2001:db8:0:2::1', self::NOW));
    }

    public function testStoresNoAddressAndDeletesOldMinutes(): void
    {
        $limit = $this->limit();
        $limit->secondsToWait('192.0.2.1', self::NOW);
        $first = $this->names();
        self::assertCount(2, $first);
        self::assertStringNotContainsString('192.0.2.1', implode($first));
        self::assertStringNotContainsString(hash('sha256', (string) inet_pton('192.0.2.1')), implode($first));

        $limit->secondsToWait('192.0.2.1', self::NOW + 60);
        self::assertCount(4, $this->names());
        self::assertCount(4, array_unique(array_map(
            static fn (string $file): string => basename($file) === 'key' ? $file : basename($file),
            $this->names(),
        )));
        $limit->secondsToWait('192.0.2.1', self::NOW + 120);
        self::assertCount(4, $this->names());
        self::assertSame([], array_intersect($first, $this->names()));
        self::assertCount(2, (array) glob($this->directory . '/limits/*'));
    }

    public function testStillAnswersWhenTheDirectoryIsNotWritable(): void
    {
        $this->store('2026-01-05', ['USD' => '1.20']);
        $log = (string) tempnam(sys_get_temp_dir(), 'rates');
        $previous = (string) ini_set('error_log', $log);
        try {
            $limit = new FileRequestLimit($this->directory . '/2026/01/05.json', 0);
            self::assertSame(0, $limit->secondsToWait('192.0.2.1', self::NOW));
            self::assertStringContainsString('limit is off', (string) file_get_contents($log));
        } finally {
            ini_set('error_log', $previous);
            unlink($log);
        }
    }

    public function testAnswers429(): void
    {
        $api = new Api(new FindRates($this->store), $this->limit());
        $today = Day::parse('2026-01-07');
        foreach ([200, 200, 429] as $status) {
            $response = $api->handle('GET', [], '', $today, '192.0.2.1', self::NOW);
            self::assertSame($status, $response->status);
        }
        self::assertSame('50', $response->headers['Retry-After']);
        self::assertSame('no-store', $response->headers['Cache-Control']);
        self::assertStringStartsWith('{"error":"', $response->body);
    }

    private function limit(): FileRequestLimit
    {
        return new FileRequestLimit($this->directory . '/limits', 2);
    }

    /** @return list<string> */
    private function names(): array
    {
        return glob($this->directory . '/limits/*/*') ?: [];
    }
}
