<?php

declare(strict_types=1);

use Rates\Application\FindRates;
use Rates\Domain\Day;
use Rates\Infrastructure\FileRequestLimit;
use Rates\Infrastructure\JsonRateStore;
use Rates\Presentation\Api;
use Rates\Presentation\Response;

ini_set('display_errors', '0');
require dirname(__DIR__) . '/src/autoload.php';

$method = is_string($_SERVER['REQUEST_METHOD'] ?? null) ? $_SERVER['REQUEST_METHOD'] : 'GET';
$ifNoneMatch = is_string($_SERVER['HTTP_IF_NONE_MATCH'] ?? null) ? $_SERVER['HTTP_IF_NONE_MATCH'] : '';
$address = is_string($_SERVER['REMOTE_ADDR'] ?? null) ? $_SERVER['REMOTE_ADDR'] : '';
$data = dirname(__DIR__) . '/data';
try {
    $limit = new FileRequestLimit("$data/limits", limit: 60);
    $api = new Api(new FindRates(new JsonRateStore($data)), $limit);
    $response = $api->handle($method, $_GET, $ifNoneMatch, Day::today(), $address, time());
} catch (Throwable $error) {
    error_log('Rates: ' . $error->getMessage());
    $response = Response::json(500, ['error' => 'Internal error.']);
}

http_response_code($response->status);
header_remove('X-Powered-By');
foreach ($response->headers as $name => $value) {
    header("$name: $value");
}
if ($method !== 'HEAD') {
    /** @psalm-suppress TaintedHtml, TaintedTextWithQuotes The body is JSON and is sent as such with nosniff. */
    echo $response->body;
}
