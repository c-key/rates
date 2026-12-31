<?php

declare(strict_types=1);

namespace Rates\Application;

interface RateSource
{
    /**
     * @return array<string, array<string, string>> rate by currency, by ISO day
     * @throws \RuntimeException when the feed is unreachable or not usable as a whole
     */
    public function fetch(Feed $feed): array;
}
