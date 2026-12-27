<?php

declare(strict_types=1);

namespace MyVendor\Event\Query;

use MyVendor\Event\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface AttemptQueryInterface
{
    /** @return list<array{id: string}> The attempts of the key that still count */
    #[DbQuery('attempt_list')]
    public function list(string $throttleKey, Timestamp $now): array;

    /** @return list<array{id: string}> The oldest attempts, of any key, that no longer count: 20 at most */
    #[DbQuery('attempt_list_expired')]
    public function listExpired(Timestamp $now): array;
}
