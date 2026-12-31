<?php

declare(strict_types=1);

namespace Rates\Application;

use Rates\Domain\Day;

interface RateStore
{
    /** @return array<string, string>|null rate by currency, null when the day has no usable rates */
    public function read(Day $day): ?array;

    /**
     * @param array<string, string> $rates
     * @return bool whether the stored rates changed
     */
    public function write(Day $day, array $rates): bool;
}
