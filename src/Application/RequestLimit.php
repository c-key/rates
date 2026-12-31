<?php

declare(strict_types=1);

namespace Rates\Application;

interface RequestLimit
{
    /**
     * Counts one request.
     *
     * @return int seconds until the caller may ask again, 0 when the request is allowed
     */
    public function secondsToWait(string $address, int $now): int;
}
