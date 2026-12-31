<?php

declare(strict_types=1);

use Rates\Application\UpdateRates;
use Rates\Infrastructure\EcbRateSource;
use Rates\Infrastructure\JsonRateStore;
use Rates\Presentation\Console;

if (PHP_SAPI !== 'cli') {
    exit(1);
}
require dirname(__DIR__) . '/src/autoload.php';

/** @var list<string> $argv */
try {
    $update = new UpdateRates(new EcbRateSource(), new JsonRateStore(dirname(__DIR__) . '/data'));
    echo new Console($update)->run(array_slice($argv, 1)), "\n";
} catch (InvalidArgumentException $error) {
    fwrite(STDERR, $error->getMessage() . "\n");
    exit(2);
} catch (RuntimeException $error) {
    fwrite(STDERR, 'Fehler: ' . $error->getMessage() . "\n");
    exit(1);
}
