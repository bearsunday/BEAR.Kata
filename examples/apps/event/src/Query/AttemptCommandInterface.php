<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use MyVendor\Event\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface AttemptCommandInterface
{
    #[DbQuery('attempt_add')]
    public function add(string $attemptId, string $throttleKey, Timestamp $expiresAt): void;

    #[DbQuery('attempt_delete')]
    public function delete(string $attemptId): void;
}
