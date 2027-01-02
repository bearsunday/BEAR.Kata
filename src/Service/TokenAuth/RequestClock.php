<?php

declare(strict_types=1);

namespace BEAR\Kata\Service\TokenAuth;

use DateTimeImmutable;
use DateTimeInterface;
use Override;
use Psr\Clock\ClockInterface;

/**
 * Gives the JWT library the injected current time.
 *
 * @SuppressWarnings("PHPMD.StaticAccess")
 */
final readonly class RequestClock implements ClockInterface
{
    public function __construct(private DateTimeInterface $now)
    {
    }

    #[Override]
    public function now(): DateTimeImmutable
    {
        return DateTimeImmutable::createFromInterface($this->now);
    }
}
