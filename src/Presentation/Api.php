<?php

declare(strict_types=1);

namespace Rates\Presentation;

use Rates\Application\FindRates;
use Rates\Application\RequestLimit;
use Rates\Domain\Day;
use Rates\Domain\InvalidQuery;
use Rates\Domain\RateQuery;

final readonly class Api
{
    public function __construct(private FindRates $rates, private RequestLimit $limit)
    {
    }

    /** @param array<array-key, mixed> $parameters */
    public function handle(
        string $method,
        array $parameters,
        string $ifNoneMatch,
        Day $today,
        string $address,
        int $now,
    ): Response {
        $wait = $this->limit->secondsToWait($address, $now);
        if ($wait > 0) {
            return Response::json(429, ['error' => "Too many requests, wait $wait seconds."], ['Retry-After' => (string) $wait]);
        }
        if (!in_array($method, ['GET', 'HEAD'], true)) {
            return Response::json(405, ['error' => 'Use GET.'], ['Allow' => 'GET, HEAD']);
        }
        try {
            $query = RateQuery::parse(self::text($parameters, 'date'), self::text($parameters, 'symbols'), $today);
        } catch (InvalidQuery $error) {
            return Response::json(400, ['error' => $error->getMessage()]);
        }
        $data = $this->data($query, $today);
        $hash = hash('xxh128', json_encode($data, JSON_THROW_ON_ERROR));
        $caching = ['Cache-Control' => 'public, max-age=300', 'ETag' => "\"$hash\""];
        // Apache may add "-gzip" to the ETag, therefore look for the hash only.
        if (str_contains($ifNoneMatch, $hash)) {
            return new Response(304, $caching, '');
        }
        return Response::json(200, $data, $caching);
    }

    /** @return array<string, mixed> */
    private function data(RateQuery $query, Day $today): array
    {
        $found = $this->rates->find($query, $today);
        // Casts keep empty results a JSON object instead of a list.
        if ($query->isRange()) {
            return [
                'base' => 'EUR',
                'start_date' => $query->from->iso,
                'end_date' => $query->to->iso,
                'rates' => (object) array_map(static fn (array $rates): object => (object) $rates, $found),
            ];
        }
        return ['base' => 'EUR', 'date' => $query->from->iso, 'rates' => (object) (array_first($found) ?? [])];
    }

    /** @param array<array-key, mixed> $parameters */
    private static function text(array $parameters, string $name): string
    {
        $value = $parameters[$name] ?? '';
        return is_string($value) ? $value : throw new InvalidQuery("Use $name only once and without brackets.");
    }
}
