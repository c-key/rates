<?php

declare(strict_types=1);

namespace Rates\Infrastructure;

use Rates\Domain\Day;
use Rates\Domain\InvalidQuery;

final class EcbXml
{
    /**
     * Rejects the whole document if one value is not as expected, so that no wrong rate is stored.
     *
     * @return array<string, array<string, string>> rate by currency, by ISO day
     */
    public static function parse(string $xml): array
    {
        $previous = libxml_use_internal_errors(true);
        libxml_clear_errors();
        try {
            $days = $xml === '' ? [] : self::read(\XMLReader::fromString($xml, null, LIBXML_NONET));
            if (libxml_get_last_error() !== false) {
                throw new \RuntimeException('The ECB feed is not valid XML.');
            }
        } catch (InvalidQuery) {
            throw new \RuntimeException('The ECB feed contains an invalid date.');
        } finally {
            libxml_clear_errors();
            libxml_use_internal_errors($previous);
        }
        if ($days === [] || in_array([], $days, true)) {
            throw new \RuntimeException('The ECB feed contains no rates.');
        }
        return $days;
    }

    /** @return array<string, array<string, string>> */
    private static function read(\XMLReader $reader): array
    {
        $days = [];
        $day = null;
        while ($reader->read()) {
            if ($reader->nodeType !== \XMLReader::ELEMENT || $reader->localName !== 'Cube') {
                continue;
            }
            $time = $reader->getAttribute('time');
            if ($time !== null) {
                $day = Day::parse($time)->iso;
                $days[$day] = [];
            }
            $currency = $reader->getAttribute('currency');
            if ($currency !== null && $day !== null) {
                $days[$day][self::currency($currency)] = self::rate((string) $reader->getAttribute('rate'));
            }
        }
        return $days;
    }

    private static function currency(string $value): string
    {
        return preg_match('/^[A-Z]{3}$/D', $value) === 1
            ? $value
            : throw new \RuntimeException('The ECB feed contains an invalid currency.');
    }

    private static function rate(string $value): string
    {
        return preg_match('/^\d+(\.\d+)?$/D', $value) === 1 && (float) $value > 0
            ? $value
            : throw new \RuntimeException('The ECB feed contains an invalid rate.');
    }
}
