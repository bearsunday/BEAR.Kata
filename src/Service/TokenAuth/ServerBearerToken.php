<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\TokenAuth;

use Override;

use function is_string;
use function preg_match;

/** @SuppressWarnings("PHPMD.Superglobals") The request is not in the DI graph; it is read at this boundary. */
final readonly class ServerBearerToken implements BearerTokenInterface
{
    #[Override]
    public function value(): string|null
    {
        $header = $_SERVER['HTTP_AUTHORIZATION'] ?? null;
        if (! is_string($header) || preg_match('/\ABearer(?: +(.*))?\z/i', $header, $matches) !== 1) {
            return null;
        }

        return $matches[1] ?? '';
    }
}
