<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use MyVendor\Event\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;
use Ray\MediaQuery\Result\AffectedRows;

interface AttemptCommandInterface
{
    /** Counts and records in one statement: affects no row when the key already has $limit attempts that count. */
    #[DbQuery('attempt_add')]
    public function add(string $attemptId, string $throttleKey, Timestamp $now, Timestamp $expiresAt, int $limit): AffectedRows;

    /** Forgets the attempts that no longer count, of every key. */
    #[DbQuery('attempt_purge')]
    public function purge(Timestamp $now): void;
}
