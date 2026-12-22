<?php

declare(strict_types=1);

namespace MyVendor\Approval\Service;

use DateTimeImmutable;
use DateTimeInterface;
use DateTimeZone;
use Override;
use Ray\MediaQuery\ToScalarInterface;

/** A time as it is stored: UTC, RFC 3339 with microseconds. */
final readonly class Timestamp implements ToScalarInterface
{
    private const string FORMAT = 'Y-m-d\TH:i:s.u\Z';

    public function __construct(
        private DateTimeInterface $at,
    ) {
    }

    #[Override]
    public function toScalar(): string
    {
        return DateTimeImmutable::createFromInterface($this->at)->setTimezone(new DateTimeZone('UTC'))->format(self::FORMAT);
    }
}
