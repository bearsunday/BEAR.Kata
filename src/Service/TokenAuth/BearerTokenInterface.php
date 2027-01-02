<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\TokenAuth;

interface BearerTokenInterface
{
    /** Null when the request has no Bearer credentials; '' when it names the scheme only. */
    public function value(): string|null;
}
