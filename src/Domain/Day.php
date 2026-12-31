<?php

declare(strict_types=1);

namespace Rates\Domain;

/** A calendar day in UTC. ISO strings sort like the days they name. */
final readonly class Day
{
    private function __construct(public string $iso)
    {
    }

    public static function parse(string $iso): self
    {
        $parts = [];
        if (
            preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D', $iso, $parts) !== 1
            || !checkdate((int) $parts[2], (int) $parts[3], (int) $parts[1])
        ) {
            throw new InvalidQuery('Dates must be valid and use the format YYYY-MM-DD.');
        }
        // The day becomes part of a file path, therefore build it from the checked numbers.
        return new self(sprintf('%04d-%02d-%02d', (int) $parts[1], (int) $parts[2], (int) $parts[3]));
    }

    public static function today(): self
    {
        return new self(gmdate('Y-m-d'));
    }

    public function next(): self
    {
        return $this->move('+1 day');
    }

    public function previous(): self
    {
        return $this->move('-1 day');
    }

    public function isAfter(self $other): bool
    {
        return $this->iso > $other->iso;
    }

    private function move(string $step): self
    {
        return new self(new \DateTimeImmutable($this->iso, new \DateTimeZone('UTC'))->modify($step)->format('Y-m-d'));
    }
}
