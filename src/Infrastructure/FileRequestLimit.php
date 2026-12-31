<?php

declare(strict_types=1);

namespace Rates\Infrastructure;

use Rates\Application\RequestLimit;

/**
 * One directory per minute with one file per caller, whose size is the number of requests.
 *
 * File names are keyed hashes. The random key is deleted together with its minute, so stored names
 * cannot be traced back to an address afterwards.
 */
final readonly class FileRequestLimit implements RequestLimit
{
    private const int WINDOW = 60;

    public function __construct(private string $directory, private int $limit)
    {
    }

    public function secondsToWait(string $address, int $now): int
    {
        $window = intdiv($now, self::WINDOW);
        $key = $this->key($window);
        if ($key === null) {
            // Rates are public, therefore a full or read-only disk must not stop the answers.
            error_log('Rates: The request limit is off, its directory is not writable.');
            return 0;
        }
        $file = "$this->directory/$window/" . hash_hmac('sha256', self::network($address), $key);
        clearstatcache(true, $file);
        if (is_file($file) && filesize($file) >= $this->limit) {
            return self::WINDOW - $now % self::WINDOW;
        }
        @file_put_contents($file, '.', FILE_APPEND);
        return 0;
    }

    /** One IPv6 connection usually owns a whole /64 network, therefore it counts as one caller. */
    private static function network(string $address): string
    {
        $bytes = (string) @inet_pton($address);
        return strlen($bytes) === 16 ? substr($bytes, 0, 8) : $bytes;
    }

    private function key(int $window): ?string
    {
        $file = "$this->directory/$window/key";
        if (!is_file($file)) {
            $this->start($window);
        }
        $key = @file_get_contents($file);
        return $key === false || $key === '' ? null : $key;
    }

    private function start(int $window): void
    {
        // Rename a complete directory, so that simultaneous first requests agree on one key.
        $temporary = "$this->directory/$window." . bin2hex(random_bytes(4));
        if (!@mkdir($temporary, 0700, true)) {
            return;
        }
        @file_put_contents("$temporary/key", random_bytes(32));
        if (!@rename($temporary, "$this->directory/$window")) {
            self::remove($temporary);
            return;
        }
        // Keep the minute before, a slow request may still use it.
        foreach (scandir($this->directory) ?: [] as $name) {
            if ((int) $name > 0 && (int) $name < $window - 1) {
                self::remove("$this->directory/$name");
            }
        }
    }

    private static function remove(string $directory): void
    {
        foreach (@scandir($directory) ?: [] as $name) {
            if ($name !== '.' && $name !== '..') {
                @unlink("$directory/$name");
            }
        }
        @rmdir($directory);
    }
}
