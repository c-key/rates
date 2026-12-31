<?php

declare(strict_types=1);

namespace Rates\Tests;

use PHPUnit\Framework\TestCase;
use Rates\Domain\Day;
use Rates\Infrastructure\JsonRateStore;

abstract class StoreTestCase extends TestCase
{
    protected string $directory;
    protected JsonRateStore $store;

    protected function setUp(): void
    {
        // Mutation tests break paths on purpose, those files must not end up in the project.
        chdir(sys_get_temp_dir());
        $this->directory = sys_get_temp_dir() . '/rates-' . bin2hex(random_bytes(6));
        $this->store = new JsonRateStore($this->directory);
    }

    protected function tearDown(): void
    {
        if (!is_dir($this->directory)) {
            return;
        }
        $files = new \RecursiveIteratorIterator(
            new \RecursiveDirectoryIterator($this->directory, \FilesystemIterator::SKIP_DOTS),
            \RecursiveIteratorIterator::CHILD_FIRST,
        );
        /** @var \SplFileInfo $file */
        foreach ($files as $file) {
            $file->isDir() ? rmdir($file->getPathname()) : unlink($file->getPathname());
        }
        rmdir($this->directory);
    }

    /** @param array<string, string> $rates */
    protected function store(string $day, array $rates): void
    {
        $this->store->write(Day::parse($day), $rates);
    }
}
