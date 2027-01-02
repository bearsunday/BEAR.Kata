<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use BEAR\Kata\Service\TokenAuth\BearerTokenInterface;

final readonly class FakeBearerToken implements BearerTokenInterface
{
    public function __construct(private string|null $token)
    {
    }

    public function value(): string|null
    {
        return $this->token;
    }
}
