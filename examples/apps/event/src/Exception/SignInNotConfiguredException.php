<?php

declare(strict_types=1);

namespace MyVendor\Event\Exception;

use RuntimeException;

final class SignInNotConfiguredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Set EVENT_GOOGLE_CLIENT_ID, EVENT_GOOGLE_CLIENT_SECRET and EVENT_ALLOWED_ORIGIN');
    }
}
