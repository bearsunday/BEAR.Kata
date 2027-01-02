<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use Override;
use Throwable;

/** A session login has no HTTP authentication scheme to name. */
final readonly class NoAuthChallenge implements AuthChallengeInterface
{
    /** {@inheritDoc} */
    #[Override]
    public function headers(Throwable $e): array
    {
        return [];
    }
}
