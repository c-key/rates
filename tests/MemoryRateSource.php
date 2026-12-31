<?php

declare(strict_types=1);

namespace Rates\Tests;

use Rates\Application\Feed;
use Rates\Application\RateSource;

final class MemoryRateSource implements RateSource
{
    public ?Feed $fetched = null;

    /** @param array<string, array<string, string>> $days */
    public function __construct(private readonly array $days)
    {
    }

    public function fetch(Feed $feed): array
    {
        $this->fetched = $feed;
        return $this->days;
    }
}
