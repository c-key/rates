<?php

declare(strict_types=1);

namespace Rates\Infrastructure;

use Rates\Application\RateStore;
use Rates\Domain\Day;

/** One file per day, for example 2026/12/31.json. */
final readonly class JsonRateStore implements RateStore
{
    public function __construct(private string $directory)
    {
    }

    public function read(Day $day): ?array
    {
        $file = $this->file($day);
        if (!is_file($file)) {
            return null;
        }
        $rates = json_decode((string) file_get_contents($file), true);
        if (!is_array($rates)) {
            error_log("Rates: $day->iso is not readable, run the update for this day again.");
            return null;
        }
        /** @var array<string, string> $rates */
        return $rates;
    }

    public function write(Day $day, array $rates): bool
    {
        $file = $this->file($day);
        $json = json_encode($rates, JSON_PRETTY_PRINT | JSON_THROW_ON_ERROR);
        if (is_file($file) && file_get_contents($file) === $json) {
            return false;
        }
        $directory = dirname($file);
        if (!is_dir($directory) && !@mkdir($directory, 0755, true) && !is_dir($directory)) {
            throw new \RuntimeException("Cannot create the directory $directory.");
        }
        // Requests must never see a half-written file, therefore write aside and rename.
        $temporary = $file . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($temporary, $json) !== strlen($json) || !@rename($temporary, $file)) {
            @unlink($temporary);
            throw new \RuntimeException("Cannot write $file.");
        }
        return true;
    }

    private function file(Day $day): string
    {
        return $this->directory . '/' . str_replace('-', '/', $day->iso) . '.json';
    }
}
