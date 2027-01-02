<?php

declare(strict_types=1);

namespace BEAR\Kata\Exception;

use BEAR\Resource\Code;
use BEAR\Resource\Exception\BadRequestException;

/** The message names no check: a caller who is guessing learns nothing from it. */
final class InvalidTokenException extends BadRequestException
{
    public function __construct()
    {
        parent::__construct('The access token is invalid or has expired.', Code::UNAUTHORIZED);
    }
}
