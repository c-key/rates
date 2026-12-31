<?php

declare(strict_types=1);

namespace Rates\Presentation;

use Rates\Application\Feed;
use Rates\Application\UpdateRates;

final readonly class Console
{
    public const string USAGE = "Aufruf: php bin/console.php update [90|current|history]\n"
        . "  90       Kurse der letzten 90 Tage, Standard für den Cronjob\n"
        . "  current  nur der letzte Bankarbeitstag\n"
        . '  history  alle Kurse seit 1999';

    public function __construct(private UpdateRates $rates)
    {
    }

    /** @param list<string> $arguments */
    public function run(array $arguments): string
    {
        $feed = Feed::tryFrom($arguments[1] ?? Feed::Recent->value);
        if (($arguments[0] ?? '') !== 'update' || $feed === null || count($arguments) > 2) {
            throw new \InvalidArgumentException(self::USAGE);
        }
        $result = $this->rates->update($feed);
        return "{$result['days']} Tage gelesen, {$result['changed']} neu oder geändert.";
    }
}
