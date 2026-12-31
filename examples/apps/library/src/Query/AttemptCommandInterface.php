<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface AttemptCommandInterface
{
    #[DbQuery('attempt_add')]
    public function add(string $attemptId, string $throttleKey, Timestamp $expiresAt): void;

    #[DbQuery('attempt_delete')]
    public function delete(string $attemptId): void;

    #[DbQuery('attempt_delete_by_throttle_key')]
    public function deleteByThrottleKey(string $throttleKey): void;

    #[DbQuery('attempt_purge_expired')]
    public function purgeExpired(Timestamp $now): void;
}
