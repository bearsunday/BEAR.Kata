<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use Throwable;

interface AuthChallengeInterface
{
    /** @return array<string, string> headers that tell the client how to authenticate */
    public function headers(Throwable $e): array;
}
