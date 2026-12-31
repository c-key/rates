<?php

declare(strict_types=1);

namespace Rates\Tests;

use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Rates\Infrastructure\EcbXml;

final class EcbXmlTest extends TestCase
{
    public function testReadsAllDays(): void
    {
        $xml = self::feed(
            "<Cube time='2026-01-05'><Cube currency='USD' rate='1.0585'/><Cube currency='JPY' rate='172'/></Cube>"
            . '<Cube time="2026-01-02"><Cube currency="USD" rate="1.0590"/></Cube>',
        );
        self::assertSame(
            ['2026-01-05' => ['USD' => '1.0585', 'JPY' => '172'], '2026-01-02' => ['USD' => '1.0590']],
            EcbXml::parse($xml),
        );
    }

    #[DataProvider('unusable')]
    public function testRejectsUnusableFeeds(string $xml, string $message): void
    {
        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage($message);
        EcbXml::parse($xml);
    }

    /** @return iterable<string, array{string, string}> */
    public static function unusable(): iterable
    {
        $valid = "<Cube time='2026-01-05'><Cube currency='USD' rate='1.0585'/></Cube>";
        yield 'empty' => ['', 'no rates'];
        yield 'error page' => ['<html lang="en"><body>Maintenance</body></html>', 'no rates'];
        yield 'day without rates' => [self::feed("$valid<Cube time='2026-01-02'/>"), 'no rates'];
        yield 'cut off' => [substr(self::feed($valid), 0, -20), 'not valid XML'];
        yield 'path as date' => [self::feed("<Cube time='../../x'><Cube currency='USD' rate='1'/></Cube>"), 'invalid date'];
        yield 'currency' => [self::feed("<Cube time='2026-01-05'><Cube currency='usd' rate='1'/></Cube>"), 'invalid currency'];
        foreach (['XUSD', 'USDX', 'USD&#10;'] as $currency) {
            yield "currency $currency" => [
                self::feed("<Cube time='2026-01-05'><Cube currency='$currency' rate='1'/></Cube>"),
                'invalid currency',
            ];
        }
        foreach (['-1', '1,5', '1e3', '1&#10;'] as $rate) {
            yield "rate $rate" => [
                self::feed("<Cube time='2026-01-05'><Cube currency='USD' rate='$rate'/></Cube>"),
                'invalid rate',
            ];
        }
        yield 'text as rate' => [self::feed("<Cube time='2026-01-05'><Cube currency='USD' rate='N/A'/></Cube>"), 'invalid rate'];
        yield 'zero' => [self::feed("<Cube time='2026-01-05'><Cube currency='USD' rate='0.0'/></Cube>"), 'invalid rate'];
        yield 'missing rate' => [self::feed("<Cube time='2026-01-05'><Cube currency='USD'/></Cube>"), 'invalid rate'];
    }

    private static function feed(string $days): string
    {
        return '<?xml version="1.0" encoding="UTF-8"?>'
            . '<gesmes:Envelope xmlns:gesmes="http://www.gesmes.org/xml/2002-08-01"'
            . ' xmlns="http://www.ecb.int/vocabulary/2002-08-01/eurofxref">'
            . "<gesmes:subject>Reference rates</gesmes:subject><Cube>$days</Cube></gesmes:Envelope>";
    }
}
