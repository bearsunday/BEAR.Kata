<?php

declare(strict_types=1);

namespace MyVendor\Approval\Exception;

use RuntimeException;

final class SignInNotConfiguredException extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Sign-in is not configured');
    }
}
