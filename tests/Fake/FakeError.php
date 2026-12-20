<?php

declare(strict_types=1);

namespace BEAR\Kata\Fake;

use BEAR\Sunday\Extension\Error\ErrorInterface;
use BEAR\Sunday\Extension\Error\ThrowableHandlerInterface;
use BEAR\Sunday\Extension\Router\RouterMatch as Request;
use Throwable;

/** The fallback ErrorInterface; it handles nothing. */
final class FakeError implements ErrorInterface
{
    public function handle(Throwable $e, Request $request): ThrowableHandlerInterface
    {
        return new class implements ThrowableHandlerInterface {
            public function handle(Throwable $e, Request $request): self
            {
                return $this;
            }

            public function transfer(): void
            {
            }
        };
    }

    public function transfer(): void
    {
    }
}
