<?php

declare(strict_types=1);

namespace Rates\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use Rates\Application\FindRates;
use Rates\Domain\Day;
use Rates\Infrastructure\FileRequestLimit;
use Rates\Presentation\Api;
use Rates\Presentation\Response;

final class ApiTest extends StoreTestCase
{
    /** A Wednesday. */
    private const string TODAY = '2026-01-07';

    protected function setUp(): void
    {
        parent::setUp();
        $this->store('1999-01-04', ['USD' => '1.1789']);
        $this->store('2026-01-02', ['USD' => '1.10', 'CHF' => '0.92']);
        $this->store('2026-01-05', ['USD' => '1.20', 'CHF' => '0.93']);
        $this->store('2026-01-06', ['USD' => '1.30', 'CHF' => '0.94']);
    }

    /** @param array<string, mixed> $parameters */
    #[DataProvider('answers')]
    public function testAnswers(array $parameters, string $expected): void
    {
        $response = $this->get($parameters);
        self::assertSame(200, $response->status);
        self::assertSame($expected, $response->body);
    }

    /** @return iterable<string, array{array<string, mixed>, string}> */
    public static function answers(): iterable
    {
        yield 'today without rates yet uses the day before' => [
            [],
            '{"base":"EUR","date":"2026-01-07","rates":{"USD":"1.30","CHF":"0.94"}}',
        ];
        yield 'start without end reaches up to today' => [
            ['date' => '2026-01-05', 'symbols' => 'USD'],
            '{"base":"EUR","start_date":"2026-01-05","end_date":"2026-01-07","rates":{"2026-01-05":{"USD":"1.20"},"2026-01-06":{"USD":"1.30"}}}',
        ];
        yield 'one day' => [
            ['date' => ' 2026-01-05..2026-01-05 ', 'symbols' => ' usd , XXX,'],
            '{"base":"EUR","date":"2026-01-05","rates":{"USD":"1.20"}}',
        ];
        yield 'range starting on a Sunday begins with Friday' => [
            ['date' => '2026-01-04..2026-01-05', 'symbols' => 'CHF'],
            '{"base":"EUR","start_date":"2026-01-04","end_date":"2026-01-05","rates":{"2026-01-02":{"CHF":"0.92"},"2026-01-05":{"CHF":"0.93"}}}',
        ];
        yield 'unknown currency' => [['symbols' => 'XXX'], '{"base":"EUR","date":"2026-01-07","rates":{}}'];
        yield 'unknown currency on several days' => [
            ['date' => '2026-01-05..2026-01-06', 'symbols' => 'XXX'],
            '{"base":"EUR","start_date":"2026-01-05","end_date":"2026-01-06","rates":{"2026-01-05":{},"2026-01-06":{}}}',
        ];
        yield 'before the euro' => [
            ['date' => '1998-01-01..1998-12-31'],
            '{"base":"EUR","start_date":"1998-01-01","end_date":"1998-12-31","rates":{}}',
        ];
        yield 'range across the first day' => [
            ['date' => '0001-01-01..1999-01-05'],
            '{"base":"EUR","start_date":"0001-01-01","end_date":"1999-01-05","rates":{"1999-01-04":{"USD":"1.1789"}}}',
        ];
        yield 'future' => [
            ['date' => '9999-12-30..9999-12-31', 'symbols' => 'USD'],
            '{"base":"EUR","start_date":"9999-12-30","end_date":"9999-12-31","rates":{"2026-01-06":{"USD":"1.30"}}}',
        ];
    }

    /** @param array<string, mixed> $parameters */
    #[DataProvider('invalidParameters')]
    public function testRejectsInvalidParameters(array $parameters): void
    {
        $response = $this->get($parameters);
        self::assertSame(400, $response->status);
        self::assertStringStartsWith('{"error":"', $response->body);
        self::assertSame('no-store', $response->headers['Cache-Control']);
    }

    /** @return iterable<array{array<string, mixed>}> */
    public static function invalidParameters(): iterable
    {
        yield [['date' => 'yesterday']];
        yield [['date' => '2026-02-30']];
        yield [['date' => '2026-01-01..2026-13-01']];
        yield [['date' => 'x2026-01-01..2026-01-02']];
        yield [['date' => '2026-01-01..2026-01-02x']];
        yield [['date' => '2026-01-06..2026-01-05']];
        yield [['date' => ['2026-01-01']]];
        yield [['symbols' => ['USD']]];
    }

    public function testSkipsUnreadableFiles(): void
    {
        file_put_contents($this->directory . '/2026/01/06.json', '{"USD":');
        $log = (string) tempnam(sys_get_temp_dir(), 'rates');
        $previous = (string) ini_set('error_log', $log);
        try {
            self::assertStringContainsString('"USD":"1.20"', $this->get([])->body);
            self::assertStringContainsString('2026-01-06', (string) file_get_contents($log));
        } finally {
            ini_set('error_log', $previous);
            unlink($log);
        }
    }

    public function testAnswersWithoutAnyRates(): void
    {
        $this->tearDown();
        self::assertSame('{"base":"EUR","date":"2026-01-07","rates":{}}', $this->get([])->body);
    }

    public function testUnchangedRatesNeedNoBody(): void
    {
        $etag = $this->get([])->headers['ETag'];
        $unchanged = $this->get([], str_replace('"', '', "W/\"$etag-gzip\""));
        self::assertSame([304, ''], [$unchanged->status, $unchanged->body]);
        self::assertSame($etag, $unchanged->headers['ETag']);
        self::assertSame(200, $this->get(['symbols' => 'USD'], $etag)->status);
    }

    public function testOnlyReads(): void
    {
        $response = $this->api()->handle('POST', [], '', Day::parse(self::TODAY), '192.0.2.1', 0);
        self::assertSame(405, $response->status);
        self::assertSame('GET, HEAD', $response->headers['Allow']);
        self::assertSame(200, $this->api()->handle('HEAD', [], '', Day::parse(self::TODAY), '192.0.2.1', 0)->status);
    }

    public function testSendsSecurityHeaders(): void
    {
        $headers = $this->get([])->headers;
        self::assertSame('application/json; charset=utf-8', $headers['Content-Type']);
        self::assertSame('nosniff', $headers['X-Content-Type-Options']);
        self::assertSame("default-src 'none'; frame-ancestors 'none'", $headers['Content-Security-Policy']);
        self::assertSame('no-referrer', $headers['Referrer-Policy']);
        self::assertSame('public, max-age=300', $headers['Cache-Control']);
    }

    /** @param array<string, mixed> $parameters */
    private function get(array $parameters, string $ifNoneMatch = ''): Response
    {
        return $this->api()->handle('GET', $parameters, $ifNoneMatch, Day::parse(self::TODAY), '192.0.2.1', 0);
    }

    private function api(): Api
    {
        return new Api(new FindRates($this->store), new FileRequestLimit($this->directory . '/limits', 60));
    }
}
