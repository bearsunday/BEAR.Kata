<?php

declare(strict_types=1);

namespace MyVendor\Event\Exception;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\BadRequestException;

final class UnauthenticatedException extends BadRequestException
{
    public function __construct()
    {
        parent::__construct('Authentication required', Code::UNAUTHORIZED);
    }
}
