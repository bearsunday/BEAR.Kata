<?php

declare(strict_types=1);

namespace BEAR\Kata\Provide\Error;

use BEAR\Kata\Exception\InvalidTokenException;
use BEAR\Kata\Exception\UnauthenticatedException;
use Koriym\HttpConstants\ResponseHeader;
use Override;
use Throwable;

/** RFC 6750 section 3.1: a request without a token gets no error code. */
final readonly class BearerAuthChallenge implements AuthChallengeInterface
{
    /** {@inheritDoc} */
    #[Override]
    public function headers(Throwable $e): array
    {
        return match (true) {
            $e instanceof InvalidTokenException => [ResponseHeader::WWW_AUTHENTICATE => 'Bearer error="invalid_token"'],
            $e instanceof UnauthenticatedException => [ResponseHeader::WWW_AUTHENTICATE => 'Bearer'],
            default => [],
        };
    }
}
