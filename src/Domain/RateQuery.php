<?php

declare(strict_types=1);

namespace Rates\Domain;

final readonly class RateQuery
{
    /** @param list<string> $symbols empty means all currencies */
    private function __construct(public Day $from, public Day $to, public array $symbols)
    {
    }

    /**
     * An empty date means today. A start without an end reaches up to today.
     * Any two characters may separate start and end, as in "2026-01-01..2026-01-31".
     */
    public static function parse(string $date, string $symbols, Day $today): self
    {
        $from = $to = $today;
        $date = trim($date);
        if ($date !== '') {
            $parts = [];
            if (preg_match('/^(\d{4}-\d{2}-\d{2})(?:..)?(\d{4}-\d{2}-\d{2})?$/D', $date, $parts) !== 1) {
                throw new InvalidQuery('Use date=YYYY-MM-DD or date=YYYY-MM-DD..YYYY-MM-DD.');
            }
            $from = Day::parse($parts[1]);
            $to = isset($parts[2]) ? Day::parse($parts[2]) : $today;
        }
        if ($from->isAfter($to)) {
            throw new InvalidQuery('The start date must not be after the end date.');
        }
        $list = array_map(static fn (string $symbol): string => strtoupper(trim($symbol)), explode(',', $symbols));
        return new self($from, $to, array_values(array_filter($list, static fn (string $symbol): bool => $symbol !== '')));
    }

    public function isRange(): bool
    {
        return $this->from->iso !== $this->to->iso;
    }
}
