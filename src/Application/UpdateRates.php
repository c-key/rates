<?php

declare(strict_types=1);

namespace Rates\Application;

use Rates\Domain\Day;

final readonly class UpdateRates
{
    public function __construct(private RateSource $source, private RateStore $store)
    {
    }

    /** @return array{days: int, changed: int} */
    public function update(Feed $feed): array
    {
        $days = $this->source->fetch($feed);
        $changed = 0;
        foreach ($days as $iso => $rates) {
            $changed += $this->store->write(Day::parse($iso), $rates) ? 1 : 0;
        }
        return ['days' => count($days), 'changed' => $changed];
    }
}
