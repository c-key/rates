<?php

declare(strict_types=1);

namespace Rates\Infrastructure;

use Rates\Application\Feed;
use Rates\Application\RateSource;

final class EcbRateSource implements RateSource
{
    private const string BASE = 'https://www.ecb.europa.eu/stats/eurofxref/';
    private const int TIMEOUT_SECONDS = 30;
    /** The complete history has about 8 MB. */
    private const int MAX_BYTES = 32 * 1024 * 1024;

    public function fetch(Feed $feed): array
    {
        $url = self::BASE . match ($feed) {
            Feed::Current => 'eurofxref-daily.xml',
            Feed::Recent => 'eurofxref-hist-90d.xml',
            Feed::History => 'eurofxref-hist.xml',
        };
        $context = stream_context_create(['http' => ['timeout' => self::TIMEOUT_SECONDS, 'follow_location' => 0]]);
        $xml = @file_get_contents($url, false, $context, 0, self::MAX_BYTES);
        if ($xml === false) {
            throw new \RuntimeException("Cannot load $url.");
        }
        return EcbXml::parse($xml);
    }
}
