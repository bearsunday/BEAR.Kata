<?php

declare(strict_types=1);

/**
 * One person of ConcurrentCounterTest: gets ready, waits for a line on STDIN, works and prints the status code.
 *
 * Usage: php operate.php <dsn> lend|return|reserve <book id or loan id> <member id>
 */

use BEAR\Resource\ResourceInterface;
use MyVendor\Library\Injector;
use MyVendor\Library\Story\ActorModule;
use MyVendor\Library\Story\PersistedModule;

require dirname(__DIR__, 2) . '/vendor/autoload.php';

[, $dsn, $operation, $target, $memberId] = $_SERVER['argv'];
$module = new PersistedModule($dsn);
$module->override(new ActorModule($operation === 'reserve' ? (int) $memberId : 9001));
$resource = Injector::getOverrideInstance('hal-api-app', $module)->getInstance(ResourceInterface::class);
echo "ready\n";
fgets(STDIN);
$ro = match ($operation) {
    'lend' => $resource->put('app://self/book-lend', ['bookId' => (int) $target, 'memberId' => (int) $memberId]),
    'return' => $resource->put('app://self/loan-return', ['loanId' => $target]),
    default => $resource->put('app://self/book-reserve', ['bookId' => (int) $target]),
};
echo $ro->code;
