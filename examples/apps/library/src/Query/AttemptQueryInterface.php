<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface AttemptQueryInterface
{
    /** @return list<array{id: string}> */
    #[DbQuery('attempt_list')]
    public function list(string $throttleKey, Timestamp $now): array;
}
