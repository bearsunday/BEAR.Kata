<?php

declare(strict_types=1);

namespace MyVendor\Event\Exception;

use RuntimeException;

final class TokenKeyException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Set EVENT_TOKEN_KEY to a random string of at least 32 bytes');
    }
}
