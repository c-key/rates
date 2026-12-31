<?php

declare(strict_types=1);

namespace Rates\Application;

use Rates\Domain\Day;
use Rates\Domain\RateQuery;

final readonly class FindRates
{
    /** The ECB published the first euro reference rates on this day. */
    private const string FIRST = '1999-01-04';

    public function __construct(private RateStore $store)
    {
    }

    /**
     * There are no rates on weekends and holidays. If the first day has none, the last earlier rates take its place.
     *
     * @return array<string, array<string, string>> rate by currency, by ISO day
     */
    public function find(RateQuery $query, Day $today): array
    {
        // Both limits keep the loops short for dates such as 0001-01-01 or 9999-12-31.
        $first = Day::parse(self::FIRST);
        $end = $query->to->isAfter($today) ? $today : $query->to;
        if ($first->isAfter($end)) {
            return [];
        }
        $start = $query->from->isAfter($end) ? $end : $query->from;
        $start = $first->isAfter($start) ? $first : $start;

        $found = [];
        for ($day = $start; !$first->isAfter($day); $day = $day->previous()) {
            $rates = $this->store->read($day);
            if ($rates !== null) {
                $found[$day->iso] = $this->select($rates, $query);
                break;
            }
        }
        for ($day = $start->next(); !$day->isAfter($end); $day = $day->next()) {
            $rates = $this->store->read($day);
            if ($rates !== null) {
                $found[$day->iso] = $this->select($rates, $query);
            }
        }
        return $found;
    }

    /**
     * @param array<string, string> $rates
     * @return array<string, string>
     */
    private function select(array $rates, RateQuery $query): array
    {
        return $query->symbols === [] ? $rates : array_intersect_key($rates, array_flip($query->symbols));
    }
}
