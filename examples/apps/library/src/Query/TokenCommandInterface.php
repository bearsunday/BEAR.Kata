<?php

declare(strict_types=1);

namespace MyVendor\Library\Query;

use MyVendor\Library\Service\Timestamp;
use Ray\MediaQuery\Annotation\DbQuery;

interface TokenCommandInterface
{
    #[DbQuery('token_add')]
    public function add(string $tokenHash, int $memberId, Timestamp $expiresAt): void;

    #[DbQuery('token_delete')]
    public function delete(string $tokenHash): void;

    #[DbQuery('token_purge_expired')]
    public function purgeExpired(Timestamp $now): void;
}
